<?php

namespace App\Http\Controllers;

use App\PakaianDinas;
use App\HariBesar;
use App\Support\DressCodeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PakaianDinasController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function authorizeSdm()
    {
        $user = \App\Support\SsoAuth::user();
        if (!$user) {
            abort(401);
        }
        $allowed = \App\Support\SimpatiRoles::canManageSdm($user);
        if (!$allowed) {
            abort(403, 'Akses ditolak: Pengelolaan Pakaian Dinas & Hari Besar hanya untuk Super Admin dan Admin SDM.');
        }
        return $user;
    }

    /**
     * Tampilkan halaman pengelolaan pakaian dinas dan kalender hari besar
     */
    public function index(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if (!\App\Support\SimpatiRoles::canManageSdm($user)) {
            return redirect()->route('dashboard')->with('error', 'Akses ditolak: Pengelolaan Pakaian Dinas & Hari Besar khusus untuk Super Admin dan Admin SDM.');
        }

        $tab = $request->query('tab', 'pakaian');

        // Nonaktifkan & sembunyikan aturan akhir pekan (Sabtu=6 / Minggu=0) — pakaian dinas hanya Senin s.d. Jumat
        $isWeekendRow = function ($r): bool {
            $name = strtolower(trim((string) ($r->nama_hari ?? '')));
            $hk   = $r->hari_kode;
            return $name === 'sabtu' || str_starts_with($name, 'sabtu ')
                || $name === 'minggu' || str_starts_with($name, 'minggu ')
                || ($hk !== null && ((int)$hk === 0 || (int)$hk === 6));
        };

        $allPakaian = PakaianDinas::all();
        foreach ($allPakaian as $row) {
            if ($isWeekendRow($row) && $row->is_aktif) {
                $row->is_aktif = false;
                $row->save();
            }
        }

        $pakaianList = $allPakaian->reject($isWeekendRow)->sortBy(function ($r) {
            $name = strtolower(trim((string) ($r->nama_hari ?? '')));
            $hk   = $r->hari_kode;
            if ($name === 'senin' || str_starts_with($name, 'senin ') || ((int)$hk === 1 && !str_contains($name, 'korpri'))) return '01_' . $r->id;
            if ($name === 'selasa' || str_starts_with($name, 'selasa ') || (int)$hk === 2) return '02_' . $r->id;
            if ($name === 'rabu' || str_starts_with($name, 'rabu ') || (int)$hk === 3) return '03_' . $r->id;
            if ($name === 'kamis' || str_starts_with($name, 'kamis ') || (int)$hk === 4) return '04_' . $r->id;
            if ($name === 'jumat' || str_starts_with($name, 'jumat ') || (int)$hk === 5) return '05_' . $r->id;
            if (str_contains($name, 'korpri') || (int)$hk === 17) return '10_' . $r->id;
            if (str_contains($name, 'adat')) return '11_' . $r->id;
            if (str_contains($name, 'khusus') || str_contains($name, 'lapangan')) return '12_' . $r->id;
            return '50_' . $r->id;
        })->values();
        $hariBesarList = HariBesar::orderBy('tanggal_format', 'asc')->get();

        return view('admin.pakaian_dinas.index', compact('pakaianList', 'hariBesarList', 'tab'));
    }

    /**
     * Deteksi hari_kode otomatis dari nama_hari agar tidak pernah ter-reset menjadi NULL
     */
    protected function resolveHariKode(?string $namaHari, $inputHariKode = null, $existingHariKode = null, ?string $kategori = null): ?int
    {
        if ($inputHariKode !== null && $inputHariKode !== '' && is_numeric($inputHariKode)) {
            return (int) $inputHariKode;
        }
        $n = strtolower(trim((string) $namaHari));
        $map = [
            'minggu' => 0,
            'senin'  => 1,
            'selasa' => 2,
            'rabu'   => 3,
            'kamis'  => 4,
            'jumat'  => 5,
            'sabtu'  => 6,
        ];
        foreach ($map as $dayName => $code) {
            if ($n === $dayName || str_starts_with($n, $dayName . ' ')) {
                return $code;
            }
        }
        if (str_contains($n, 'korpri')) {
            return 17;
        }
        if ($kategori === 'harian' && $existingHariKode !== null && is_numeric($existingHariKode)) {
            return (int) $existingHariKode;
        }
        return ($existingHariKode !== null && is_numeric($existingHariKode)) ? (int) $existingHariKode : null;
    }

    /**
     * Kirim notifikasi perubahan pakaian dinas ke seluruh pegawai BPS
     */
    protected function broadcastPakaianNotification(PakaianDinas $p, $actor = null): int
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('notifications') || !\Illuminate\Support\Facades\Schema::hasTable('users')) {
            return 0;
        }

        $actorName = ($actor && !empty($actor->nama_lengkap)) ? $actor->nama_lengkap : 'Admin SDM';
        $catatan = trim((string) ($p->deskripsi ?? ''));
        $pesan = "Ketentuan pakaian dinas {$p->nama_hari} diperbarui ({$actorName}): Atasan \"{$p->atasan}\" & Bawahan \"{$p->bawahan}\".";
        if ($catatan !== '') {
            $pesan .= " Catatan: {$catatan}";
        }

        $payload = [
            'judul'      => 'Perubahan Pakaian Dinas (' . $p->nama_hari . ')',
            'pesan'      => $pesan,
            'pakaian_id' => (int) $p->id,
            'hari'       => $p->nama_hari,
            'atasan'     => $p->atasan,
            'bawahan'    => $p->bawahan,
            'url'        => '/dashboard',
        ];

        $sent = 0;
        $notifiedIds = [];
        try {
            $allUsers = \App\User::all();
            foreach ($allUsers as $u) {
                $uid = (int) $u->id;
                if ($uid <= 0 || in_array($uid, $notifiedIds, true)) {
                    continue;
                }
                $notifiedIds[] = $uid;
                if (class_exists(\App\Support\PstRotationHelper::class)) {
                    if (\App\Support\PstRotationHelper::insertNotificationRow($u, $uid, 'App\Notifications\InformasiPakaianNotification', $payload, 'pakaian')) {
                        $sent++;
                    }
                }
            }
            // Pastikan user SSO aktif (jika ID virtual SSO belum ada di tabel users) juga ikut menerima notifikasi
            if ($actor && !empty($actor->id) && !in_array((int) $actor->id, $notifiedIds, true) && class_exists(\App\Support\PstRotationHelper::class)) {
                if (\App\Support\PstRotationHelper::insertNotificationRow($actor, (int) $actor->id, 'App\Notifications\InformasiPakaianNotification', $payload, 'pakaian')) {
                    $sent++;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi perubahan pakaian dinas: ' . $e->getMessage());
        }

        return $sent;
    }

    /**
     * Simpan pakaian dinas baru (Baju Adat, Pakaian Khusus, dll)
     */
    public function storePakaian(Request $request)
    {
        $actor = $this->authorizeSdm();
        try {
            $namaHari = trim((string) $request->input('nama_hari', 'Pakaian Baru'));
            $atasan   = trim((string) $request->input('atasan', 'Atasan Seragam'));
            $bawahan  = trim((string) $request->input('bawahan', 'Celana Hitam'));
            $kategori = $request->input('kategori', 'khusus');
            $hariKode = $this->resolveHariKode($namaHari, $request->input('hari_kode'), null, $kategori);
            $nameLower = strtolower($namaHari);
            if ($hariKode === 0 || $hariKode === 6 || $nameLower === 'sabtu' || str_starts_with($nameLower, 'sabtu ') || $nameLower === 'minggu' || str_starts_with($nameLower, 'minggu ')) {
                $weekendMsg = 'Pakaian dinas hanya berlaku hari kerja (Senin s.d. Jumat). Hari Sabtu dan Minggu tidak memiliki pakaian dinas.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $weekendMsg], 422);
                }
                return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', $weekendMsg);
            }
            if ($hariKode !== null && $hariKode >= 1 && $hariKode <= 5 && !$request->filled('kategori')) {
                $kategori = 'harian';
            }
            $autoColor = DressCodeHelper::detectGarmentColor($atasan, '#1e3a8a')['fill'];

            $p = PakaianDinas::create([
                'hari_kode'   => $hariKode,
                'nama_hari'   => $namaHari,
                'kategori'    => $kategori,
                'atasan'      => $atasan,
                'bawahan'     => $bawahan,
                'deskripsi'   => $request->input('deskripsi'),
                'logo'        => $request->input('logo', 'bps'),
                'color_hex'   => $request->input('color_hex') ?: $autoColor,
                'badge_class' => $request->input('badge_class', 'bg-blue-900 text-white'),
                'is_aktif'    => $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true,
            ]);

            $notifSent = $this->broadcastPakaianNotification($p, $actor);
            $msg = 'Data pakaian dinas berhasil disimpan' . ($notifSent > 0 ? " & notifikasi dikirim ke {$notifSent} pegawai." : '.');

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => $msg, 'notified_count' => $notifSent, 'redirect' => route('admin.pakaian.index', ['tab' => 'pakaian'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('success', $msg);
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menambahkan pakaian: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', 'Gagal menambahkan pakaian: ' . $e->getMessage());
        }
    }

    /**
     * Update data pakaian dinas
     */
    public function updatePakaian(Request $request, $id)
    {
        $actor = $this->authorizeSdm();
        try {
            $p = PakaianDinas::find($id);
            if (!$p) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => "Data pakaian dinas #{$id} tidak ditemukan."], 404);
                }
                return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', "Data pakaian dinas #{$id} tidak ditemukan.");
            }

            $namaHari = trim((string) $request->input('nama_hari', $p->nama_hari));
            $atasan   = trim((string) $request->input('atasan', $p->atasan));
            $bawahan  = trim((string) $request->input('bawahan', $p->bawahan));
            $kategori = $request->filled('kategori') ? $request->input('kategori') : ($p->kategori ?: 'harian');

            // Pertahankan & pulihkan hari_kode agar perubahan pakaian hari ini langsung tampil di Dashboard!
            $hariKode = $this->resolveHariKode($namaHari, $request->input('hari_kode'), $p->hari_kode, $kategori);
            $nameLower = strtolower($namaHari);
            if ($hariKode === 0 || $hariKode === 6 || $nameLower === 'sabtu' || str_starts_with($nameLower, 'sabtu ') || $nameLower === 'minggu' || str_starts_with($nameLower, 'minggu ')) {
                $weekendMsg = 'Pakaian dinas hanya berlaku hari kerja (Senin s.d. Jumat). Hari Sabtu dan Minggu tidak memiliki pakaian dinas.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $weekendMsg], 422);
                }
                return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', $weekendMsg);
            }
            if ($hariKode !== null && $hariKode >= 1 && $hariKode <= 5 && !$request->filled('kategori')) {
                $kategori = 'harian';
            }

            $autoColor = DressCodeHelper::detectGarmentColor($atasan, $p->color_hex ?: '#1e3a8a')['fill'];

            $p->hari_kode   = $hariKode;
            $p->nama_hari   = $namaHari;
            $p->kategori    = $kategori;
            $p->atasan      = $atasan;
            $p->bawahan     = $bawahan;
            $p->deskripsi   = $request->has('deskripsi') ? $request->input('deskripsi') : $p->deskripsi;
            $p->logo        = $request->filled('logo') ? $request->input('logo') : ($p->logo ?: 'bps');
            $p->color_hex   = $request->filled('color_hex') ? $request->input('color_hex') : $autoColor;
            $p->badge_class = $request->filled('badge_class') ? $request->input('badge_class') : $p->badge_class;
            $p->is_aktif    = $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true;
            $p->save();

            // Kirim notifikasi otomatis ke seluruh pegawai bahwa ada perubahan pakaian dinas
            $notifSent = $this->broadcastPakaianNotification($p, $actor);
            $msg = 'Pakaian dinas ' . $p->nama_hari . ' berhasil diperbarui' . ($notifSent > 0 ? " & notifikasi dikirim ke {$notifSent} pegawai." : '.');

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success'        => true,
                    'message'        => $msg,
                    'notified_count' => $notifSent,
                    'redirect'       => route('admin.pakaian.index', ['tab' => 'pakaian']),
                ]);
            }
            if ($request->filled('redirect_to')) {
                return redirect($request->input('redirect_to'))->with('success', $msg);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('success', $msg);
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui pakaian: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', 'Gagal memperbarui pakaian: ' . $e->getMessage());
        }
    }

    /**
     * Hapus pakaian dinas
     */
    public function destroyPakaian($id)
    {
        $this->authorizeSdm();
        try {
            $p = PakaianDinas::find($id);
            if ($p) {
                $p->delete();
            }
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Pakaian dinas berhasil dihapus.', 'redirect' => route('admin.pakaian.index', ['tab' => 'pakaian'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('success', 'Pakaian dinas berhasil dihapus.');
        } catch (\Throwable $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus pakaian: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'pakaian'])->with('error', 'Gagal menghapus pakaian: ' . $e->getMessage());
        }
    }

    /**
     * Simpan Hari Besar baru (Misal: Sumpah Pemuda, HUT RI, dll)
     */
    public function storeHariBesar(Request $request)
    {
        $this->authorizeSdm();
        try {
            $isMonthly17 = $request->has('is_recurring_monthly') || $request->input('is_recurring_monthly') === '1' || $request->input('is_recurring_monthly') === true;
            $isYearly = $request->has('is_recurring_yearly') || $request->input('is_recurring_yearly') === '1' || $request->input('is_recurring_yearly') === true;
            $datePicker = $request->input('tanggal_picker');
            $tanggalFormat = $request->input('tanggal_format');

            if ($isMonthly17) {
                $tanggalFormat = 'tanggal_17';
            } elseif (!empty($datePicker)) {
                try {
                    $cDate = \Carbon\Carbon::parse($datePicker);
                    $tanggalFormat = $isYearly ? $cDate->format('m-d') : $cDate->format('Y-m-d');
                } catch (\Throwable $e) {
                    $tanggalFormat = substr(trim($datePicker), 0, 10);
                }
            } elseif (empty($tanggalFormat)) {
                $tanggalFormat = \Carbon\Carbon::now('Asia/Makassar')->format('m-d');
            }

            $tanggalFormat = substr(trim($tanggalFormat), 0, 10);

            HariBesar::create([
                'nama_peringatan'      => $request->input('nama_peringatan', 'Hari Peringatan'),
                'tanggal_format'       => $tanggalFormat,
                'is_recurring_monthly' => (bool)$isMonthly17,
                'jenis_pakaian'        => $request->input('jenis_pakaian', 'Baju Batik KORPRI'),
                'logo'                 => $request->input('logo', 'korpri'),
                'keterangan'           => $request->input('keterangan'),
                'is_aktif'             => $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true,
            ]);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Peringatan Hari Besar berhasil ditambahkan.', 'redirect' => route('admin.pakaian.index', ['tab' => 'hari_besar'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('success', 'Peringatan Hari Besar berhasil ditambahkan.');
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menambahkan Hari Besar: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', 'Gagal menambahkan Hari Besar: ' . $e->getMessage());
        }
    }

    /**
     * Update data Hari Besar
     */
    public function updateHariBesar(Request $request, $id)
    {
        $this->authorizeSdm();
        try {
            $hb = HariBesar::find($id);
            if (!$hb) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => "Data Hari Besar #{$id} tidak ditemukan."], 404);
                }
                return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', "Data Hari Besar #{$id} tidak ditemukan.");
            }

            $isMonthly17 = $request->has('is_recurring_monthly') || $request->input('is_recurring_monthly') === '1' || $request->input('is_recurring_monthly') === true;
            $isYearly = $request->has('is_recurring_yearly') || $request->input('is_recurring_yearly') === '1' || $request->input('is_recurring_yearly') === true;
            $datePicker = $request->input('tanggal_picker');
            $tanggalFormat = $request->input('tanggal_format');

            if ($isMonthly17) {
                $tanggalFormat = 'tanggal_17';
            } elseif (!empty($datePicker)) {
                try {
                    $cDate = \Carbon\Carbon::parse($datePicker);
                    $tanggalFormat = $isYearly ? $cDate->format('m-d') : $cDate->format('Y-m-d');
                } catch (\Throwable $e) {
                    $tanggalFormat = substr(trim($datePicker), 0, 10);
                }
            } elseif (empty($tanggalFormat)) {
                $tanggalFormat = $hb->tanggal_format;
            }

            $tanggalFormat = substr(trim($tanggalFormat), 0, 10);

            $hb->nama_peringatan      = $request->input('nama_peringatan', $hb->nama_peringatan);
            $hb->tanggal_format       = $tanggalFormat;
            $hb->is_recurring_monthly = (bool)$isMonthly17;
            $hb->jenis_pakaian        = $request->input('jenis_pakaian', $hb->jenis_pakaian);
            $hb->logo                 = $request->input('logo', $hb->logo ?: 'korpri');
            $hb->keterangan           = $request->input('keterangan', $hb->keterangan);
            $hb->is_aktif             = $request->has('is_aktif') ? (bool)$request->input('is_aktif') : true;
            $hb->save();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Data Hari Besar "' . $hb->nama_peringatan . '" berhasil diperbarui.', 'redirect' => route('admin.pakaian.index', ['tab' => 'hari_besar'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('success', 'Data Hari Besar "' . $hb->nama_peringatan . '" berhasil diperbarui.');
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal memperbarui Hari Besar: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', 'Gagal memperbarui Hari Besar: ' . $e->getMessage());
        }
    }

    /**
     * Hapus Hari Besar
     */
    public function destroyHariBesar($id)
    {
        $this->authorizeSdm();
        try {
            $hb = HariBesar::find($id);
            if ($hb) {
                $hb->delete();
            }
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Hari Besar berhasil dihapus.', 'redirect' => route('admin.pakaian.index', ['tab' => 'hari_besar'])]);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('success', 'Hari Besar berhasil dihapus.');
        } catch (\Throwable $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Gagal menghapus Hari Besar: ' . $e->getMessage()], 500);
            }
            return redirect()->route('admin.pakaian.index', ['tab' => 'hari_besar'])->with('error', 'Gagal menghapus Hari Besar: ' . $e->getMessage());
        }
    }
}
