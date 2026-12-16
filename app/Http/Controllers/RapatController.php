<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Task;
use App\User;
use App\penugasan;
use App\group;
use App\master_group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\File;

class RapatController extends Controller
{
    /**
     * Menampilkan form buat rapat baru dengan data pendukung
     */
    public function index()
    {
        // 1. Data Pegawai BPS untuk Pemimpin, Notulis, Dokumentasi, & Peserta (Non-Admin)
        $peserta = User::getPegawaiBps();
        $allUsers = $peserta;
        $eligiblePJs = User::getEligiblePJs();
        
        // 2. Data Kegiatan Ketua Tim untuk relasi rapat & Daftar Ketua Tim (PJ)
        $kegiatans = DB::table('agenda_ketua_tim')->orderBy('created_at', 'desc')->get();
        $ketua_tims = DB::table('agenda_ketua_tim')
            ->whereNotNull('pj')
            ->where('pj', '!=', '')
            ->where('pj', '!=', 'Administrator')
            ->pluck('pj')
            ->unique()
            ->values();

        // 3. Data Ruangan / Venues untuk mode Offline/Hybrid
        $venues = DB::table('venues')->get();
        if ($venues->isEmpty()) {
            // Fallback default venues jika tabel belum terisi data
            $venues = collect([
                (object)['id' => 1, 'name' => 'Aula Utama BPS', 'capacity' => 100, 'description' => 'Lantai 1 Gedung Utama'],
                (object)['id' => 2, 'name' => 'Ruang Rapat Pimpinan', 'capacity' => 30, 'description' => 'Lantai 2 Gedung Utama'],
                (object)['id' => 3, 'name' => 'Ruang Rapat Kecil (Vicon)', 'capacity' => 15, 'description' => 'Lantai 1 Dekat Pelayanan'],
                (object)['id' => 4, 'name' => 'Ruang Studio Diseminasi', 'capacity' => 20, 'description' => 'Lantai 2 Sayap Timur'],
            ]);
        }

        // 4. Pengelompokan Peserta per Divisi/Kelompok (Khusus Pegawai Aktif BPS Provinsi 7400)
        $provIdsRapat = $peserta->pluck('id')->all();
        $groups = DB::table('groups')
            ->join('users', 'users.niplama', '=', 'groups.niplama')
            ->whereIn('users.id', $provIdsRapat)
            ->select('groups.grup', 'users.*')
            ->orderBy('users.nama_lengkap', 'asc')
            ->get();

        $master_groups = DB::table('master_groups')->get();

        // 5. ID task terakhir untuk referensi penugasan
        $latestTask = Task::latest()->first();
        $id = $latestTask ? $latestTask->id : 0;

        // 6. Notifikasi bawaan
        $notifications = \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get();
        $jumlah_notif  = \App\Support\SsoAuth::user()->unreadNotifications()->count();

        // 7. Master Proyek SIMPATI (80 Proyek & Penugasan SDM)
        // Defensif: jika tabel belum ada / error, fallback ke koleksi kosong agar halaman tetap bisa dibuka
        try {
            $masterProyeks = Schema::hasTable('proyeks')
                ? \App\Proyek::with(['anggota:proyekid,nama_lengkap,niplama'])
                    ->orderBy('nm_tim', 'asc')
                    ->orderBy('namaproyek', 'asc')
                    ->get()
                : collect();
        } catch (\Throwable $e) {
            $masterProyeks = collect();
        }
        $masterProyeksByTim = $masterProyeks->groupBy('nm_tim');

        // 8. Agenda Rapat untuk tampilan tabel daftar rapat:
        // Super Admin / Kepala BPS / Pegawai Madya / Sekretaris melihat semua; pegawai biasa hanya rapat yang menugaskan dirinya.
        Task::updateExpiredKegiatanStatus();
        $currentUser = \App\Support\SsoAuth::user();
        $canMonitorAll = $currentUser && method_exists($currentUser, 'canMonitorAllTasks') && $currentUser->canMonitorAllTasks();
        $rawRapatList = Task::with(['subKegiatans', 'penugasans'])
            ->where('tasks.jenis', 'Rapat')
            ->orderBy('tasks.id', 'desc')
            ->get();
        $rapatList = $canMonitorAll
            ? $rawRapatList
            : $rawRapatList->filter(fn ($t) => $currentUser && $currentUser->canAccessDetailKegiatan($t))->values();

        return view('rapat', compact(
            'id',
            'peserta',
            'allUsers',
            'eligiblePJs',
            'kegiatans',
            'ketua_tims',
            'venues',
            'groups',
            'master_groups',
            'masterProyeks',
            'masterProyeksByTim',
            'rapatList',
            'notifications',
            'jumlah_notif'
        ));
    }

