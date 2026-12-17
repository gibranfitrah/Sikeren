<?php

namespace App\Http\Controllers;

use App\JadwalLayanan;
use App\PetugasLayanan;
use App\Task;
use App\User;
use App\penugasan;
use App\presensi;
use App\Support\OfficialProvinsiRoster;
use App\Support\PstRotationHelper;
use App\Support\SimpatiRoles;
use App\Support\SsoAuth;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PegawaiQrController extends Controller
{
    /**
     * Tentukan kode permanen ringkas untuk URL QR Pegawai (/pegawai/{kode}).
     * Prioritas: niplama (9 digit) -> nipbaru (18 digit) -> username -> id.
     */
    public static function resolveKode($person): string
    {
        if (!$person) {
            return '';
        }
        $niplama = trim((string) ($person->niplama ?? ''));
        if ($niplama !== '' && $niplama !== '-') {
            return $niplama;
        }
        $nipbaru = trim((string) ($person->nipbaru ?? ''));
        if ($nipbaru !== '' && $nipbaru !== '-') {
            return $nipbaru;
        }
        if ($person instanceof User) {
            $uname = trim((string) ($person->username ?? ''));
            if ($uname !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $uname)) {
                return $uname;
            }
            return (string) $person->id;
        }
        return 'ptg-' . (string) ($person->id ?? '0');
    }

    /**
     * Bangun URL permanen QR Kartu Pegawai.
     */
    public static function buildEmployeeUrl(string $kode): string
    {
        return KegiatanController::getQrUrl('pegawai/' . rawurlencode(trim($kode)));
    }

    /**
     * Cari entitas pegawai (User atau PetugasLayanan fallback) berdasarkan kode pada URL.
     *
     * @return array{user: ?User, petugas: ?PetugasLayanan, kode: string}
     */
    protected function resolvePerson(string $kode): array
    {
        $clean = trim(urldecode($kode));
        $user = null;
        $petugas = null;

        if ($clean === '') {
            return ['user' => null, 'petugas' => null, 'kode' => ''];
        }

        // 1. Prefix khusus ptg-{id} untuk petugas layanan non-ASN yang belum ada di tabel users
        if (str_starts_with(strtolower($clean), 'ptg-')) {
            $ptgId = (int) substr($clean, 4);
            if ($ptgId > 0 && Schema::hasTable('petugas_layanans')) {
                $petugas = PetugasLayanan::find($ptgId);
                if ($petugas && !empty($petugas->user_id)) {
                    $user = User::find($petugas->user_id);
                }
                if (!$user && $petugas && !empty($petugas->niplama)) {
                    $user = User::where('niplama', $petugas->niplama)->first();
                }
            }
            return ['user' => $user, 'petugas' => $petugas, 'kode' => $clean];
        }

        // 2. Pencarian di tabel users (niplama -> nipbaru -> username -> id)
        $user = User::where('niplama', $clean)
            ->orWhere('nipbaru', $clean)
            ->orWhere('username', $clean)
            ->when(ctype_digit($clean), fn($q) => $q->orWhere('id', (int) $clean))
            ->first();

        // 3. Cek juga data petugas_layanans terkait (untuk info Satpam/CS/PST/PPID)
        if (Schema::hasTable('petugas_layanans')) {
            if ($user) {
                $petugas = PetugasLayanan::where(function ($q) use ($user) {
                    $q->where('user_id', $user->id);
                    if (!empty($user->niplama) && $user->niplama !== '-') {
                        $q->orWhere('niplama', $user->niplama);
                    }
                    if (!empty($user->nama_lengkap)) {
                        $q->orWhereRaw('LOWER(TRIM(nama)) = ?', [strtolower(trim($user->nama_lengkap))]);
                    }
                })->first();
            } else {
                $petugas = PetugasLayanan::where('niplama', $clean)
                    ->orWhereRaw('LOWER(TRIM(nama)) = ?', [strtolower($clean)])
                    ->first();
                if ($petugas && !empty($petugas->user_id)) {
                    $user = User::find($petugas->user_id);
                }
            }
        }

        $resolvedKode = $user
            ? self::resolveKode($user)
            : ($petugas ? self::resolveKode($petugas) : $clean);

        return ['user' => $user, 'petugas' => $petugas, 'kode' => $resolvedKode];
    }

    /**
     * Halaman Kartu Identitas Digital & Presensi Cepat via QR Kartu Pegawai.
     * Dapat dibuka langsung lewat kamera HP saat memindai QR barcode di ID Card / Lanyard pegawai.
     */
    public function show(Request $request, string $kode)
    {
        $resolved = $this->resolvePerson($kode);
        $user = $resolved['user'];
        $petugas = $resolved['petugas'];
        $resolvedKode = $resolved['kode'];

        if (!$user && !$petugas) {
            abort(404, 'Data pegawai tidak ditemukan pada sistem SIKEREN BPS Provinsi Sulawesi Tenggara.');
        }

        // Jika belum login, simpan intended URL agar setelah klik Login SSO langsung kembali ke kartu pegawai ini
        $scanner = SsoAuth::user();
        if (!$scanner) {
            session(['url.intended' => $request->fullUrl()]);
        }

        $nowWita = Carbon::now('Asia/Makassar');
        $today = $nowWita->toDateString();
        $todayLabel = $nowWita->copy()->locale('id')->translatedFormat('l, d F Y');

        // Data Profil Pegawai
        $nama = $user ? $user->nama_lengkap : ($petugas->nama ?? 'Pegawai BPS');
        $niplama = ($user && !empty($user->niplama) && $user->niplama !== '-')
            ? $user->niplama
            : (($petugas && !empty($petugas->niplama)) ? $petugas->niplama : '-');
        $nipbaru = ($user && !empty($user->nipbaru) && $user->nipbaru !== '-')
            ? $user->nipbaru
            : '-';
        $email = ($user && !empty($user->email)) ? $user->email : '-';

        $jabatanRow = ($user && Schema::hasTable('users_jabatan'))
            ? DB::table('users_jabatan')->where('id_users', $user->id)->orderByDesc('id')->first()
            : null;
        $jabatan = trim((string) ($jabatanRow->nm_jabatan ?? ''));
        if ($jabatan === '' && $petugas) {
            $jabatan = match ($petugas->grup) {
                'satpam' => 'Petugas Keamanan (Satpam)',
                'cs'     => 'Petugas Kebersihan (Cleaning Service)',
                'ppid'   => 'Petugas PPID',
                'pst'    => 'Petugas Layanan PST',
                default  => 'Pegawai BPS',
            };
        }
        if ($jabatan === '') {
            $jabatan = ($user && !empty($user->role_label)) ? $user->role_label : 'Pegawai BPS Prov. Sultra';
        }

        $tims = ($user && !empty($user->niplama) && Schema::hasTable('groups'))
            ? DB::table('groups')->where('niplama', $user->niplama)->pluck('grup')->unique()->values()->all()
            : [];

        $satkerName = 'BPS Provinsi Sulawesi Tenggara';
        $fotoUrl = $user
            ? SsoAuth::avatarUrl($user)
            : SsoAuth::initialsAvatarDataUri($nama);
        $fallbackFoto = SsoAuth::initialsAvatarDataUri($nama);
        $canUploadFoto = $scanner && (
            $scanner->isAdmin()
            || SimpatiRoles::isSuperAdmin($scanner)
            || SimpatiRoles::canManageSdm($scanner)
            || SimpatiRoles::canAbsenSatpam($scanner)
            || ($user && (int) $scanner->id === (int) $user->id)
        );

        // URL Permanen & SVG QR Code
        $pegawaiUrl = self::buildEmployeeUrl($resolvedKode);
        $qrSvg = (string) QrCode::size(240)->margin(2)->errorCorrection('M')->generate($pegawaiUrl);
        $qrSvgSmall = (string) QrCode::size(160)->margin(1)->errorCorrection('M')->generate($pegawaiUrl);

        // =========================================================================
        // 1. RAPAT / KEGIATAN HARI INI (yang mengundang pegawai ini & sudah disetujui)
        // =========================================================================
        $rapatHariIni = collect();
        if ($user && Schema::hasTable('tasks')) {
            $tasksToday = Task::where(function ($q) use ($today) {
                    $q->whereDate('start_date', $today)
                      ->orWhere(function ($sub) use ($today) {
                          $sub->where('start_date', '<=', $today)
                              ->where('date_akhir', '>=', $today);
                      });
                })
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereNotIn('status', ['Ditolak', 'Dibatalkan', 'Batal']);
                })
                ->orderBy('start_jam', 'asc')
                ->get();

            foreach ($tasksToday as $t) {
                $s = $t->start_date ? Carbon::parse($t->start_date)->toDateString() : '';
                $e = $t->date_akhir ? Carbon::parse($t->date_akhir)->toDateString() : $s;
                if ($s !== '' && $e !== '') {
                    $span = Carbon::parse($s)->diffInDays(Carbon::parse($e)) + 1;
                    if ($span > 60 && $s !== $today) {
                        continue;
                    }
                }
                if ($t->isRapatRejected() || !$t->isRapatApproved()) {
                    continue;
                }
                if (!$t->isInvitedBpsParticipant($user)) {
                    continue;
                }

                // Cek apakah PJ
                $pjStr = strtolower(trim((string) ($t->penanggung_jawab ?? '')));
                $uNamaLow = strtolower(trim((string) ($user->nama_lengkap ?? '')));
                $isPj = ($pjStr !== '' && $uNamaLow !== '' && ($pjStr === $uNamaLow || str_contains($uNamaLow, $pjStr) || str_contains($pjStr, $uNamaLow)));
                if ($isPj) {
                    continue;
                }

                $pen = penugasan::where('id_kegiatan', $t->id)
                    ->where(function ($q) use ($user) {
                        if (!empty($user->niplama) && $user->niplama !== '-') {
                            $q->where('niplama', $user->niplama);
                        }
                        if (!empty($user->nipbaru) && $user->nipbaru !== '-') {
                            $q->orWhere('niplama', $user->nipbaru);
                        }
                        if (!empty($user->nama_lengkap)) {
                            $q->orWhere('peserta', $user->nama_lengkap);
                        }
                    })
                    ->first();

                $rapatHariIni->push((object) [
                    'task'             => $t,
                    'status_kehadiran' => $pen ? ($pen->status_kehadiran ?: 'Belum Hadir') : 'Belum Hadir',
                    'waktu_kehadiran'  => $pen ? ($pen->waktu_kehadiran ?: null) : null,
                ]);
            }
        }

        // =========================================================================
        // 2. JADWAL PST HARI INI (jika pegawai ini bertugas PST hari ini)
        // =========================================================================
        $pstHariIni = collect();
        $satpamJadwal = collect();
        if (Schema::hasTable('jadwal_layanans')) {
            if (class_exists(PstRotationHelper::class)) {
                PstRotationHelper::syncDate($today);
                $satpamOpCarbon = PstRotationHelper::getSatpamOperationalDate($nowWita);
                $satpamOpDate = $satpamOpCarbon->toDateString();
                $satpamPrevDate = $satpamOpCarbon->copy()->subDay()->toDateString();
                PstRotationHelper::syncSatpamDate($satpamPrevDate);
                PstRotationHelper::syncSatpamDate($satpamOpDate);
            } else {
                $satpamOpDate = $today;
                $satpamPrevDate = $nowWita->copy()->subDay()->toDateString();
            }

            $matchPerson = function ($row) use ($user, $petugas, $niplama, $nama): bool {
                if ($user && !empty($row->user_id) && (int) $row->user_id === (int) $user->id) {
                    return true;
                }
                if ($niplama !== '-' && !empty($row->niplama) && trim((string) $row->niplama) === $niplama) {
                    return true;
                }
                $rNama = strtolower(trim((string) ($row->pengganti_nama ?: $row->nama)));
                $pNama = strtolower(trim((string) $nama));
                if ($rNama !== '' && $pNama !== '') {
                    $cleanR = strtolower(trim(explode(',', $rNama)[0]));
                    $cleanP = strtolower(trim(explode(',', $pNama)[0]));
                    if ($rNama === $pNama || $cleanR === $cleanP || str_contains($pNama, $cleanR) || str_contains($rNama, $cleanP)) {
                        return true;
                    }
                }
                return false;
            };

            $pstHariIni = JadwalLayanan::where('grup', 'pst')
                ->where('tanggal', $today)
                ->orderBy('sesi')
                ->get()
                ->filter($matchPerson)
                ->values();

            $satpamRows = JadwalLayanan::where('grup', 'satpam')
                ->whereIn('tanggal', [$satpamPrevDate, $satpamOpDate])
                ->orderBy('tanggal')
                ->orderBy('sesi')
                ->get()
                ->filter(function ($row) use ($satpamPrevDate, $matchPerson) {
                    // Untuk tanggal kemarin hanya tampilkan Shift 2
                    if ($row->tanggal === $satpamPrevDate && (int) ($row->sesi ?: 1) !== 2) {
                        return false;
                    }
                    return $matchPerson($row);
                })
                ->values();
            $satpamJadwal = $satpamRows;
        }

        // =========================================================================
        // 3. PRESENSI HARIAN KANTOR HARI INI
        // =========================================================================
        $presensiHarian = collect();
        if ($niplama !== '-' && Schema::hasTable('presensis')) {
            $hasIdKeg = Schema::hasColumn('presensis', 'id_kegiatan');
            $hasJenis = Schema::hasColumn('presensis', 'jenis_presensi');

            $presensiHarian = presensi::where('niplama', $niplama)
                ->whereDate('created_at', $today)
                ->when($hasIdKeg, fn($q) => $q->whereNull('id_kegiatan'))
                ->when($hasJenis, fn($q) => $q->where(function ($sub) {
                    $sub->whereNull('jenis_presensi')
                        ->orWhere('jenis_presensi', '')
                        ->orWhere('jenis_presensi', 'harian');
                }))
                ->orderByDesc('created_at')
                ->get();
        }

        // Hak akses aksi cepat bagi pemindai
        $isLoggedIn = (bool) $scanner;
        $canAbsenSatpam = $scanner && SimpatiRoles::canAbsenSatpam($scanner);
        $canAbsenPst = $scanner && (
            $scanner->isAdmin()
            || SimpatiRoles::isSuperAdmin($scanner)
            || SimpatiRoles::canManageGrup($scanner, 'pst')
            || $scanner->isKepalaBps()
            || $scanner->isMadya()
            || ($user && (int) $scanner->id === (int) $user->id)
            || $pstHariIni->isNotEmpty()
        );

        $cetakMode = in_array($request->query('cetak'), ['landscape', 'portrait'], true)
            ? $request->query('cetak')
            : null;

        return view('pegawai.kartu_qr', compact(
            'user',
            'petugas',
            'resolvedKode',
            'nama',
            'niplama',
            'nipbaru',
            'email',
            'jabatan',
            'tims',
            'satkerName',
            'fotoUrl',
            'fallbackFoto',
            'pegawaiUrl',
            'qrSvg',
            'qrSvgSmall',
            'today',
            'todayLabel',
            'nowWita',
            'rapatHariIni',
            'pstHariIni',
            'satpamJadwal',
            'presensiHarian',
            'scanner',
            'isLoggedIn',
            'canAbsenSatpam',
            'canAbsenPst',
            'canUploadFoto',
            'cetakMode'
        ));
    }

    /**
     * Unggah foto resmi ID Card untuk pegawai tertentu (hanya Super Admin, Admin SDM/Satpam/CS, atau pegawai ybs).
     */
    public function uploadFoto(Request $request, string $kode)
    {
        $scanner = SsoAuth::user();
        if (!$scanner) {
            return response()->json(['success' => false, 'message' => 'Silakan login SSO terlebih dahulu.'], 401);
        }

        $resolved = $this->resolvePerson($kode);
        $user = $resolved['user'];
        $petugas = $resolved['petugas'];
        if (!$user && !$petugas) {
            return response()->json(['success' => false, 'message' => 'Pegawai tidak ditemukan.'], 404);
        }

        $allowed = $scanner->isAdmin()
            || SimpatiRoles::isSuperAdmin($scanner)
            || SimpatiRoles::canManageSdm($scanner)
            || SimpatiRoles::canAbsenSatpam($scanner)
            || ($user && (int) $scanner->id === (int) $user->id);
        if (!$allowed) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak akses untuk mengubah foto pegawai ini.'], 403);
        }

        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:3072',
        ], [
            'foto.required' => 'Pilih file foto terlebih dahulu.',
            'foto.image'    => 'File harus berupa gambar.',
            'foto.mimes'    => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max'      => 'Ukuran foto maksimal 3 MB.',
        ]);

        $key = $user ? SsoAuth::avatarKey($user) : ('ptg_' . preg_replace('/[^a-zA-Z0-9]/', '', $resolved['kode']));
        $dir = SsoAuth::avatarDir();
        foreach ((glob($dir . '/avatar_' . $key . '_*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: []) as $old) {
            @unlink($old);
        }

        $file = $request->file('foto');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $filename = 'avatar_' . $key . '_' . time() . '.' . $ext;
        $file->move($dir, $filename);

        return response()->json([
            'success'  => true,
            'foto_url' => url('/sso/avatar/' . rawurlencode($filename)),
            'message'  => 'Foto kartu pegawai berhasil diperbarui.',
        ]);
    }

    /**
     * Aksi Presensi Cepat via Scan QR Kartu Pegawai (ketika pegawai tidak membawa HP).
     * Mendukung: rapat, pst, satpam, harian.
     */
    public function presensiCepat(Request $request, string $kode)
    {
        $scanner = SsoAuth::user();
        if (!$scanner) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan masuk menggunakan akun SSO BPS terlebih dahulu untuk mencatat kehadiran.',
            ], 401);
        }

        $resolved = $this->resolvePerson($kode);
        $user = $resolved['user'];
        $petugas = $resolved['petugas'];
        if (!$user && !$petugas) {
            return response()->json(['success' => false, 'message' => 'Pegawai tidak ditemukan.'], 404);
        }

        $tipe = strtolower(trim((string) $request->input('tipe', '')));
        $scannerName = $scanner->nama_lengkap ?: ($scanner->username ?: 'Petugas');
        $targetName = $user ? $user->nama_lengkap : ($petugas->nama ?? 'Pegawai');
        $targetNip = ($user && !empty($user->niplama) && $user->niplama !== '-')
            ? $user->niplama
            : (($petugas && !empty($petugas->niplama)) ? $petugas->niplama : ($user->nipbaru ?? null));
        $nowWita = Carbon::now('Asia/Makassar');
        $hasIdKeg = Schema::hasColumn('presensis', 'id_kegiatan');
        $hasJenis = Schema::hasColumn('presensis', 'jenis_presensi');

        // 1. PRESENSI RAPAT / KEGIATAN
        if ($tipe === 'rapat') {
            $taskId = (int) $request->input('task_id');
            $task = Task::find($taskId);
            if (!$task) {
                return response()->json(['success' => false, 'message' => 'Rapat / Kegiatan tidak ditemukan.'], 404);
            }
            if ($task->isRapatRejected() || !$task->isRapatApproved()) {
                return response()->json(['success' => false, 'message' => 'Presensi belum dibuka karena rapat belum disetujui.'], 422);
            }
            if (!$user || !$task->isInvitedBpsParticipant($user)) {
                return response()->json(['success' => false, 'message' => 'Pegawai ini tidak terdaftar sebagai peserta pada rapat tersebut.'], 403);
            }

            $pen = penugasan::where('id_kegiatan', $task->id)
                ->where(function ($q) use ($user) {
                    if (!empty($user->niplama) && $user->niplama !== '-') {
                        $q->where('niplama', $user->niplama);
                    }
                    if (!empty($user->nipbaru) && $user->nipbaru !== '-') {
                        $q->orWhere('niplama', $user->nipbaru);
                    }
                    $q->orWhere('peserta', $user->nama_lengkap);
                })
                ->first();

            if ($pen) {
                $pen->status_kehadiran = 'Hadir';
                $pen->waktu_kehadiran = $nowWita;
                if (Schema::hasColumn('penugasans', 'keterangan')) {
                    $pen->keterangan = 'Hadir via QR Kartu Pegawai (scan oleh ' . $scannerName . ')';
                }
                $pen->save();
            } else {
                $newPen = new penugasan();
                $newPen->id_kegiatan = $task->id;
                $newPen->peserta = $user->nama_lengkap;
                $newPen->niplama = $targetNip;
                $newPen->status_kehadiran = 'Hadir';
                $newPen->waktu_kehadiran = $nowWita;
                $newPen->save();
            }

            if ($targetNip && Schema::hasTable('presensis')) {
                $jenisVal = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';
                $already = presensi::where('niplama', $targetNip)
                    ->whereDate('created_at', $nowWita->toDateString())
                    ->when($hasIdKeg, fn($q) => $q->where('id_kegiatan', $task->id))
                    ->when($hasJenis, fn($q) => $q->where('jenis_presensi', $jenisVal))
                    ->exists();
                if (!$already) {
                    $pRow = new presensi();
                    $pRow->niplama = $targetNip;
                    $pRow->status = 1;
                    $pRow->ket_dinas = 'Hadir ' . ($task->jenis ?: 'Rapat') . ' (QR Kartu Pegawai • scan oleh ' . $scannerName . '): ' . $task->text;
                    if ($hasIdKeg) {
                        $pRow->id_kegiatan = $task->id;
                    }
                    if ($hasJenis) {
                        $pRow->jenis_presensi = $jenisVal;
                    }
                    $pRow->created_at = $nowWita;
                    $pRow->updated_at = $nowWita;
                    $pRow->save();
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Kehadiran ' . $targetName . ' pada "' . $task->text . '" berhasil dicatat (Hadir • ' . $nowWita->format('H:i') . ' WITA).',
            ]);
        }

        // 2. PRESENSI PETUGAS PST
        if ($tipe === 'pst') {
            $jadwalId = (int) $request->input('jadwal_id');
            $status = trim((string) $request->input('status', 'Hadir'));
            $allowedStatuses = ['Hadir', 'Tidak Hadir', 'Berhalangan', 'Keluar Dinas', 'Keluar Pribadi'];
            if (!in_array($status, $allowedStatuses, true)) {
                $status = 'Hadir';
            }

            $jl = JadwalLayanan::find($jadwalId);
            if (!$jl || $jl->grup !== 'pst') {
                return response()->json(['success' => false, 'message' => 'Jadwal PST tidak ditemukan.'], 404);
            }

            $jl->status = $status;
            $jl->keterangan = trim(($jl->keterangan ? $jl->keterangan . ' | ' : '') . 'QR Kartu Pegawai (' . $status . ' • ' . $nowWita->format('H:i') . ' WITA oleh ' . $scannerName . ')');
            $jl->save();

            if ($targetNip && Schema::hasTable('presensis')) {
                $statusCode = match ($status) {
                    'Hadir'          => 1,
                    'Keluar Pribadi' => 2,
                    'Keluar Dinas'   => 5,
                    default          => 6,
                };
                $pRow = new presensi();
                $pRow->niplama = $targetNip;
                $pRow->status = $statusCode;
                $pRow->ket_dinas = 'Presensi PST Sesi ' . ($jl->sesi ?: 1) . ' (' . $status . ' • QR Kartu Pegawai oleh ' . $scannerName . ')';
                if ($hasIdKeg) {
                    $pRow->id_kegiatan = $jl->id;
                }
                if ($hasJenis) {
                    $pRow->jenis_presensi = 'pst';
                }
                $pRow->created_at = $nowWita;
                $pRow->updated_at = $nowWita;
                $pRow->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Status PST Sesi ' . ($jl->sesi ?: 1) . ' untuk ' . $targetName . ' dicatat: ' . $status . ' (' . $nowWita->format('H:i') . ' WITA).',
            ]);
        }

        // 3. ABSENSI SHIFT SATPAM (Masuk / Pulang) — Khusus Super Admin, Admin Satpam, Admin CS
        if ($tipe === 'satpam') {
            if (!SimpatiRoles::canAbsenSatpam($scanner)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses dibatasi. Hanya Super Admin, Admin Satpam, atau Admin CS yang dapat mencatat absensi Satpam.',
                ], 403);
            }

            $jadwalId = (int) $request->input('jadwal_id');
            $aksi = strtolower(trim((string) $request->input('aksi', 'masuk')));
            $jl = JadwalLayanan::find($jadwalId);
            if (!$jl || $jl->grup !== 'satpam') {
                return response()->json(['success' => false, 'message' => 'Jadwal Shift Satpam tidak ditemukan.'], 404);
            }

            if ($aksi === 'pulang') {
                $jl->absen_pulang_at = $nowWita;
                $jl->status = 'Selesai';
            } else {
                $jl->absen_masuk_at = $nowWita;
                $jl->status = 'Bertugas';
            }
            $jl->absen_catatan = trim((string) $request->input('catatan', ''))
                ?: ('Via QR Kartu Pegawai oleh ' . $scannerName);
            $jl->save();

            return response()->json([
                'success' => true,
                'message' => 'Absen ' . ucfirst($aksi) . ' Shift ' . ($jl->sesi ?: 1) . ' Satpam (' . $jl->nama . ') berhasil dicatat pukul ' . $nowWita->format('H:i') . ' WITA.',
            ]);
        }

        // 4. PRESENSI HARIAN KANTOR (Masuk / Keluar / Kembali / Pulang)
        if ($tipe === 'harian') {
            if (!$targetNip) {
                return response()->json(['success' => false, 'message' => 'Pegawai ini belum memiliki NIP untuk presensi harian kantor.'], 422);
            }
            $statusCode = (int) $request->input('status', 1);
            $statusLabels = [
                1 => 'Masuk Kantor',
                2 => 'Keluar Pribadi',
                3 => 'Kembali ke Kantor',
                4 => 'Pulang Kantor',
                5 => 'Keluar Dinas',
            ];
            if (!isset($statusLabels[$statusCode])) {
                return response()->json(['success' => false, 'message' => 'Pilihan status presensi tidak valid.'], 422);
            }
            $catatanInput = trim((string) $request->input('ket_dinas', ''));
            if ($statusCode === 5 && $catatanInput === '') {
                return response()->json(['success' => false, 'message' => 'Mohon isi alasan/tujuan dinas terlebih dahulu.'], 422);
            }

            $ketFinal = ($catatanInput !== '' ? $catatanInput . ' — ' : '')
                . $statusLabels[$statusCode]
                . ' (QR Kartu Pegawai • scan oleh ' . $scannerName . ')';

            $pRow = new presensi();
            $pRow->niplama = $targetNip;
            $pRow->status = $statusCode;
            $pRow->ket_dinas = $ketFinal;
            if ($hasIdKeg) {
                $pRow->id_kegiatan = null;
            }
            if ($hasJenis) {
                $pRow->jenis_presensi = 'harian';
            }
            $pRow->created_at = $nowWita;
            $pRow->updated_at = $nowWita;
            $pRow->save();

            return response()->json([
                'success' => true,
                'message' => 'Presensi Harian (' . $statusLabels[$statusCode] . ') untuk ' . $targetName . ' berhasil dicatat pukul ' . $nowWita->format('H:i') . ' WITA.',
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Jenis presensi tidak dikenali.'], 422);
    }

    /**
     * Unduh QR Code Pegawai dalam format SVG siap pakai untuk desain ID Card (Canva/CorelDraw/Photoshop).
     */
    public function downloadQrSvg(string $kode)
    {
        $resolved = $this->resolvePerson($kode);
        $user = $resolved['user'];
        $petugas = $resolved['petugas'];
        $resolvedKode = $resolved['kode'];

        if (!$user && !$petugas) {
            abort(404, 'Pegawai tidak ditemukan.');
        }

        $nama = $user ? $user->nama_lengkap : ($petugas->nama ?? 'pegawai');
        $pegawaiUrl = self::buildEmployeeUrl($resolvedKode);
        $svg = (string) QrCode::size(512)->margin(2)->errorCorrection('M')->generate($pegawaiUrl);
        $filename = 'QR-' . preg_replace('/[^A-Za-z0-9_-]/', '', $resolvedKode) . '-' . Str::slug($nama) . '.svg';

        return response($svg, 200, [
            'Content-Type'        => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Kumpulkan daftar lengkap pegawai BPS Prov. Sultra (termasuk Satpam & CS) beserta Link QR Permanennya.
     */
    protected function buildDirectoryEntries()
    {
        $entries = collect();
        $seenNips = [];
        $seenNames = [];

        $jabatanByUser = Schema::hasTable('users_jabatan')
            ? DB::table('users_jabatan')->orderBy('id')->get()->keyBy('id_users')
            : collect();

        $satpamNames = collect(PstRotationHelper::OFFICIAL_SATPAM ?? [])->pluck('nama')->map(fn($n) => strtolower(trim($n)))->all();
        $csNames = collect(PstRotationHelper::OFFICIAL_CS ?? [])->pluck('nama')->map(fn($n) => strtolower(trim($n)))->all();

        $users = User::orderBy('nama_lengkap')->get();
        foreach ($users as $u) {
            $jab = $jabatanByUser->get($u->id);
            $idSatker = (string) ($jab->id_satker ?? '');
            $isOfficial7400 = class_exists(OfficialProvinsiRoster::class)
                ? (OfficialProvinsiRoster::isOfficialProvinsiNip($u->niplama) || OfficialProvinsiRoster::isOfficialProvinsiNip($u->nipbaru))
                : true;
            if (!$isOfficial7400 && $idSatker !== '' && $idSatker !== '7400') {
                continue;
            }

            $kode = self::resolveKode($u);
            if ($kode === '') {
                continue;
            }

            $lowName = strtolower(trim((string) $u->nama_lengkap));
            $kategori = 'Pegawai BPS';
            if (in_array($lowName, $satpamNames, true)) {
                $kategori = 'Satpam';
            } elseif (in_array($lowName, $csNames, true)) {
                $kategori = 'Cleaning Service';
            }

            $jabatanLabel = trim((string) ($jab->nm_jabatan ?? ''));
            if ($jabatanLabel === '') {
                $jabatanLabel = $kategori === 'Satpam'
                    ? 'Petugas Keamanan (Satpam)'
                    : ($kategori === 'Cleaning Service' ? 'Petugas Kebersihan (CS)' : ($u->role_label ?: 'Pegawai BPS'));
            }

            $entries->push((object) [
                'kode'         => $kode,
                'nama'         => $u->nama_lengkap,
                'niplama'      => $u->niplama ?: '-',
                'nipbaru'      => $u->nipbaru ?: '-',
                'email'        => $u->email ?: '-',
                'jabatan'      => $jabatanLabel,
                'kategori'     => $kategori,
                'url'          => self::buildEmployeeUrl($kode),
                'svg_url'      => route('pegawai.qr.svg', ['kode' => $kode]),
                'foto'         => SsoAuth::avatarUrl($u),
            ]);

            if (!empty($u->niplama) && $u->niplama !== '-') {
                $seenNips[trim((string) $u->niplama)] = true;
            }
            $seenNames[$lowName] = true;
        }

        // Tambahkan Satpam / CS aktif di petugas_layanans yang belum punya baris di users
        if (Schema::hasTable('petugas_layanans')) {
            $extras = PetugasLayanan::whereIn('grup', ['satpam', 'cs'])
                ->where('is_aktif', 1)
                ->orderBy('grup')
                ->orderBy('nama')
                ->get();
            foreach ($extras as $ptg) {
                $low = strtolower(trim((string) $ptg->nama));
                $nip = trim((string) ($ptg->niplama ?? ''));
                if (isset($seenNames[$low]) || ($nip !== '' && isset($seenNips[$nip]))) {
                    continue;
                }
                $kode = self::resolveKode($ptg);
                $kat = $ptg->grup === 'satpam' ? 'Satpam' : 'Cleaning Service';
                $entries->push((object) [
                    'kode'     => $kode,
                    'nama'     => $ptg->nama,
                    'niplama'  => $nip ?: '-',
                    'nipbaru'  => '-',
                    'email'    => '-',
                    'jabatan'  => $ptg->grup === 'satpam' ? 'Petugas Keamanan (Satpam)' : 'Petugas Kebersihan (CS)',
                    'kategori' => $kat,
                    'url'      => self::buildEmployeeUrl($kode),
                    'svg_url'  => route('pegawai.qr.svg', ['kode' => $kode]),
                    'foto'     => SsoAuth::defaultAvatarDataUri(),
                ]);
                $seenNames[$low] = true;
            }
        }

        return $entries->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * Halaman Direktori Link & QR Kartu Pegawai (untuk cetak ID Card / Canva / generate QR massal).
     */
    public function directory(Request $request)
    {
        $entries = $this->buildDirectoryEntries();
        $currentUser = SsoAuth::user();
        $myKode = $currentUser ? self::resolveKode($currentUser) : null;
        $myUrl = $myKode ? self::buildEmployeeUrl($myKode) : null;

        return view('pegawai.directory', compact('entries', 'currentUser', 'myKode', 'myUrl'));
    }

    /**
     * Export CSV (UTF-8 BOM, rapi di Excel/Canva Bulk Create) seluruh Link QR Pegawai.
     */
    public function exportCsv()
    {
        $entries = $this->buildDirectoryEntries();
        $filename = 'daftar-link-qr-pegawai-bps-sultra-' . Carbon::now('Asia/Makassar')->format('Ymd') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($entries) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca teks & kolom dengan benar
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Nama Lengkap', 'NIP Lama', 'NIP Baru', 'Jabatan', 'Email', 'Kategori', 'Link QR Pegawai']);
            foreach ($entries as $idx => $e) {
                fputcsv($out, [
                    $idx + 1,
                    $e->nama,
                    $e->niplama,
                    $e->nipbaru !== '-' ? ("'" . $e->nipbaru) : '-',
                    $e->jabatan,
                    $e->email,
                    $e->kategori,
                    $e->url,
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