    /**
     * API json untuk mendapatkan daftar pegawai
     */
    public function getPegawai(Request $request)
    {
        $a = Session::get('key');
        $b = Session::get('key2');
   
        $cities = DB::table("users_jabatan")
            ->join('users', 'users.id', '=', 'users_jabatan.id_users')
            ->leftJoin('kegiatans', DB::raw('find_in_set(users_jabatan.id_users, 
                REPLACE(REPLACE(REPLACE(kegiatans.peserta, "[", "" ),\'"\',""),"]","" ))
                AND kegiatans.start BETWEEN "'.$a.'" AND "'.$b.'" '),
                ">", DB::raw("'0'"))
            ->where("kegiatans.peserta", NULL)
            ->where("users_jabatan.id_satker", 7400)
            ->where("id_organisasi", $request->id_organisasi)
            ->groupBy('users_jabatan.id_users')
            ->groupBy('users.nama_lengkap')
            ->pluck("nama_lengkap", "token_google");

        return response()->json($cities);
    }

    /**
     * Menyimpan data rapat baru sesuai diagram alur sistem
     */
    public function store_rapat(Request $request)
    {
        // 1. Validasi Input Lengkap
        $allowTamuInput = $request->boolean('allow_tamu_eksternal');
        $rawTamuNama = array_values(array_filter(array_map('trim', (array) $request->input('tamu_nama', []))));
        $hasExternalGuests = $allowTamuInput || !empty($rawTamuNama);

        $request->validate([
            'text'            => 'required|string|max:255', // Topik Rapat
            'agenda'          => 'required|string',
            'start_date'      => 'required|date',
            'start_jam'       => 'required',
            'end_jam'         => 'nullable',
            'tipe_tempat'     => 'required|in:online,offline,hybrid',
            'pemimpin'        => 'required|string',
            'notulis'         => 'required|string',
            'tim_dokumentasi' => 'nullable|string',
            'owners'          => $hasExternalGuests ? 'nullable|array' : 'required|array|min:1', // Minimal 1 peserta BPS atau undang tamu luar
            'tamu_eksternal_mode' => 'nullable|in:open,list',
            'undangan_file'   => 'nullable|mimes:pdf|max:10240', // File PDF undangan jika diunggah
            'materi_file'     => 'nullable|mimes:pdf,ppt,pptx,doc,docx,zip,rar|max:20480',
        ], [
            'text.required'        => 'Topik rapat wajib diisi.',
            'agenda.required'      => 'Agenda pembahasan rapat wajib diisi.',
            'start_date.required'  => 'Tanggal pelaksanaan rapat wajib diisi.',
            'start_jam.required'   => 'Jam mulai rapat wajib diisi.',
            'pemimpin.required'    => 'Silakan pilih Pemimpin Rapat.',
            'notulis.required'     => 'Silakan pilih Notulis Rapat.',
            'owners.required'      => 'Silakan pilih/centang minimal satu peserta rapat BPS atau aktifkan opsi Tamu dari Luar Kantor / Instansi.',
            'undangan_file.mimes'  => 'Berkas Undangan harus berformat PDF.',
            'materi_file.mimes'    => 'Berkas Materi harus berformat PDF, PPT, Word, atau Arsip (ZIP/RAR).',
        ]);

        // 2. Format Lokasi & Tempat
        $tempatDesc = '';
        if ($request->tipe_tempat === 'online') {
            $tempatDesc = 'Online (' . ($request->link_meeting ?? 'Zoom / Google Meet') . ')';
        } elseif ($request->tipe_tempat === 'offline') {
            $tempatDesc = 'Offline: ' . ($request->tempat_offline ?? 'Ruang Rapat');
        } elseif ($request->tipe_tempat === 'hybrid') {
            $tempatDesc = 'Hybrid: ' . ($request->tempat_offline ?? 'Ruang Rapat') . ' & Online (' . ($request->link_meeting ?? 'Link Meeting') . ')';
        }

        // 3. Handle File Uploads ke folder public/documents
        $path = public_path('documents' . DIRECTORY_SEPARATOR);
        if (!File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }

        $undanganName = null;
        if ($request->hasFile('undangan_file')) {
            $undanganName = 'undangan_' . time() . '_' . Str::slug(pathinfo($request->file('undangan_file')->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $request->file('undangan_file')->getClientOriginalExtension();
            $request->file('undangan_file')->move($path, $undanganName);
        }

        $materiName = null;
        if ($request->hasFile('materi_file')) {
            $materiName = 'materi_' . time() . '_' . Str::slug(pathinfo($request->file('materi_file')->getClientOriginalName(), PATHINFO_FILENAME)) . '.' . $request->file('materi_file')->getClientOriginalExtension();
            $request->file('materi_file')->move($path, $materiName);
        }

        // 4. Hitung Durasi Rapat (Tanggal tunggal pelaksanaan)
        $startDate   = $request->input('start_date');
        $dateAkhir   = $request->input('date_akhir', $startDate) ?: $startDate;
        $durasi      = 1;

        $pegawai = $request->input('owners', []);
        $pegawaiStr = is_array($pegawai) ? implode(',', $pegawai) : (string)$pegawai;

        $pjNama = $request->penanggung_jawab ?: ($request->pemimpin ?: (\App\Support\SsoAuth::user()->nama_lengkap ?? \App\Support\SsoAuth::user()->username));

        // 5. Simpan Record Task / Rapat
        $task = new Task();
        if (\Illuminate\Support\Facades\Schema::hasColumn('tasks', 'created_by')) {
            $task->created_by = \App\Support\SsoAuth::id();
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('tasks', 'dibuat_oleh')) {
            $uCreator = \App\Support\SsoAuth::user();
            $task->dibuat_oleh = $uCreator ? ($uCreator->nama_lengkap ?: $uCreator->username) : 'Sistem';
        }
        $task->text              = $request->text;
        $task->agenda            = $request->agenda;
        $task->tempat            = $tempatDesc;
        $task->pemimpin          = $request->pemimpin;
        $task->notulis           = $request->notulis;
        $task->tim_dokumentasi   = $request->tim_dokumentasi;
        $task->penanggung_jawab  = $pjNama;
        $task->start_date        = $startDate;
        $task->date_akhir        = $dateAkhir;
        $task->start_jam         = $request->start_jam;
        $task->end_jam           = $request->filled('end_jam') ? $request->end_jam : null;
        $task->duration          = $durasi;
        $task->owners            = $pegawaiStr;
        if (\Illuminate\Support\Facades\Schema::hasColumn('tasks', 'allow_tamu_eksternal')) {
            $task->allow_tamu_eksternal = $hasExternalGuests ? 1 : 0;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('tasks', 'tamu_eksternal_mode')) {
            $modeTamu = $request->input('tamu_eksternal_mode', 'open');
            $task->tamu_eksternal_mode = in_array($modeTamu, ['open', 'list'], true) ? $modeTamu : 'open';
        }
        $task->jenis             = 'Rapat';
        $task->jenis_kegiatan    = $request->is_kegiatan == '1' ? 'Terkait Kegiatan' : 'Non-Kegiatan';
        $task->parent_id         = $request->kegiatan_id ?? null;
        $task->status            = 'Menunggu Persetujuan'; // Menunggu approval pemimpin rapat
        $task->status_pemimpin   = 'Menunggu';
        $task->surat             = $undanganName ?? $request->link;
        $task->materi_link       = $materiName ? url('documents/' . $materiName) : $request->materi_link;
        $task->venue_id          = $request->venue_id ?? null;
        $task->progress          = 0;
        $task->save();

        $taskId = $task->id;

        // 6. Simpan Penugasan & Kirim Notifikasi ke Seluruh Pihak yang Ditugaskan
        //    (Anggota/Peserta, Pemimpin Rapat, Ketua Tim/PJ, Notulis, & Tim Dokumentasi)
        $allUsers = User::all();
        $kunciFcm = [];
        $sentNotifKeys = [];
        $tglLabel = date('d M Y', strtotime($request->start_date));
        $jamLabel = substr((string)$request->start_jam, 0, 5);

        $sendRapatNotif = function (?User $recipient, string $roleKey, string $type, string $judul, string $pesan, string $url, string $legacyTipe = 'rapat') use (&$sentNotifKeys, &$kunciFcm) {
            if (!$recipient || empty($recipient->id)) {
                return;
            }
            $dedupKey = ((int)$recipient->id) . '|' . $roleKey;
            if (isset($sentNotifKeys[$dedupKey])) {
                return;
            }
            $sentNotifKeys[$dedupKey] = true;

            $payload = [
                'judul' => $judul,
                'pesan' => $pesan,
                'url'   => $url,
            ];

            if (class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::insertNotificationRow($recipient, (int)$recipient->id, $type, $payload, $legacyTipe);
            } else {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'type'            => $type,
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $recipient->id,
                    'data'            => json_encode($payload),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }

            if (!empty($recipient->token_google)) {
                $kunciFcm[] = $recipient->token_google;
            }
        };

        $resolveMultipleUsers = function ($rawVal) use ($allUsers): array {
            $found = [];
            if (empty($rawVal)) {
                return $found;
            }
            $items = is_array($rawVal) ? $rawVal : [(string)$rawVal];
            foreach ($items as $item) {
                $uExact = User::findByIdentifier((string)$item, $allUsers);
                if ($uExact) {
                    $found[(int)$uExact->id] = $uExact;
                    continue;
                }
                // Jika berisi beberapa nama dipisah titik koma / baris baru
                foreach (preg_split('/[;\n]+/', (string)$item) as $part) {
                    $uPart = User::findByIdentifier($part, $allUsers);
                    if ($uPart) {
                        $found[(int)$uPart->id] = $uPart;
                    }
                }
            }
            return array_values($found);
        };

        // 6a. Simpan Penugasan & Notifikasi untuk seluruh Anggota / Peserta Rapat yang dipilih
        if (is_array($pegawai)) {
            foreach ($pegawai as $nipOrName) {
                $user = User::findByIdentifier((string)$nipOrName, $allUsers);

                $tugas = new penugasan();
                $tugas->id_kegiatan      = $taskId;
                $tugas->niplama          = $user ? $user->niplama : (string)$nipOrName;
                $tugas->peserta          = $user ? $user->nama_lengkap : (string)$nipOrName;
                $tugas->status_kehadiran = 'Belum Hadir';
                $tugas->save();

                if ($user) {
                    $sendRapatNotif(
                        $user,
                        'peserta',
                        'App\Notifications\UndanganRapatNotification',
                        'Undangan Rapat: ' . $request->text,
                        'Anda ditugaskan sebagai peserta rapat "' . $request->text . '" oleh ' . $pjNama . ' pada ' . $tglLabel . ' pukul ' . $jamLabel . ' WITA. Tempat: ' . $tempatDesc,
                        '/daftarkegiatan/' . $taskId,
                        'rapat_undangan'
                    );
                }
            }
        }

        // 6b. Simpan Daftar Tamu dari Luar Kantor / Instansi (Eksternal) jika diundang
        if ($hasExternalGuests) {
            $tamuNamas     = (array) $request->input('tamu_nama', []);
            $tamuInstansis = (array) $request->input('tamu_instansi', []);
            $tamuJabatans  = (array) $request->input('tamu_jabatan', []);
            $tamuNips      = (array) $request->input('tamu_nip', []);

            $maxRows = max(count($tamuNamas), count($tamuInstansis));
            $seenExternal = [];
            for ($i = 0; $i < $maxRows; $i++) {
                $tNama     = trim((string) ($tamuNamas[$i] ?? ''));
                $tInstansi = trim((string) ($tamuInstansis[$i] ?? ''));
                $tJabatan  = trim((string) ($tamuJabatans[$i] ?? ''));
                $tNip      = trim((string) ($tamuNips[$i] ?? ''));

                if ($tNama === '' && $tInstansi === '') {
                    continue;
                }
                if ($tNama === '') {
                    $tNama = 'Perwakilan ' . $tInstansi;
                }
                if ($tInstansi === '') {
                    $tInstansi = 'Instansi / Kantor Luar';
                }

                $dedupKey = strtolower($tNama . '|' . $tInstansi);
                if (isset($seenExternal[$dedupKey])) {
                    continue;
                }
                $seenExternal[$dedupKey] = true;

                $ketParts = [
                    'Tamu Eksternal',
                    'Instansi: ' . $tInstansi,
                ];
                if ($tJabatan !== '') {
                    $ketParts[] = 'Jabatan: ' . $tJabatan;
                }

                $tugasTamu = new penugasan();
                $tugasTamu->id_kegiatan      = $taskId;
                $tugasTamu->niplama          = $tNip !== '' ? $tNip : 'EKSTERNAL';
                $tugasTamu->peserta          = $tNama;
                $tugasTamu->status_kehadiran = 'Belum Hadir';
                $tugasTamu->keterangan       = implode(' | ', $ketParts);
                $tugasTamu->save();
            }
        }

        // 7. Notifikasi Khusus untuk Pemimpin Rapat (Untuk Persetujuan — langsung arahkan ke detail rapat)
        $userPemimpin = User::findByIdentifier($request->pemimpin, $allUsers);
        if ($userPemimpin) {
            $sendRapatNotif(
                $userPemimpin,
                'pemimpin',
                'App\Notifications\ApprovalRapatNotification',
                'Permohonan Persetujuan Rapat: ' . $request->text,
                'Anda ditunjuk sebagai Pemimpin Rapat untuk "' . $request->text . '" pada ' . $tglLabel . ' pukul ' . $jamLabel . ' WITA. Silakan buka detail rapat untuk Menyetujui atau Menolak pelaksanaan rapat.',
                '/daftarkegiatan/' . $taskId,
                'rapat_approval'
            );
        }

        // 7b. Notifikasi Khusus untuk Ketua Tim / Penanggung Jawab (PJ) Rapat
        if (!empty($pjNama)) {
            $userPj = User::findByIdentifier($pjNama, $allUsers);
            if ($userPj && (!$userPemimpin || (int)$userPemimpin->id !== (int)$userPj->id)) {
                $sendRapatNotif(
                    $userPj,
                    'pj',
                    'App\Notifications\PenugasanKegiatanNotification',
                    'Penunjukan Ketua Tim / PJ Rapat: ' . $request->text,
                    'Anda ditunjuk sebagai Ketua Tim / Penanggung Jawab (PJ) untuk rapat "' . $request->text . '" pada ' . $tglLabel . ' pukul ' . $jamLabel . ' WITA. Anda dapat meninjau & menyetujui rapat ini.',
                    '/daftarkegiatan/' . $taskId,
                    'rapat_pj'
                );
            }
        }

        // 8. Notifikasi Khusus untuk Notulis
        foreach ($resolveMultipleUsers($request->notulis) as $userNotulis) {
            $sendRapatNotif(
                $userNotulis,
                'notulis',
                'App\Notifications\NotulisRapatNotification',
                'Penugasan Notulis Rapat: ' . $request->text,
                'Anda ditugaskan sebagai Notulis pada rapat "' . $request->text . '" oleh ' . $pjNama . ' (' . $tglLabel . ' pukul ' . $jamLabel . ' WITA).',
                '/daftarkegiatan/' . $taskId,
                'rapat_notulis'
            );
        }

        // 8b. Notifikasi Khusus untuk Tim Dokumentasi
        foreach ($resolveMultipleUsers($request->tim_dokumentasi) as $userDok) {
            $sendRapatNotif(
                $userDok,
                'dokumentasi',
                'App\Notifications\PeranKhususNotification',
                'Penugasan Tim Dokumentasi Rapat: ' . $request->text,
                'Anda ditugaskan sebagai Tim Dokumentasi pada rapat "' . $request->text . '" oleh ' . $pjNama . ' (' . $tglLabel . ' pukul ' . $jamLabel . ' WITA).',
                '/daftarkegiatan/' . $taskId,
                'rapat_dokumentasi'
            );
        }

        $kunciFcm = array_values(array_unique($kunciFcm));

        // 9. Kirim Push Notification ke Google FCM jika token tersedia
        if (!empty($kunciFcm)) {
            $path_to_fcm = "https://fcm.googleapis.com/fcm/send";
            $server_key  = "AAAAt-obBhI:APA91bG4Dp9xeJoq7HmrZ1aQbhfErrBUdDk-kczCgo9wiFvQubkuYuPpQ5knzqDw4gnPt9bikoQpLyAjvzpoIBH_65mK7gY5EK7J-u9GI4KkOnL4z2x4Haxr0_oRD91yLiRHMCT27KYM";

            $headers = [
                "Authorization:key=" . $server_key,
                "Content-Type:application/json",
            ];

            $fields = [
                "registration_ids" => $kunciFcm,
                "priority"         => "normal",
                "notification"     => [
                    "title"              => 'Undangan Rapat: ' . $request->text,
                    "body"               => 'Jadwal: ' . date('d M Y', strtotime($request->start_date)) . ' ' . $request->start_jam,
                    "android_channel_id" => "default",
                ],
            ];

            $payload = json_encode($fields);

            $curl_session = curl_init();
            curl_setopt($curl_session, CURLOPT_URL, $path_to_fcm);
            curl_setopt($curl_session, CURLOPT_POST, true);
            curl_setopt($curl_session, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($curl_session, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl_session, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl_session, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($curl_session, CURLOPT_POSTFIELDS, $payload);
            curl_exec($curl_session);
            curl_close($curl_session);
        }

        return redirect()->route('booking-ruangan.index', ['rapat_id' => $task->id, 'date' => $task->start_date])
            ->with('success', 'Rapat "' . $request->text . '" berhasil diterbitkan! Silakan konfirmasi pilihan Ruangan Rapat & Akun Zoom di bawah ini.');
    }

    /**
     * Menghapus agenda rapat
     */
    public function destroy($id)
    {
        $task = Task::find($id);
        $actor = \App\Support\SsoAuth::user();
        if ($task && $actor && method_exists($actor, 'canManageTask') && !$actor->canManageTask($task)) {
            return redirect()->back()->with('error', 'Akses ditolak: Hanya PJ/Pemimpin Rapat, pembuat agenda, Pimpinan/Madya, Sekretaris, atau Super Admin yang dapat menghapus rapat ini.');
        }

        $notified = 0;
        if ($task) {
            $notified = \App\Support\PstRotationHelper::notifyTaskDeleted($task, $actor);
            \App\SubKegiatan::where('task_id', $id)->delete();
            \App\penugasan::where('id_kegiatan', $id)->delete();
            \App\RoomBooking::where('task_id', $id)->delete();
            $task->delete();
        }

        $msg = 'Agenda rapat berhasil dihapus!' . ($notified > 0 ? " Notifikasi penghapusan telah dikirim ke {$notified} orang." : '');
        $prev = (string) url()->previous();
        if (str_contains($prev, '/daftarkegiatan/') || str_contains($prev, '/detail_kegiatan/') || str_contains($prev, '/lihatkegiatan/')) {
            return redirect()->route('rapat')->with('success', $msg);
        }
        return redirect()->back()->with('success', $msg);
    }
}