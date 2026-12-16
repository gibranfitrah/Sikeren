<?php

namespace App\Http\Controllers;

use App\JadwalLayanan;
use App\Support\SimpatiRoles;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SimpatiJadwalController extends Controller
{
    public const STATUSES = ['Belum Mengisi Absen', 'Terjadwal', 'Hadir', 'Tidak Hadir', 'Berhalangan', 'Keluar Dinas', 'Keluar Pribadi', 'Izin', 'Cuti', 'Sakit', 'Tugas Luar', 'Diganti', 'Alpa'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = $this->authorizeSimpati();

        $isSuper     = SimpatiRoles::isSuperAdmin($user);
        $manageable  = SimpatiRoles::manageableGrups($user);

        // Strict isolation: Admin yang tidak membawahi grup layanan (mis. Admin SDM, Ruangan, Zoom, Sekretaris)
        // langsung diarahkan ke halaman bidangnya sendiri dan tidak bisa membuka jadwal grup lain.
        if (!$isSuper && empty($manageable)) {
            return redirect(SimpatiRoles::homeUrlForAdmin($user))
                ->with('error', 'Halaman Kelola Jadwal Layanan bukan bagian dari role admin Anda. Anda diarahkan langsung ke bidang tugas Anda.');
        }

        $defaultGrup = (!$isSuper && count($manageable) > 0) ? $manageable[0] : 'pst';
        $grups = $isSuper ? array_keys(SimpatiRoles::GRUPS) : $manageable;
        $grup  = $request->query('grup', $defaultGrup);
        if (!in_array($grup, $grups, true)) {
            if (!$isSuper) {
                return redirect()->route('simpati.jadwal.index', ['grup' => $defaultGrup, 'bulan' => $request->query('bulan')])
                    ->with('error', 'Akses dibatasi: Anda hanya dapat mengelola jadwal ' . implode(' & ', array_map([SimpatiRoles::class, 'grupLabel'], $manageable)) . '.');
            }
            $grup = $defaultGrup;
        }

        $bulanInput = $request->query('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulanInput)) {
            $bulanInput = now()->format('Y-m');
        }
        [$tahun, $bulan] = array_map('intval', explode('-', $bulanInput));

        // Auto-sinkronkan rotasi harian berimbang PST & jadwal PPID (2 Sesi) untuk 1 bulan penuh (cepat & aman)
        if (class_exists(\App\Support\PstRotationHelper::class)) {
            if ($grup === 'pst') {
                \App\Support\PstRotationHelper::syncMonth($tahun, $bulan);
            }
            \App\Support\PstRotationHelper::syncPpidMonth($tahun, $bulan);
        }

        $firstDay  = Carbon::create($tahun, $bulan, 1);
        $lastDay   = $firstDay->copy()->endOfMonth();
        $entries   = $this->entriesForMonth($grup, $tahun, $bulan);

        // Kalender: grid Senin-Minggu
        $gridStart = $firstDay->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd   = $lastDay->copy()->endOfWeek(Carbon::MONDAY);
        $cells     = [];
        for ($d = $gridStart->copy(); $d->lte($gridEnd); $d->addDay()) {
            $cells[] = $d->toDateString();
        }

        $byDate = collect($entries)->groupBy('tanggal');

        // Hitung total entri per grup dengan 1 query agregat cepat
        $grupCounts = [];
        if (Schema::hasTable('jadwal_layanans')) {
            $rawCounts = JadwalLayanan::bulan($tahun, $bulan)
                ->select('grup', DB::raw('count(*) as total'))
                ->groupBy('grup')
                ->pluck('total', 'grup')
                ->toArray();
            foreach ($grups as $g) {
                $grupCounts[$g] = $rawCounts[$g] ?? 0;
            }
        } else {
            foreach ($grups as $g) {
                $grupCounts[$g] = 0;
            }
        }

        $manageable = SimpatiRoles::manageableGrups($user);
        $prevBulan  = $firstDay->copy()->subMonthNoOverflow()->format('Y-m');
        $nextBulan  = $firstDay->copy()->addMonthNoOverflow()->format('Y-m');

        return view('admin.simpati.jadwal', [
            'grup'        => $grup,
            'grups'       => $grups,
            'grupCounts'  => $grupCounts,
            'manageable'  => $manageable,
            'bulanInput'  => $bulanInput,
            'prevBulan'   => $prevBulan,
            'nextBulan'   => $nextBulan,
            'bulanLabel'  => $firstDay->translatedFormat('F Y'),
            'firstDay'    => $firstDay,
            'cells'       => $cells,
            'byDate'      => $byDate,
            'entries'     => $entries,
            'statuses'    => self::STATUSES,
            'grupLabel'   => SimpatiRoles::grupLabel($grup),
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->authorizeSimpati();

        $request->validate([
            'grup'       => 'required|in:' . implode(',', array_keys(SimpatiRoles::GRUPS)),
            'tanggal'    => 'required|date',
            'user_id'    => 'required_without:nama|nullable|integer|exists:users,id',
            'nama'       => 'required_without:user_id|nullable|string|max:200',
            'niplama'    => 'nullable|string|max:15',
            'sesi'       => 'nullable|integer|in:1,2',
            'jam_mulai'  => 'nullable|date_format:H:i',
            'jam_selesai'=> 'nullable|date_format:H:i|after:jam_mulai',
            'status'     => 'required|in:' . implode(',', self::STATUSES),
            'keterangan' => 'nullable|string|max:300',
        ]);

        $grup = $request->input('grup');
        $this->authorizeGrup($user, $grup);

        $model = new JadwalLayanan();
        $model->grup      = $grup;
        $model->tanggal   = $request->input('tanggal');
        $model->sesi      = $request->input('sesi');
        $model->jam_mulai = $request->input('jam_mulai');
        $model->jam_selesai = $request->input('jam_selesai');
        $model->status    = $request->input('status');
        $model->sumber    = 'manual';
        $model->keterangan = $request->input('keterangan');

        if ($request->filled('user_id')) {
            $target = User::findOrFail($request->input('user_id'));
            $model->user_id = $target->id;
            $model->nama    = $target->nama_lengkap;
            $model->niplama = $target->niplama;
        } else {
            $model->nama    = trim($request->input('nama'));
            $model->niplama = $request->input('niplama');
        }

        $model->save();

        return $this->backWithSuccess($request, 'Jadwal ' . $model->nama . ' pada ' . Carbon::parse($model->tanggal)->translatedFormat('d F Y') . ' berhasil disimpan.');
    }

    public function updateStatus(Request $request, $id)
    {
        $user = $this->authorizeSimpati();

        $request->validate([
            'status'             => 'required|in:' . implode(',', self::STATUSES),
            'pengganti_user_id'  => 'nullable',
            'pengganti_nama'     => 'nullable|string|max:255',
            'pengganti_niplama'  => 'nullable|string|max:50',
            'keterangan'         => 'nullable|string|max:255',
        ]);

        $model = JadwalLayanan::findOrFail($id);
        $this->authorizeGrup($user, $model->grup);

        $prevStatus        = (string)$model->status;
        $prevPenggantiNama = trim((string)($model->pengganti_nama ?? ''));

        $model->status = $request->input('status');
        $shouldBroadcastReplacement = false;
        $shouldNotifyAssigned = false;
        $resolvedPenggantiUser = null;
        $penggantiNipInput = trim((string)$request->input('pengganti_niplama', ''));

        if ($request->filled('pengganti_nama')) {
            $penggantiNamaInput = trim((string)$request->input('pengganti_nama'));
            $rawPenggantiUid = is_numeric($request->input('pengganti_user_id')) ? (int)$request->input('pengganti_user_id') : null;
            if (class_exists(\App\Support\PstRotationHelper::class)) {
                $resolvedPenggantiUser = \App\Support\PstRotationHelper::resolveUserByOfficer(
                    $rawPenggantiUid,
                    $penggantiNipInput !== '' ? $penggantiNipInput : null,
                    $penggantiNamaInput
                );
            }
            $model->pengganti_user_id = $resolvedPenggantiUser ? $resolvedPenggantiUser->id : $rawPenggantiUid;
            $model->pengganti_nama = $penggantiNamaInput;
            if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                $model->klaim_dibuka = false;
            }
            if ($request->filled('keterangan')) {
                $model->keterangan = $request->input('keterangan');
            } else {
                $model->keterangan = 'Digantikan oleh ' . $model->pengganti_nama;
            }
            if (in_array($model->grup, ['pst', 'ppid'], true)) {
                $shouldNotifyAssigned = true;
            }
        } elseif (in_array($model->status, ['Izin', 'Cuti', 'Sakit', 'Tugas Luar', 'Berhalangan', 'Diganti'], true)) {
            $model->pengganti_user_id = null;
            $model->pengganti_nama = null;
            if ($request->filled('keterangan')) {
                $model->keterangan = $request->input('keterangan');
            }
            if ($model->grup === 'pst') {
                if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                    $model->klaim_dibuka = true;
                }
                $shouldBroadcastReplacement = true;
            }
        } else {
            $model->pengganti_user_id = null;
            $model->pengganti_nama = null;
            if ($request->filled('keterangan')) {
                $model->keterangan = $request->input('keterangan');
            } elseif (!empty($model->keterangan) && stripos($model->keterangan, 'Digantikan') !== false) {
                $model->keterangan = null;
            }
            if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                $model->klaim_dibuka = false;
            }
        }

        $model->save();

        $notifCount = 0;
        $isChangedAssignment = (strcasecmp($prevPenggantiNama, trim((string)($model->pengganti_nama ?? ''))) !== 0 || $prevStatus !== $model->status);
        if ($shouldNotifyAssigned && class_exists(\App\Support\PstRotationHelper::class)) {
            // Penunjukan langsung: kirim notifikasi HANYA ke petugas pengganti yang dipilih (& petugas asal), BUKAN broadcast siapa cepat dia dapat
            $notifCount = \App\Support\PstRotationHelper::notifyPstReplacementAssigned(
                $model,
                $resolvedPenggantiUser,
                false,
                !$isChangedAssignment,
                $penggantiNipInput !== '' ? $penggantiNipInput : null
            );
        } elseif ($shouldBroadcastReplacement && class_exists(\App\Support\PstRotationHelper::class)) {
            $notifCount = \App\Support\PstRotationHelper::notifyPstReplacementNeeded($model, $model->keterangan ?: $model->status, !$isChangedAssignment);
        }

        $msg = 'Status ' . $model->nama . ' diperbarui menjadi ' . $model->status;
        if ($model->pengganti_nama) {
            $msg .= ' (Pengganti: ' . $model->pengganti_nama . ')';
            if ($notifCount > 0) {
                $msg .= ' — Notifikasi penugasan telah dikirim langsung ke ' . $model->pengganti_nama . ' dan tampil di Dashboard.';
            }
        } elseif ($notifCount > 0) {
            $msg .= ' — Notifikasi permintaan pengganti telah dikirim ke ' . $notifCount . ' rekan bertugas.';
        }
        $msg .= '.';

        return $this->backWithSuccess($request, $msg);
    }

    public function update(Request $request, $id)
    {
        $user = $this->authorizeSimpati();

        $model = JadwalLayanan::findOrFail($id);
        $this->authorizeGrup($user, $model->grup);

        $request->validate([
            'tanggal'     => 'required|date',
            'sesi'        => 'nullable|integer|in:1,2',
            'jam_mulai'   => 'nullable|date_format:H:i',
            'jam_selesai' => 'nullable|date_format:H:i',
            'status'      => 'required|in:' . implode(',', self::STATUSES),
            'keterangan'  => 'nullable|string|max:300',
        ]);

        $prevStatus        = (string)$model->status;
        $prevPenggantiNama = trim((string)($model->pengganti_nama ?? ''));

        $model->tanggal     = $request->input('tanggal');
        $model->sesi        = $request->input('sesi');
        $model->jam_mulai   = $request->input('jam_mulai');
        $model->jam_selesai = $request->input('jam_selesai');
        $model->status      = $request->input('status');
        $model->keterangan  = $request->input('keterangan');

        $shouldNotifyAssigned = false;
        $shouldBroadcastReplacement = false;
        $resolvedPenggantiUser = null;

        if ($request->filled('pengganti_nama')) {
            $penggantiNamaInput = trim((string)$request->input('pengganti_nama'));
            if (class_exists(\App\Support\PstRotationHelper::class)) {
                $resolvedPenggantiUser = \App\Support\PstRotationHelper::resolveUserByOfficer(
                    $request->input('pengganti_user_id'),
                    null,
                    $penggantiNamaInput
                );
            }
            $model->pengganti_user_id = $resolvedPenggantiUser ? $resolvedPenggantiUser->id : ($request->input('pengganti_user_id') ?: null);
            $model->pengganti_nama = $penggantiNamaInput;
            if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                $model->klaim_dibuka = false;
            }
            if (!$model->keterangan) {
                $model->keterangan = 'Digantikan oleh ' . $model->pengganti_nama;
            }
            if (in_array($model->grup, ['pst', 'ppid'], true)) {
                $shouldNotifyAssigned = true;
            }
        } elseif (in_array($model->status, ['Berhalangan', 'Izin', 'Cuti', 'Sakit', 'Tugas Luar', 'Diganti'], true)) {
            $model->pengganti_user_id = null;
            $model->pengganti_nama = null;
            if ($model->grup === 'pst') {
                if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                    $model->klaim_dibuka = true;
                }
                $shouldBroadcastReplacement = true;
            }
        } else {
            $model->pengganti_user_id = null;
            $model->pengganti_nama = null;
            if ($request->filled('keterangan')) {
                $model->keterangan = $request->input('keterangan');
            } elseif (!empty($model->keterangan) && stripos($model->keterangan, 'Digantikan') !== false) {
                $model->keterangan = null;
            }
            if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                $model->klaim_dibuka = false;
            }
        }

        if ($request->filled('user_id')) {
            $target = User::find($request->input('user_id'));
            if ($target) {
                $model->user_id = $target->id;
                $model->nama    = $target->nama_lengkap;
                $model->niplama = $target->niplama;
            }
        } elseif ($request->filled('nama')) {
            $model->nama = trim($request->input('nama'));
            if ($request->filled('niplama')) {
                $model->niplama = trim($request->input('niplama'));
            }
        }

        $model->save();

        $notifCount = 0;
        $isChangedAssignment = (strcasecmp($prevPenggantiNama, trim((string)($model->pengganti_nama ?? ''))) !== 0 || $prevStatus !== $model->status);
        if ($shouldNotifyAssigned && class_exists(\App\Support\PstRotationHelper::class)) {
            $notifCount = \App\Support\PstRotationHelper::notifyPstReplacementAssigned($model, $resolvedPenggantiUser, false, !$isChangedAssignment);
        } elseif ($shouldBroadcastReplacement && class_exists(\App\Support\PstRotationHelper::class)) {
            $notifCount = \App\Support\PstRotationHelper::notifyPstReplacementNeeded($model, $model->keterangan ?: $model->status, !$isChangedAssignment);
        }

        $msg = 'Jadwal ' . $model->nama . ' berhasil diperbarui';
        if ($shouldNotifyAssigned && $notifCount > 0) {
            $msg .= ' — Notifikasi pergantian terkirim ke ' . $notifCount . ' akun terkait';
        } elseif ($shouldBroadcastReplacement && $notifCount > 0) {
            $msg .= ' — Notifikasi permintaan pengganti terkirim ke ' . $notifCount . ' rekan bertugas';
        }
        $msg .= '.';

        return $this->backWithSuccess($request, $msg);
    }

    public function destroy(Request $request, $id)
    {
        $user = $this->authorizeSimpati();

        $model = JadwalLayanan::findOrFail($id);
        $this->authorizeGrup($user, $model->grup);

        $nama = $model->nama;
        $tgl  = Carbon::parse($model->tanggal)->translatedFormat('d F Y');
        $model->delete();

        return $this->backWithSuccess($request, 'Jadwal ' . $nama . ' pada ' . $tgl . ' dihapus.');
    }

    /** Unduh template XLSX (hanya baris judul kolom). */
    public function template(Request $request)
    {
        $user = $this->authorizeSimpati();
        $grup = $request->query('grup', 'pst');
        $this->authorizeGrup($user, $grup);

        $headings = ['Tanggal', 'NIP Lama', 'Nama', 'Sesi', 'Jam Mulai', 'Jam Selesai', 'Status', 'Keterangan'];

        $file = new class($headings) implements FromArray, WithHeadings {
            public function __construct(private array $headings)
            {
            }

            public function headings(): array
            {
                return $this->headings;
            }

            public function array(): array
            {
                return [];
            }
        };

        return Excel::download($file, 'template-jadwal-' . $grup . '-' . now()->format('Ym') . '.xlsx', \Maatwebsite\Excel\Excel::XLSX);
    }

    /** Upload jadwal bulanan (XLSX/XLS) sesuai template. */
    public function upload(Request $request)
    {
        $user = $this->authorizeSimpati();

        $request->validate([
            'grup' => 'required|in:' . implode(',', array_keys(SimpatiRoles::GRUPS)),
            'file' => 'required|file|mimes:xlsx,xls|max:5120',
        ]);

        $grup = $request->input('grup');
        $this->authorizeGrup($user, $grup);

        $sheets = Excel::toArray(null, $request->file('file'));
        $rows   = $sheets[0] ?? [];

        if (count($rows) < 2) {
            return $this->backWithError($request, 'File tidak berisi data. Gunakan template resmi dan isi minimal 1 baris jadwal.');
        }

        $headerMap = $this->mapHeader(array_shift($rows));
        if (!isset($headerMap['tanggal']) || (!isset($headerMap['nama']) && !isset($headerMap['niplama']))) {
            return $this->backWithError($request, 'Kolom wajib tidak ditemukan. Wajib ada kolom "Tanggal" serta "NIP Lama" atau "Nama".');
        }

        $imported = 0;
        $skipped  = [];
        $line     = 1;
        $overwriteSistem = filter_var($request->input('overwrite_sistem', false), FILTER_VALIDATE_BOOLEAN);

        // Jika opsi "Timpa Jadwal Sistem" dicentang, hapus dulu jadwal sistem/otomatis pada tanggal-tanggal yang ada di Excel
        if ($overwriteSistem && Schema::hasTable('jadwal_layanans')) {
            $uploadDates = [];
            $uploadMonths = [];
            foreach ($rows as $previewRow) {
                if (count(array_filter($previewRow, fn ($v) => $v !== null && $v !== '')) === 0) {
                    continue;
                }
                $dStr = $this->parseTanggal($previewRow[$headerMap['tanggal']] ?? null);
                if ($dStr !== null) {
                    $uploadDates[$dStr] = true;
                    $uploadMonths[substr($dStr, 0, 7)] = true;
                }
            }
            if (!empty($uploadDates)) {
                JadwalLayanan::where('grup', $grup)
                    ->whereIn('tanggal', array_keys($uploadDates))
                    ->whereIn('sumber', ['sistem', 'upload'])
                    ->delete();
                foreach (array_keys($uploadMonths) as $ym) {
                    [$yNum, $mNum] = array_map('intval', explode('-', $ym));
                    \Illuminate\Support\Facades\Cache::put("ppid_month_synced_v1_{$yNum}_{$mNum}", true, now()->addHours(24));
                }
            }
        }

        foreach ($rows as $row) {
            $line++;
            if (count(array_filter($row, fn ($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }

            $tanggal = $this->parseTanggal($row[$headerMap['tanggal']] ?? null);
            if ($tanggal === null) {
                $skipped[] = "Baris {$line}: format tanggal tidak valid.";
                continue;
            }

            $statusRaw = isset($headerMap['status']) ? trim((string) ($row[$headerMap['status']] ?? '')) : '';
            $status    = $this->normalizeStatus($statusRaw);
            if ($status === null) {
                $skipped[] = "Baris {$line}: status \"{$statusRaw}\" tidak dikenal.";
                continue;
            }

            $niplama = isset($headerMap['niplama']) ? trim((string) ($row[$headerMap['niplama']] ?? '')) : '';
            $nama    = isset($headerMap['nama']) ? trim((string) ($row[$headerMap['nama']] ?? '')) : '';

            $target = null;
            if ($niplama !== '') {
                $target = User::where('niplama', $niplama)->orWhere('nipbaru', $niplama)->first();
                if ($target) {
                    $nama = $target->nama_lengkap;
                }
            }

            if ($nama === '') {
                $skipped[] = "Baris {$line}: NIP tidak ditemukan dan kolom Nama kosong.";
                continue;
            }

            $model = new JadwalLayanan();
            $model->grup      = $grup;
            $model->tanggal   = $tanggal;
            $model->nama      = $nama;
            $model->status    = $status;
            $model->sumber    = 'upload';
            $model->user_id   = $target ? $target->id : null;
            $model->niplama   = $target ? $target->niplama : ($niplama !== '' ? $niplama : null);

            if (isset($headerMap['sesi']) && in_array((int) ($row[$headerMap['sesi']] ?? 0), [1, 2], true)) {
                $model->sesi = (int) $row[$headerMap['sesi']];
            }

            foreach (['jam_mulai' => 'jam_mulai', 'jam_selesai' => 'jam_selesai'] as $col => $attr) {
                if (isset($headerMap[$col])) {
                    $jam = $this->parseJam($row[$headerMap[$col]] ?? null);
                    if ($jam) {
                        $model->{$attr} = $jam;
                    }
                }
            }

            if (isset($headerMap['keterangan'])) {
                $model->keterangan = trim((string) ($row[$headerMap['keterangan']] ?? '')) ?: null;
            }

            $model->save();
            $imported++;
        }

        if ($imported === 0) {
            return $this->backWithError($request, 'Tidak ada baris yang valid untuk diimpor.' . (count($skipped) ? ' (' . count($skipped) . ' baris dilewati)' : ''));
        }

        $message = "{$imported} jadwal " . SimpatiRoles::grupLabel($grup) . ' berhasil diimpor.';
        if (count($skipped) > 0) {
            $message .= ' ' . count($skipped) . ' baris dilewati.';
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'imported' => $imported, 'skipped' => $skipped]);
        }

        return redirect()->back()->with('success', $message)->with('skipped_rows', $skipped);
    }

    /**
     * Entri jadwal satu bulan: data SIMPATI (manual/upload)
     * digabung dengan penugasan PST dari alur STARLA (baca-saja).
     */
    protected function entriesForMonth(string $grup, int $tahun, int $bulan): array
    {
        $items = [];

        $petugasMeta = [];
        if ($grup === 'pst' && Schema::hasTable('petugas_layanans')) {
            $petugasMeta = \App\PetugasLayanan::where('grup', 'pst')->get()->keyBy(function($p) {
                return $p->user_id ?: ($p->niplama ?: $p->nama);
            });
        }

        if (Schema::hasTable('jadwal_layanans')) {
            foreach (JadwalLayanan::grup($grup)->bulan($tahun, $bulan)->orderBy('tanggal')->orderBy('nama')->get() as $r) {
                $metaKey = $r->user_id ?: ($r->niplama ?: $r->nama);
                $meta = $petugasMeta[$metaKey] ?? null;
                $isFrontliner = class_exists(\App\Support\PstRotationHelper::class)
                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($r->niplama, $r->nama)
                    : ($meta ? $meta->isFrontliner() : false);
                $urutan = $isFrontliner ? 1 : ($meta ? ($meta->urutan ?? 2) : 2);

                $items[] = [
                    'row_id'         => $r->id,
                    'tanggal'        => $r->tanggal->toDateString(),
                    'nama'           => $r->nama,
                    'niplama'        => $r->niplama ?: '-',
                    'sesi'           => $r->sesi,
                    'jam'            => $this->formatJam($r->jam_mulai, $r->jam_selesai),
                    'status'         => $r->status,
                    'pengganti_nama' => $r->pengganti_nama,
                    'sumber'         => $r->sumber === 'upload' ? 'Upload' : 'Manual',
                    'is_starla'      => false,
                    'is_frontliner'  => $isFrontliner,
                    'urutan'         => $urutan,
                    'keterangan'     => $r->keterangan ?: '-',
                ];
            }
        }

        // Hanya cari dari alur STARLA lama jika jadwal_layanans belum ada datanya sama sekali
        if (empty($items) && $grup === 'pst' && Schema::hasTable('penugasans') && Schema::hasTable('tasks')) {
            $prefix = sprintf('%04d-%02d', $tahun, $bulan);

            $starlaRows = DB::table('penugasans')
                ->join('tasks', 'tasks.id', '=', 'penugasans.id_kegiatan')
                ->where('tasks.start_date', 'like', $prefix . '%')
                ->where(function ($q) {
                    $q->where('penugasans.keterangan', 'like', '%Petugas PST%')
                      ->orWhere('penugasans.keterangan', 'like', '%PST Sesi%')
                      ->orWhere('tasks.jenis_kegiatan', 'like', '%Pelayanan Statistik Terpadu%')
                      ->orWhere('tasks.jenis_kegiatan', 'like', '%PST%')
                      ->orWhere('tasks.text', 'like', '%PST%');
                })
                ->select(
                    'penugasans.id as penugasan_id', 'penugasans.niplama', 'penugasans.peserta',
                    'penugasans.status_kehadiran', 'penugasans.keterangan',
                    'tasks.start_date', 'tasks.start_jam', 'tasks.end_jam', 'tasks.tempat'
                )
                ->get();

            foreach ($starlaRows as $row) {
                $sesi = null;
                if (preg_match('/Sesi\s*(\d+)/i', $row->keterangan ?? '', $m)) {
                    $sesi = (int) $m[1];
                }

                $metaKey = $row->niplama ?: $row->peserta;
                $meta = $petugasMeta[$metaKey] ?? null;
                $isFrontliner = $meta ? $meta->isFrontliner() : (stripos($row->keterangan ?? '', 'frontliner') !== false);
                $urutan = $meta ? ($meta->urutan ?? ($isFrontliner ? 1 : 2)) : ($isFrontliner ? 1 : 2);

                $items[] = [
                    'row_id'        => $row->penugasan_id,
                    'tanggal'       => Carbon::parse($row->start_date)->toDateString(),
                    'nama'          => $row->peserta ?: ($row->niplama ?: '-'),
                    'niplama'       => $row->niplama ?: '-',
                    'sesi'          => $sesi,
                    'jam'           => $this->formatJam($row->start_jam, $row->end_jam),
                    'status'        => $row->status_kehadiran ?: 'Belum Konfirmasi',
                    'sumber'        => 'STARLA',
                    'is_starla'     => true,
                    'is_frontliner' => $isFrontliner,
                    'urutan'        => $urutan,
                    'keterangan'    => $row->tempat ?? '-',
                ];
            }
        }

        if ($grup === 'pst') {
            usort($items, function ($a, $b) {
                if ($a['tanggal'] !== $b['tanggal']) {
                    return $a['tanggal'] <=> $b['tanggal'];
                }
                if (($a['sesi'] ?? 0) !== ($b['sesi'] ?? 0)) {
                    return ($a['sesi'] ?? 0) <=> ($b['sesi'] ?? 0);
                }
                $orderA = $a['urutan'] ?? ($a['is_frontliner'] ? 1 : 2);
                $orderB = $b['urutan'] ?? ($b['is_frontliner'] ? 1 : 2);
                if ($orderA !== $orderB) {
                    return $orderA <=> $orderB;
                }
                return $a['nama'] <=> $b['nama'];
            });
        } else {
            usort($items, fn ($a, $b) => [$a['tanggal'], $a['nama']] <=> [$b['tanggal'], $b['nama']]);
        }

        return $items;
    }

    protected function mapHeader(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $i => $cell) {
            $key = strtolower(trim((string) $cell));
            $key = str_replace(['.', '/', '-', '  '], ' ', $key);
            $key = preg_replace('/\s+/', ' ', $key);

            $aliases = [
                'tanggal'     => ['tanggal', 'date'],
                'niplama'     => ['nip lama', 'niplama', 'nip', 'petugas1', 'petugas 1'],
                'nama'        => ['nama', 'nama lengkap', 'nama petugas', 'nama petugas1', 'nama petugas 1'],
                'sesi'        => ['sesi', 'session'],
                'jam_mulai'   => ['jam mulai', 'mulai', 'jam masuk'],
                'jam_selesai' => ['jam selesai', 'selesai', 'jam pulang'],
                'status'      => ['status', 'status kehadiran'],
                'keterangan'  => ['keterangan', 'catatan', 'lokasi'],
            ];

            foreach ($aliases as $canonical => $list) {
                if (in_array($key, $list, true)) {
                    $map[$canonical] = $i;
                    break;
                }
            }
        }

        return $map;
    }

    protected function parseTanggal($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd M Y', 'd F Y'] as $format) {
            try {
                return Carbon::createFromFormat($format, trim((string) $value))->format('Y-m-d');
            } catch (\Throwable $e) {
                continue;
            }
        }

        try {
            return Carbon::parse(trim((string) $value))->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function parseJam($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i:s');
        }

        if (preg_match('/^(\d{1,2}):(\d{2})/', trim((string) $value), $m)) {
            return sprintf('%02d:%s:00', (int) $m[1], $m[2]);
        }

        if (is_numeric($value)) {
            $fraction = (float) $value;
            $seconds  = (int) round($fraction * 86400);

            return sprintf('%02d:%02d:00', intdiv($seconds, 3600) % 24, intdiv($seconds % 3600, 60));
        }

        return null;
    }

    protected function normalizeStatus(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return 'Terjadwal';
        }

        foreach (self::STATUSES as $status) {
            if (strcasecmp($raw, $status) === 0) {
                return $status;
            }
        }

        return null;
    }

    public function generateOtomatis(Request $request)
    {
        $user = $this->authorizeSimpati();

        $grup = $request->input('grup', 'pst');
        $this->authorizeGrup($user, $grup);

        $bulanInput = $request->input('bulan', now()->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulanInput)) {
            $bulanInput = now()->format('Y-m');
        }
        [$tahun, $bulan] = array_map('intval', explode('-', $bulanInput));

        // Khusus Satpam: 3 petugas per sesi bergiliran (Shift 1: 08:00-20:00, Shift 2: 20:00-08:00) setiap hari (termasuk akhir pekan)
        if ($grup === 'satpam') {
            $targetMonth = Carbon::create($tahun, $bulan, 1);
            $createdTotal = 0;
            for ($day = 1; $day <= $targetMonth->daysInMonth; $day++) {
                $dStr = Carbon::create($tahun, $bulan, $day)->toDateString();
                $createdTotal += \App\Support\PstRotationHelper::syncSatpamDate($dStr, true);
            }
            return $this->backWithSuccess(
                $request,
                "Berhasil generate jadwal Satpam bulan {$targetMonth->locale('id')->translatedFormat('F Y')} ({$createdTotal} penugasan, 3 petugas per shift bergiliran, pergantian hari pukul 08:00 WITA)."
            );
        }

        $rawPetugas = \App\PetugasLayanan::grup($grup)->aktif()->get();
        if ($rawPetugas->isEmpty()) {
            return $this->backWithError($request, 'Tidak ada petugas aktif pada grup ' . SimpatiRoles::grupLabel($grup) . '. Tambahkan petugas terlebih dahulu.');
        }

        // Daftar Pengecualian Resmi PST (Exclusion List)
        // 1. Pak Budi, 2. Pak Ardin Jani, 3. Pak Fatur, 4. Bu Ningsih, 5. Khaidir
        $excludedKeywords = ['budi', 'ardin jani', 'ardin', 'fatur', 'fatchur', 'ningsih', 'khaidir'];

        $petugas = $rawPetugas->reject(function ($p) use ($grup, $excludedKeywords) {
            if ($grup !== 'pst') {
                return false;
            }
            $namaLower = strtolower(trim($p->nama ?? ''));
            foreach ($excludedKeywords as $kw) {
                if (str_contains($namaLower, $kw)) {
                    return true;
                }
            }
            return false;
        })->values();

        if ($petugas->isEmpty()) {
            return $this->backWithError($request, 'Semua petugas masuk daftar pengecualian atau tidak ada petugas aktif yang tersedia.');
        }

        // Prioritas Anggota Bagian IPDS sebagai urutan pertama
        $ipdsNips = [];
        if (Schema::hasTable('groups')) {
            $ipdsNips = DB::table('groups')
                ->where('grup', 'LIKE', '%IPDS%')
                ->orWhere('grup', 'LIKE', '%Integrasi Pengolahan%')
                ->pluck('niplama')
                ->filter()
                ->toArray();
        }

        // Hitung beban penugasan historis setiap petugas (Weighted Fair Rotation)
        $historicalCounts = JadwalLayanan::where('grup', $grup)
            ->where(function($q) use ($tahun) {
                $q->whereYear('tanggal', $tahun)
                  ->orWhereNull('tanggal');
            })
            ->select('nama', DB::raw('count(*) as total'))
            ->groupBy('nama')
            ->pluck('total', 'nama')
            ->all();

        // Tandai properti IPDS dan bobot penugasan pada koleksi petugas
        $petugasPool = $petugas->map(function ($p) use ($ipdsNips, $historicalCounts) {
            $isIpds = (!empty($p->niplama) && in_array($p->niplama, $ipdsNips, true))
                || str_contains(strtolower($p->jabatan ?? ''), 'ipds')
                || str_contains(strtolower($p->catatan ?? ''), 'ipds');
            
            $assignedCount = $historicalCounts[$p->nama] ?? 0;

            return (object) [
                'model'          => $p,
                'id'             => $p->id,
                'user_id'        => $p->user_id,
                'niplama'        => $p->niplama,
                'nama'           => $p->nama,
                'is_ipds'        => $isIpds,
                'assigned_count' => $assignedCount,
            ];
        });

        $targetMonth  = Carbon::create($tahun, $bulan, 1);
        $totalCreated = 0;
        $daysInMonth  = $targetMonth->daysInMonth;

        $holidays = Schema::hasTable('holidays')
            ? DB::table('holidays')->whereYear('holiday_date', $tahun)->whereMonth('holiday_date', $bulan)->pluck('holiday_date')->all()
            : [];

        // Counter dinamis selama iterasi generate agar pembagian jadwal berimbang merata
        $dynamicCounts = [];
        foreach ($petugasPool as $p) {
            $dynamicCounts[$p->nama] = $p->assigned_count;
        }

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $currentDate = Carbon::create($tahun, $bulan, $day);
            $dateStr     = $currentDate->toDateString();

            // Lewati akhir pekan (Sabtu & Minggu)
            if ($currentDate->isWeekend()) {
                continue;
            }

            // Lewati hari libur nasional
            if (in_array($dateStr, $holidays, true)) {
                continue;
            }

            $officersPerSession = ($grup === 'pst') ? 4 : 1;
            $dailyAssignedNames = [];

            // Helper untuk memilih petugas: Prioritaskan IPDS, kemudian yang penugasannya paling sedikit
            $pickCandidate = function() use (&$petugasPool, &$dynamicCounts, &$dailyAssignedNames) {
                // Filter kandidat yang belum bertugas di hari yang sama
                $available = $petugasPool->reject(function ($p) use ($dailyAssignedNames) {
                    return in_array($p->nama, $dailyAssignedNames, true);
                });

                if ($available->isEmpty()) {
                    $available = $petugasPool;
                }

                // Urutkan: IPDS terlebih dahulu (is_ipds DESC), lalu beban tugas terendah (assigned_count ASC), lalu nama
                $sorted = $available->sort(function ($a, $b) use ($dynamicCounts) {
                    // IPDS prioritas utama jika bobot penugasan belum jauh melampaui
                    if ($a->is_ipds !== $b->is_ipds) {
                        return $a->is_ipds ? -1 : 1;
                    }
                    $countA = $dynamicCounts[$a->nama] ?? 0;
                    $countB = $dynamicCounts[$b->nama] ?? 0;
                    if ($countA !== $countB) {
                        return $countA <=> $countB;
                    }
                    return strcasecmp($a->nama, $b->nama);
                })->values();

                $chosen = $sorted->first();
                if ($chosen) {
                    $dailyAssignedNames[] = $chosen->nama;
                    $dynamicCounts[$chosen->nama] = ($dynamicCounts[$chosen->nama] ?? 0) + 1;
                }
                return $chosen;
            };

            // Sesi 1: Pagi (08:00 - 11:30 WITA)
            for ($s = 1; $s <= $officersPerSession; $s++) {
                $cand = $pickCandidate();
                if (!$cand) break;

                JadwalLayanan::updateOrCreate(
                    [
                        'grup'    => $grup,
                        'tanggal' => $dateStr,
                        'sesi'    => 1,
                        'user_id' => $cand->user_id,
                    ],
                    [
                        'jam_mulai'   => '08:00:00',
                        'jam_selesai' => '11:30:00',
                        'niplama'     => $cand->niplama,
                        'nama'        => $cand->nama,
                        'status'      => 'Terjadwal',
                        'sumber'      => 'auto',
                        'keterangan'  => 'Sesi 1 (Pagi 08:00 - 11:30 WITA)' . ($cand->is_ipds ? ' [IPDS]' : ''),
                    ]
                );
                $totalCreated++;
            }

            // Sesi 2: Siang (13:00 - 15:30 WITA)
            for ($s = 1; $s <= $officersPerSession; $s++) {
                $cand = $pickCandidate();
                if (!$cand) break;

                JadwalLayanan::updateOrCreate(
                    [
                        'grup'    => $grup,
                        'tanggal' => $dateStr,
                        'sesi'    => 2,
                        'user_id' => $cand->user_id,
                    ],
                    [
                        'jam_mulai'   => '13:00:00',
                        'jam_selesai' => '15:30:00',
                        'niplama'     => $cand->niplama,
                        'nama'        => $cand->nama,
                        'status'      => 'Terjadwal',
                        'sumber'      => 'auto',
                        'keterangan'  => 'Sesi 2 (Siang 13:00 - 15:30 WITA)' . ($cand->is_ipds ? ' [IPDS]' : ''),
                    ]
                );
                $totalCreated++;
            }
        }

        return $this->backWithSuccess($request, "Berhasil membuat {$totalCreated} jadwal penugasan " . SimpatiRoles::grupLabel($grup) . " untuk bulan " . $targetMonth->translatedFormat('F Y') . " dengan memprioritaskan IPDS, mempertimbangkan beban tugas adil merata, serta mengecualikan nama yang dibebastugaskan.");
    }

    /**
     * Endpoint API Filter Petugas Pengganti yang Memungkinkan
     * Mengecualikan petugas yang sudah memiliki jadwal pada hari/sesi yang sama.
     * Sesuai aturan BPS:
     * - Jika Frontliner terkendala -> Pengganti WAJIB sesama Frontliner
     * - Jika Petugas Layanan Biasa terkendala -> Pengganti WAJIB sesama Petugas Layanan Biasa
     */
    public function getEligiblePengganti(Request $request)
    {
        $user = $this->authorizeSimpati();

        $tanggal     = $request->input('tanggal', now()->toDateString());
        $sesi        = $request->input('sesi');
        $grup        = $request->input('grup', 'pst');
        $excludeNama = $request->input('exclude_nama');
        $excludeNip  = $request->input('exclude_nip');
        $rowId       = $request->input('row_id');

        $targetJadwal = null;
        if ($rowId) {
            $targetJadwal = JadwalLayanan::find($rowId);
            if ($targetJadwal) {
                $tanggal     = $targetJadwal->tanggal;
                $sesi        = $targetJadwal->sesi;
                $grup        = $targetJadwal->grup;
                $excludeNama = $excludeNama ?: $targetJadwal->nama;
                $excludeNip  = $excludeNip ?: $targetJadwal->niplama;
            }
        }

        // Deteksi apakah yang digantikan adalah Frontliner resmi
        $isFrontliner = false;
        if ($grup === 'pst') {
            $isFrontliner = \App\Support\PstRotationHelper::isOfficialFrontliner($excludeNip, $excludeNama);
            if (!$isFrontliner && $targetJadwal) {
                $isFrontliner = \App\Support\PstRotationHelper::isOfficialFrontliner($targetJadwal->niplama, $targetJadwal->nama);
            }
        }

        // Petugas yang sudah terjadwal pada hari dan sesi yang sama
        $busyQuery = JadwalLayanan::where('tanggal', $tanggal)->where('grup', $grup);
        if ($sesi) {
            $busyQuery->where('sesi', $sesi);
        }
        $busyNames = $busyQuery->pluck('nama')->toArray();
        $busyNips  = $busyQuery->whereNotNull('niplama')->pluck('niplama')->toArray();
        $busyUserIds = $busyQuery->whereNotNull('user_id')->pluck('user_id')->toArray();

        // Pastikan seluruh 10 Frontliner & 53 Petugas PST / 6 CS / 7 Satpam tersinkronisasi
        if (class_exists(\App\Support\PstRotationHelper::class)) {
            \App\Support\PstRotationHelper::ensureDatabaseSeeded();
        }

        // Ambil seluruh petugas aktif pada grup
        $allPetugas = \App\PetugasLayanan::grup($grup)->aktif()->get();

        // Pastikan seluruh 10 Frontliner resmi (termasuk Rian) selalu tersedia saat memilih pengganti Frontliner
        if ($grup === 'pst' && $isFrontliner && class_exists(\App\Support\PstRotationHelper::class)) {
            $existingNips = $allPetugas->pluck('niplama')->filter()->map(fn($n) => trim((string)$n))->all();
            $existingNames = $allPetugas->pluck('nama')->filter()->map(fn($n) => strtolower(trim((string)$n)))->all();
            $allUsers = User::all();
            foreach (\App\Support\PstRotationHelper::PST_MASTER as $m) {
                if (($m['role'] ?? '') !== 'frontliner') {
                    continue;
                }
                $mNip = trim((string)$m['niplama']);
                $mNameLower = strtolower(trim($m['nama']));
                $alreadyIn = in_array($mNip, $existingNips, true) || in_array($mNameLower, $existingNames, true);
                if (!$alreadyIn) {
                    $firstTwo = implode(' ', array_slice(explode(' ', trim(explode(',', $m['nama'])[0])), 0, 2));
                    $alreadyIn = $allPetugas->contains(fn($p) => stripos($p->nama ?? '', $firstTwo) !== false);
                }
                if (!$alreadyIn) {
                    $uMatch = $allUsers->first(fn($u) => trim((string)$u->niplama) === $mNip || stripos($u->nama_lengkap ?? '', explode(' ', $m['nama'])[0]) !== false);
                    $allPetugas->push((object)[
                        'id'       => null,
                        'user_id'  => $uMatch ? $uMatch->id : null,
                        'nama'     => $m['nama'],
                        'niplama'  => $uMatch && !empty($uMatch->niplama) ? $uMatch->niplama : $mNip,
                        'jabatan'  => 'Frontliner PST',
                    ]);
                }
            }
        }

        $allUsersForMap = Schema::hasTable('users') ? User::all() : collect();
        $eligible = $allPetugas->reject(function ($p) use ($busyNames, $busyNips, $busyUserIds, $excludeNama, $excludeNip, $grup, $isFrontliner) {
            // Tolak petugas yang sama
            if ($excludeNama && strcasecmp(trim($p->nama), trim($excludeNama)) === 0) {
                return true;
            }
            if ($excludeNip && $p->niplama && trim($p->niplama) === trim($excludeNip)) {
                return true;
            }

            // Tolak petugas yang sedang bertugas di hari & sesi yang sama
            if (in_array($p->nama, $busyNames, true)) {
                return true;
            }
            if ($p->niplama && in_array($p->niplama, $busyNips, true)) {
                return true;
            }
            if ($p->user_id && in_array($p->user_id, $busyUserIds, true)) {
                return true;
            }

            // Aturan Frontliner vs Non-Frontliner untuk PST:
            if ($grup === 'pst') {
                $pIsFrontliner = \App\Support\PstRotationHelper::isOfficialFrontliner($p->niplama, $p->nama);
                if ($isFrontliner && !$pIsFrontliner) {
                    return true; // Jika yang diganti Frontliner, tolak yang bukan frontliner
                }
                if (!$isFrontliner && $pIsFrontliner) {
                    return true; // Jika yang diganti Petugas Biasa, tolak frontliner
                }
            }

            return false;
        })->map(function ($p) use ($allUsersForMap, $grup) {
            $fl = ($grup === 'pst') && \App\Support\PstRotationHelper::isOfficialFrontliner($p->niplama, $p->nama);
            $resolvedU = class_exists(\App\Support\PstRotationHelper::class)
                ? \App\Support\PstRotationHelper::resolveUserByOfficer($p->user_id, $p->niplama, $p->nama, $allUsersForMap)
                : null;
            $roleLbl = $grup === 'ppid'
                ? 'Petugas PPID'
                : ($grup === 'satpam' ? 'Satpam' : ($grup === 'cs' ? 'Cleaning Service' : ($fl ? 'Frontliner' : 'Petugas Layanan')));
            $rawWa = trim((string)($p->no_wa ?? ''));
            return [
                'id'            => $p->id,
                'user_id'       => $resolvedU ? $resolvedU->id : $p->user_id,
                'nama'          => $p->nama,
                'nama_lengkap'  => $p->nama,
                'niplama'       => $p->niplama,
                'jabatan'       => $p->jabatan,
                'no_wa'         => $rawWa,
                'is_frontliner' => $fl,
                'role_label'    => $roleLbl,
            ];
        })->values();

        $categoryLabel = $grup === 'ppid'
            ? 'Petugas PPID'
            : ($grup === 'satpam'
                ? 'Petugas Satpam'
                : ($grup === 'cs'
                    ? 'Cleaning Service (CS)'
                    : ($isFrontliner ? 'Frontliner PST' : 'Petugas Layanan Biasa')));

        return response()->json([
            'success'        => true,
            'is_frontliner'  => $isFrontliner,
            'category'       => $categoryLabel,
            'data'           => $eligible,
            'eligible'       => $eligible,
            'count'          => $eligible->count(),
        ]);
    }

    public function rekap(Request $request)
    {
        $user = $this->authorizeSimpati();
        $isSuper = SimpatiRoles::isSuperAdmin($user);
        $manageable = SimpatiRoles::manageableGrups($user);

        if (!$isSuper && empty($manageable)) {
            return redirect(SimpatiRoles::homeUrlForAdmin($user))
                ->with('error', 'Halaman Rekap Kehadiran Layanan bukan bagian dari role admin Anda.');
        }

        $periode = $request->query('periode', 'bulanan');
        if (!in_array($periode, ['bulanan', 'tahunan'], true)) {
            $periode = 'bulanan';
        }

        $bulanInput = $request->query('bulan', now('Asia/Makassar')->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulanInput)) {
            $bulanInput = now('Asia/Makassar')->format('Y-m');
        }
        [$tahunBulan, $bulan] = array_map('intval', explode('-', $bulanInput));

        $tahunInput = (int) $request->query('tahun', $tahunBulan);
        if ($tahunInput < 2020 || $tahunInput > 2035) {
            $tahunInput = (int) now('Asia/Makassar')->format('Y');
        }
        $tahun = ($periode === 'tahunan') ? $tahunInput : $tahunBulan;

        $firstDay = Carbon::create($tahun, $bulan, 1);
        $allowedGrupsMap = $isSuper
            ? SimpatiRoles::GRUPS
            : array_intersect_key(SimpatiRoles::GRUPS, array_flip($manageable));

        $defaultGrupFilter = $isSuper ? 'semua' : $manageable[0];
        $grupFilter = $request->query('grup', $defaultGrupFilter);
        if (!$isSuper && !in_array($grupFilter, $manageable, true)) {
            $grupFilter = $manageable[0];
        }

        $built = $this->buildRekapData($periode, $tahun, $bulan, $grupFilter);

        return view('admin.simpati.rekap', [
            'rekap'            => $built['rekap'],
            'rekapBulananGrid' => $built['rekapBulananGrid'],
            'kegiatanRekap'    => $built['kegiatanRekap'],
            'kpi'              => $built['kpi'],
            'periode'          => $periode,
            'bulanInput'       => $bulanInput,
            'tahunInput'       => $tahun,
            'periodeLabel'     => $built['periodeLabel'],
            'bulanLabel'       => $built['periodeLabel'],
            'grupFilter'       => $grupFilter,
            'grups'            => $allowedGrupsMap,
            'isSuperAdmin'     => $isSuper,
            'prevBulan'        => $firstDay->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextBulan'        => $firstDay->copy()->addMonthNoOverflow()->format('Y-m'),
            'availableYears'   => range((int) date('Y') - 2, (int) date('Y') + 2),
        ]);
    }

    /**
     * Kumpulkan data rekapitulasi terstandar untuk periode Bulanan atau Tahunan
     * (dipakai oleh tampilan web & Generate/Download Excel untuk Aplikasi Pusat).
     */
    protected function buildRekapData(string $periode, int $tahun, int $bulan, string $grupFilter = 'semua'): array
    {
        $firstDay = Carbon::create($tahun, $bulan, 1)->locale('id');
        $periodeLabel = ($periode === 'tahunan')
            ? "Tahun {$tahun} (Januari – Desember {$tahun})"
            : $firstDay->translatedFormat('F Y');

        $query = JadwalLayanan::whereYear('tanggal', $tahun);
        if ($periode === 'bulanan') {
            $query->whereMonth('tanggal', $bulan);
        }
        if ($grupFilter !== 'semua' && in_array($grupFilter, array_keys(SimpatiRoles::GRUPS), true)) {
            $query->where('grup', $grupFilter);
        }

        $records = $query->orderBy('tanggal', 'asc')->orderBy('sesi', 'asc')->get();
        $usersById = User::select('id', 'niplama', 'nipbaru', 'nama_lengkap')->get()->keyBy('id');
        $usersByNip = $usersById->filter(fn($u) => !empty($u->niplama))->keyBy('niplama');

        // Rekap per petugas + rincian per bulan (1..12) untuk mode tahunan
        $rekapMap = [];
        $monthlySummary = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlySummary[$m] = [
                'bulan_num'  => $m,
                'bulan_nama' => Carbon::create($tahun, $m, 1)->locale('id')->translatedFormat('F'),
                'total'      => 0,
                'hadir'      => 0,
                'izin'       => 0,
                'diganti'    => 0,
                'kegiatan'   => 0,
                'rapat'      => 0,
            ];
        }

        foreach ($records as $item) {
            $mIdx = $item->tanggal ? (int) Carbon::parse($item->tanggal)->format('n') : $bulan;
            $key = ($item->user_id ? ('uid_' . $item->user_id) : ('nama_' . $item->nama)) . '___' . $item->grup;
            $uObj = ($item->user_id && $usersById->has($item->user_id))
                ? $usersById->get($item->user_id)
                : ($item->niplama && $usersByNip->has($item->niplama) ? $usersByNip->get($item->niplama) : null);

            if (!isset($rekapMap[$key])) {
                $rekapMap[$key] = [
                    'nama'         => $item->nama,
                    'niplama'      => $item->niplama ?: ($uObj->niplama ?? null),
                    'nipbaru'      => $uObj->nipbaru ?? '-',
                    'user_id'      => $item->user_id,
                    'grup'         => $item->grup,
                    'grup_label'   => SimpatiRoles::grupLabel($item->grup),
                    'total'        => 0,
                    'hadir'        => 0,
                    'izin'         => 0,
                    'diganti'      => 0,
                    'menggantikan' => 0,
                    'terjadwal'    => 0,
                ];
            }

            $rekapMap[$key]['total']++;
            $monthlySummary[$mIdx]['total']++;

            if (in_array($item->status, ['Hadir', 'Selesai'], true) || !empty($item->absen_masuk_at)) {
                $rekapMap[$key]['hadir']++;
                $monthlySummary[$mIdx]['hadir']++;
            } elseif ($item->status === 'Diganti') {
                $rekapMap[$key]['diganti']++;
                $rekapMap[$key]['izin']++;
                $monthlySummary[$mIdx]['diganti']++;
                $monthlySummary[$mIdx]['izin']++;

                if (!empty($item->pengganti_nama)) {
                    $pKey = ($item->pengganti_user_id ? ('uid_' . $item->pengganti_user_id) : ('nama_' . $item->pengganti_nama)) . '___' . $item->grup;
                    if (!isset($rekapMap[$pKey])) {
                        $petugasModel = \App\PetugasLayanan::where('nama', $item->pengganti_nama)->first();
                        $pUser = ($item->pengganti_user_id && $usersById->has($item->pengganti_user_id)) ? $usersById->get($item->pengganti_user_id) : null;
                        $rekapMap[$pKey] = [
                            'nama'         => $item->pengganti_nama,
                            'niplama'      => $petugasModel ? $petugasModel->niplama : ($pUser->niplama ?? null),
                            'nipbaru'      => $pUser->nipbaru ?? '-',
                            'user_id'      => $item->pengganti_user_id ?: ($petugasModel ? $petugasModel->user_id : null),
                            'grup'         => $item->grup,
                            'grup_label'   => SimpatiRoles::grupLabel($item->grup),
                            'total'        => 0,
                            'hadir'        => 0,
                            'izin'         => 0,
                            'diganti'      => 0,
                            'menggantikan' => 0,
                            'terjadwal'    => 0,
                        ];
                    }
                    $rekapMap[$pKey]['total']++;
                    $rekapMap[$pKey]['hadir']++;
                    $rekapMap[$pKey]['menggantikan']++;
                }
            } elseif (in_array($item->status, ['Izin', 'Cuti', 'Sakit', 'Tugas Luar', 'Berhalangan'], true)) {
                $rekapMap[$key]['izin']++;
                $monthlySummary[$mIdx]['izin']++;
            } elseif (in_array($item->status, ['Terjadwal', 'Bertugas'], true)) {
                $rekapMap[$key]['terjadwal']++;
            }
        }

        $rekapPerPetugas = collect($rekapMap)->map(function ($row) {
            $total = $row['total'];
            $hadir = $row['hadir'];
            $row['persentase'] = $total > 0 ? round(($hadir / $total) * 100, 1) : 0;
            return $row;
        })->sortBy('nama')->values();

        // Data Kegiatan & Rapat pada periode Bulanan / Tahunan
        $taskQuery = \App\Task::with('penugasans')->whereYear('start_date', $tahun);
        if ($periode === 'bulanan') {
            $taskQuery->whereMonth('start_date', $bulan);
        }
        $kegiatanRekap = $taskQuery->orderBy('start_date', 'desc')->get()->map(function ($t) use (&$monthlySummary) {
            $mIdx = $t->start_date ? (int) Carbon::parse($t->start_date)->format('n') : 1;
            $isRapat = strtolower((string) ($t->jenis ?? '')) === 'rapat';
            if (isset($monthlySummary[$mIdx])) {
                if ($isRapat) {
                    $monthlySummary[$mIdx]['rapat']++;
                } else {
                    $monthlySummary[$mIdx]['kegiatan']++;
                }
            }
            $totalPeserta = $t->penugasans ? $t->penugasans->count() : 0;
            $pesertaHadir = $t->penugasans
                ? $t->penugasans->filter(fn($p) => \App\Http\Controllers\LihatKegiatanController::normalizeAttendanceStatus($p->status_kehadiran ?? null) === 'Hadir')->count()
                : 0;
            $t->rekap_total_peserta = $totalPeserta;
            $t->rekap_hadir = $pesertaHadir;
            return $t;
        });

        $totalJadwal = $rekapPerPetugas->sum('total');
        $totalHadir  = $rekapPerPetugas->sum('hadir');
        $kpi = [
            'total_petugas'   => $rekapPerPetugas->count(),
            'total_jadwal'    => $totalJadwal,
            'total_hadir'     => $totalHadir,
            'total_izin'      => $rekapPerPetugas->sum('izin'),
            'persentase'      => $totalJadwal > 0 ? round(($totalHadir / $totalJadwal) * 100, 1) : 0,
            'total_kegiatan'  => $kegiatanRekap->filter(fn($t) => strtolower((string)($t->jenis ?? '')) !== 'rapat')->count(),
            'total_rapat'     => $kegiatanRekap->filter(fn($t) => strtolower((string)($t->jenis ?? '')) === 'rapat')->count(),
        ];

        return [
            'rekap'            => $rekapPerPetugas,
            'records'          => $records,
            'rekapBulananGrid' => array_values($monthlySummary),
            'kegiatanRekap'    => $kegiatanRekap,
            'kpi'              => $kpi,
            'periodeLabel'     => $periodeLabel,
        ];
    }

    /**
     * Generate & Unduh Data Excel Multi-Sheet Terstandar untuk Kebutuhan Aplikasi Pusat BPS
     * (mendukung periode Bulanan dan Tahunan).
     */
    public function exportPusatExcel(Request $request)
    {
        $user = $this->authorizeSimpati();
        $isSuper = SimpatiRoles::isSuperAdmin($user);
        $manageable = SimpatiRoles::manageableGrups($user);

        if (!$isSuper && empty($manageable)) {
            abort(403, 'Akses ditolak: Ekspor rekap layanan hanya untuk Super Admin atau Admin layanan terkait.');
        }

        $periode = $request->query('periode', 'bulanan');
        if (!in_array($periode, ['bulanan', 'tahunan'], true)) {
            $periode = 'bulanan';
        }
        $bulanInput = $request->query('bulan', now('Asia/Makassar')->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $bulanInput)) {
            $bulanInput = now('Asia/Makassar')->format('Y-m');
        }
        [$tahunBulan, $bulan] = array_map('intval', explode('-', $bulanInput));
        $tahunInput = (int) $request->query('tahun', $tahunBulan);
        $tahun = ($periode === 'tahunan') ? $tahunInput : $tahunBulan;
        $grupFilter = $request->query('grup', $isSuper ? 'semua' : $manageable[0]);
        if (!$isSuper && !in_array($grupFilter, $manageable, true)) {
            $grupFilter = $manageable[0];
        }

        $built = $this->buildRekapData($periode, $tahun, $bulan, $grupFilter);
        $kodeSatker = '7400';
        $namaSatker = 'BPS Provinsi Sulawesi Tenggara';
        $periodeTag = $periode === 'tahunan' ? (string) $tahun : $bulanInput;

        $sheet1Rows = [];
        foreach ($built['rekap'] as $idx => $r) {
            $sheet1Rows[] = [
                $idx + 1,
                $kodeSatker,
                $namaSatker,
                $built['periodeLabel'],
                $r['niplama'] ?: '-',
                $r['nipbaru'] ?: '-',
                $r['nama'],
                $r['grup_label'],
                (int) $r['total'],
                (int) $r['hadir'],
                (int) $r['menggantikan'],
                (int) $r['izin'],
                (int) $r['diganti'],
                (int) $r['terjadwal'],
                $r['persentase'] . '%',
            ];
        }
        $sheet1Headings = [
            'No', 'Kode Satker', 'Nama Satker', 'Periode', 'NIP Lama', 'NIP Baru (18 Digit)',
            'Nama Pegawai / Petugas', 'Layanan / Peran', 'Total Jadwal', 'Hadir',
            'Menggantikan', 'Izin / Cuti / Sakit', 'Diganti', 'Terjadwal', 'Persentase Hadir'
        ];

        $sheet2Rows = [];
        foreach ($built['records'] as $idx => $rec) {
            $sheet2Rows[] = [
                $idx + 1,
                $kodeSatker,
                $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m-d') : '-',
                SimpatiRoles::grupLabel($rec->grup),
                $rec->sesi ? ('Sesi ' . $rec->sesi) : 'Harian',
                $this->formatJam($rec->jam_mulai, $rec->jam_selesai),
                $rec->niplama ?: '-',
                $rec->nama,
                $rec->status ?: '-',
                $rec->pengganti_nama ?: '-',
                $rec->keterangan ?: '-',
            ];
        }
        $sheet2Headings = [
            'No', 'Kode Satker', 'Tanggal', 'Layanan', 'Sesi / Shift', 'Jam Tugas',
            'NIP Lama', 'Nama Petugas', 'Status', 'Pengganti', 'Keterangan'
        ];

        $sheet3Rows = [];
        foreach ($built['kegiatanRekap'] as $idx => $t) {
            $sheet3Rows[] = [
                $idx + 1,
                $kodeSatker,
                $namaSatker,
                $t->start_date ? Carbon::parse($t->start_date)->format('Y-m-d') : '-',
                $t->date_akhir ? Carbon::parse($t->date_akhir)->format('Y-m-d') : ($t->start_date ?: '-'),
                $t->jenis ?: 'Kegiatan',
                $t->text ?: '-',
                $t->tim ?: '-',
                $t->penanggung_jawab ?: ($t->pemimpin ?: '-'),
                $t->pemimpin ?: '-',
                $t->tempat ?: '-',
                (int) ($t->rekap_total_peserta ?? 0),
                (int) ($t->rekap_hadir ?? 0),
                $t->status ?: 'Terjadwal',
                $t->foto_link ?: ($t->materi_link ?: '-'),
            ];
        }
        $sheet3Headings = [
            'No', 'Kode Satker', 'Nama Satker', 'Tanggal Mulai', 'Tanggal Selesai',
            'Jenis', 'Judul Kegiatan / Rapat', 'Tim Kerja', 'Ketua Tim / PJ',
            'Pemimpin Rapat', 'Lokasi / Ruangan', 'Total Peserta', 'Peserta Hadir',
            'Status', 'Tautan Dokumentasi'
        ];

        $makeSheet = function (string $title, array $headings, array $rows) {
            return new class($title, $headings, $rows) implements FromArray, WithHeadings, \Maatwebsite\Excel\Concerns\WithTitle, \Maatwebsite\Excel\Concerns\ShouldAutoSize {
                public function __construct(private string $title, private array $headings, private array $rows) {}
                public function title(): string { return $this->title; }
                public function headings(): array { return $this->headings; }
                public function array(): array { return $this->rows; }
            };
        };

        $sheets = [
            $makeSheet('Rekap_Layanan', $sheet1Headings, $sheet1Rows),
            $makeSheet('Detail_Jadwal_Layanan', $sheet2Headings, $sheet2Rows),
            $makeSheet('Rekap_Kegiatan_Rapat', $sheet3Headings, $sheet3Rows),
        ];

        if ($periode === 'tahunan') {
            $sheet4Rows = [];
            foreach ($built['rekapBulananGrid'] as $mRow) {
                $pct = $mRow['total'] > 0 ? round(($mRow['hadir'] / $mRow['total']) * 100, 1) . '%' : '0%';
                $sheet4Rows[] = [
                    $mRow['bulan_num'],
                    $kodeSatker,
                    $mRow['bulan_nama'] . ' ' . $tahun,
                    $mRow['total'],
                    $mRow['hadir'],
                    $mRow['izin'],
                    $mRow['diganti'],
                    $pct,
                    $mRow['kegiatan'],
                    $mRow['rapat'],
                ];
            }
            $sheets[] = $makeSheet('Ringkasan_Per_Bulan', [
                'Bulan Ke', 'Kode Satker', 'Bulan', 'Total Jadwal Layanan', 'Hadir',
                'Izin / Cuti', 'Diganti', 'Persentase Hadir', 'Jumlah Kegiatan', 'Jumlah Rapat'
            ], $sheet4Rows);
        }

        $multiExport = new class($sheets) implements \Maatwebsite\Excel\Concerns\WithMultipleSheets {
            public function __construct(private array $sheets) {}
            public function sheets(): array { return $this->sheets; }
        };

        $filename = "sikeren-data-pusat-{$kodeSatker}-{$periode}-{$periodeTag}.xlsx";
        return Excel::download($multiExport, $filename, \Maatwebsite\Excel\Excel::XLSX);
    }

    /**
     * Halaman QR Code Kehadiran PST (standalone di luar menu Admin/SIMPATI).
     * HANYA dapat diakses oleh petugas PST yang sedang bertugas hari ini.
     */
    public function pstQr(Request $request)
    {
        $currentUser = \App\Support\SsoAuth::user();
        if (!$currentUser) {
            return redirect()->route('login');
        }

        $today = Carbon::today('Asia/Makassar')->toDateString();
        $todayLabel = Carbon::today('Asia/Makassar')->locale('id')->translatedFormat('l, d F Y');

        if (class_exists(\App\Support\PstRotationHelper::class)) {
            \App\Support\PstRotationHelper::syncDate($today);
        }

        $myDuty = class_exists(\App\Support\PstRotationHelper::class)
            ? \App\Support\PstRotationHelper::findUserPstDutyToday($currentUser, $today)
            : null;
        $canViewPstQr = class_exists(\App\Support\PstRotationHelper::class)
            ? \App\Support\PstRotationHelper::canViewPstQrPage($currentUser, $today)
            : ($myDuty !== null);

        if (!$canViewPstQr) {
            return redirect()->route('dashboard')
                ->with('error', 'Akses ditolak: Halaman QR Code Kehadiran PST hanya tersedia bagi petugas PST yang bertugas hari ini, Kepala BPS, Pegawai Madya, dan Super Admin.');
        }

        $qrRow = null;
        if (Schema::hasTable('kode_qrs') || Schema::hasTable('kode_qr')) {
            $qrRow = \App\kode_qr::whereIn('kode_satker', ['74000', '7400', '92600', '92100'])
                ->latest('id')
                ->first() ?: \App\kode_qr::latest('id')->first();
        }

        if (!$qrRow) {
            $kodeQrText = 'SIKERENPST' . Carbon::today('Asia/Makassar')->format('Ymd') . '74000';
            $kodeSatker = '74000';
            $kodeQrId = null;
            $qrUpdatedAt = null;
        } else {
            $kodeQrText = (string) $qrRow->kode_qr;
            $kodeSatker = (string) ($qrRow->kode_satker ?: '74000');
            $kodeQrId = $qrRow->id;
            $qrUpdatedAt = $qrRow->created_at ? Carbon::parse($qrRow->created_at)->setTimezone('Asia/Makassar')->translatedFormat('d M Y H:i') : null;
        }

        // PENTING: Encode sebagai URL HTTPS resmi agar saat discan kamera HP bawaan (iPhone/Android)
        // langsung membuka halaman SIKEREN — bukan mencari teks mentah di Google Search!
        $qrQuery = 'pst-scan?qr=' . urlencode($kodeQrText) . ($kodeQrId ? ('&pst_id=' . $kodeQrId) : '');
        $qrScanUrl = \App\Http\Controllers\KegiatanController::getQrUrl($qrQuery);
        $qrcodeSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(260)
            ->margin(2)
            ->errorCorrection('M')
            ->generate($qrScanUrl);

        $pstToday = Schema::hasTable('jadwal_layanans')
            ? JadwalLayanan::where('grup', 'pst')
                ->where('tanggal', $today)
                ->orderBy('sesi', 'asc')
                ->orderBy('nama', 'asc')
                ->get()
            : collect();

        return view('pst.qr_kehadiran', compact(
            'qrcodeSvg',
            'qrScanUrl',
            'kodeQrText',
            'kodeSatker',
            'kodeQrId',
            'qrUpdatedAt',
            'pstToday',
            'todayLabel',
            'currentUser',
            'myDuty'
        ));
    }

    /**
     * Endpoint tujuan saat QR Code PST dipindai langsung dari kamera HP (iPhone/Android).
     * Jika belum login -> arahkan ke Login SSO lalu kembali otomatis ke sini.
     * Jika sudah login -> otomatis catat kehadiran jadwal PST petugas hari ini (terpisah dari presensi harian).
     */
    public function pstQrScan(Request $request)
    {
        $qrCodeUsed = trim((string) $request->query('qr', ''));

        if (!\App\Support\SsoAuth::check()) {
            session()->put('url.intended', $request->fullUrl());
            return redirect()->route('login')
                ->with('info', 'Silakan masuk menggunakan akun SSO Pegawai BPS untuk mencatat kehadiran PST Anda.');
        }

        $user = \App\Support\SsoAuth::user();
        $nowWita = Carbon::now('Asia/Makassar');
        $today = $nowWita->toDateString();

        $jadwal = class_exists(\App\Support\PstRotationHelper::class)
            ? \App\Support\PstRotationHelper::findUserPstDutyToday($user, $today)
            : null;

        if (!$jadwal) {
            return redirect()->route('dashboard')
                ->with('error', 'QR PST ditolak: Akun Anda (' . ($user->nama_lengkap ?: $user->username) . ') tidak terdaftar pada jadwal piket PST hari ini.');
        }

        $namaAktif = !empty($jadwal->pengganti_nama) ? $jadwal->pengganti_nama : $jadwal->nama;
        $sesiNum = $jadwal->sesi ?: 1;
        $alreadyHadir = in_array(strtolower((string) ($jadwal->status ?? '')), ['hadir', 'selesai'], true);

        if (!$alreadyHadir) {
            $jadwal->status = 'Hadir';
            if (Schema::hasColumn('jadwal_layanans', 'absen_masuk_at')) {
                $jadwal->absen_masuk_at = $nowWita;
            }
            $ketNote = 'Hadir via Scan QR PST' . ($qrCodeUsed !== '' ? " ({$qrCodeUsed})" : '') . ' pukul ' . $nowWita->format('H:i') . ' WITA';
            $jadwal->keterangan = !empty($jadwal->pengganti_nama)
                ? ("Digantikan oleh {$jadwal->pengganti_nama} • {$ketNote}")
                : $ketNote;
            $jadwal->save();
        }

        // Pastikan log terpisah tercatat di tabel presensis dengan id_kegiatan & jenis_presensi='pst' (anti-duplikat)
        try {
            $nipPst = trim((string) ($user->niplama ?? $jadwal->niplama ?? ''));
            if ($nipPst !== '' && Schema::hasTable('presensis') && Schema::hasColumn('presensis', 'id_kegiatan')) {
                $hasJenisCol = Schema::hasColumn('presensis', 'jenis_presensi');
                $dupQ = DB::table('presensis')
                    ->where('niplama', $nipPst)
                    ->where('id_kegiatan', (int) $jadwal->id)
                    ->where('status', 1);
                if ($hasJenisCol) {
                    $dupQ->where('jenis_presensi', 'pst');
                }
                if (!$dupQ->exists()) {
                    $pRow = [
                        'niplama'     => $nipPst,
                        'status'      => 1,
                        'id_kegiatan' => (int) $jadwal->id,
                        'ket_dinas'   => "Hadir Petugas PST Sesi {$sesiNum}" . ($qrCodeUsed !== '' ? " ({$qrCodeUsed})" : ''),
                        'created_at'  => $nowWita->format('Y-m-d H:i:s'),
                    ];
                    if ($hasJenisCol) {
                        $pRow['jenis_presensi'] = 'pst';
                    }
                    DB::table('presensis')->insert($pRow);
                }
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        if ($alreadyHadir) {
            return redirect()->route('pst.qr.page')
                ->with('success', "Anda ({$namaAktif}) sudah tercatat HADIR pada piket PST Sesi {$sesiNum} hari ini (ID PST: {$jadwal->id}).");
        }

        return redirect()->route('pst.qr.page')
            ->with('success', "Kehadiran Petugas PST Sesi {$sesiNum} ({$namaAktif}) berhasil dicatat otomatis via Scan QR pukul " . $nowWita->format('H:i') . " WITA (ID PST: {$jadwal->id})!");
    }

    /**
     * Catat atau perbarui status kehadiran petugas PST dari halaman QR Code Kehadiran PST.
     * Mendukung 5 pilihan status: Hadir, Tidak Hadir, Berhalangan, Keluar Dinas, Keluar Pribadi.
     */
    public function pstQrCheckin(Request $request, $id)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user, 401);

        $jadwal = JadwalLayanan::where('grup', 'pst')->findOrFail($id);
        $hasReplacement = !empty($jadwal->pengganti_nama);
        $namaAktif = $hasReplacement ? $jadwal->pengganti_nama : $jadwal->nama;

        $isAssignedOfficer = false;
        if ($hasReplacement) {
            $isAssignedOfficer = (!empty($jadwal->pengganti_user_id) && (int) $jadwal->pengganti_user_id === (int) $user->id)
                || $user->matchesPersonIdentifier($jadwal->pengganti_nama);
        } else {
            $isAssignedOfficer = (!empty($jadwal->user_id) && (int) $jadwal->user_id === (int) $user->id)
                || (!empty($jadwal->niplama) && !empty($user->niplama) && trim((string) $user->niplama) === trim((string) $jadwal->niplama))
                || $user->matchesPersonIdentifier($jadwal->nama ?? '');
        }

        $isAllowed = $isAssignedOfficer
            || SimpatiRoles::isSuperAdmin($user)
            || SimpatiRoles::canManageGrup($user, 'pst');

        abort_unless($isAllowed, 403, 'Anda tidak memiliki akses untuk mengisi kehadiran petugas ini.');

        $allowedStatuses = ['Hadir', 'Tidak Hadir', 'Berhalangan', 'Keluar Dinas', 'Keluar Pribadi'];
        $selectedStatus = trim((string) $request->input('status', 'Hadir'));
        if (!in_array($selectedStatus, $allowedStatuses, true)) {
            $selectedStatus = 'Hadir';
        }

        $nowWita = Carbon::now('Asia/Makassar');
        $qrCodeUsed = trim((string) $request->input('kode_qr', ''));
        $alasanInput = trim((string) $request->input('keterangan', ''));
        $sesiNum = $jadwal->sesi ?: 1;

        $jadwal->status = $selectedStatus;

        if ($selectedStatus === 'Hadir') {
            if (Schema::hasColumn('jadwal_layanans', 'absen_masuk_at')) {
                $jadwal->absen_masuk_at = $nowWita;
            }
            $ketNote = 'Hadir via QR PST' . ($qrCodeUsed !== '' ? " ({$qrCodeUsed})" : '') . ' pukul ' . $nowWita->format('H:i') . ' WITA';
        } elseif ($selectedStatus === 'Berhalangan') {
            if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                $jadwal->klaim_dibuka = true;
            }
            $ketNote = 'Berhalangan' . ($alasanInput !== '' ? ": {$alasanInput}" : '') . ' (' . $nowWita->format('H:i') . ' WITA)';
        } else {
            $ketNote = $selectedStatus . ($alasanInput !== '' ? ": {$alasanInput}" : '') . ' (' . $nowWita->format('H:i') . ' WITA)';
        }

        $jadwal->keterangan = $hasReplacement
            ? ("Digantikan oleh {$jadwal->pengganti_nama} • {$ketNote}")
            : $ketNote;
        $jadwal->save();

        // Jika memilih Berhalangan, kirim notifikasi otomatis ke rekan petugas PST untuk pengganti
        if ($selectedStatus === 'Berhalangan' && class_exists(\App\Support\PstRotationHelper::class)) {
            try {
                \App\Support\PstRotationHelper::notifyPstReplacementNeeded($jadwal, $alasanInput ?: 'Berhalangan hadir');
            } catch (\Throwable $e) {
                // abaikan
            }
        }

        // Catat log terpisah ke tabel presensis untuk status Hadir (1), Keluar Dinas (5), & Keluar Pribadi (2)
        // dengan id_kegiatan & jenis_presensi='pst' (tidak bentrok dengan presensi harian kantor)
        $presensiStatusCode = null;
        if ($selectedStatus === 'Hadir') {
            $presensiStatusCode = 1;
        } elseif ($selectedStatus === 'Keluar Dinas') {
            $presensiStatusCode = 5;
        } elseif ($selectedStatus === 'Keluar Pribadi') {
            $presensiStatusCode = 2;
        }

        if ($presensiStatusCode !== null) {
            try {
                $nipPst = trim((string) ($user->niplama ?? $jadwal->niplama ?? ''));
                if (!empty($jadwal->pengganti_user_id) && $nipPst === '') {
                    $pengU = \App\User::find($jadwal->pengganti_user_id);
                    if ($pengU && !empty($pengU->niplama)) {
                        $nipPst = trim((string) $pengU->niplama);
                    }
                }

                if ($nipPst !== '' && Schema::hasTable('presensis') && Schema::hasColumn('presensis', 'id_kegiatan')) {
                    $hasJenisCol = Schema::hasColumn('presensis', 'jenis_presensi');
                    $shouldInsert = true;
                    if ($presensiStatusCode === 1) {
                        $dupQ = DB::table('presensis')
                            ->where('niplama', $nipPst)
                            ->where('id_kegiatan', (int) $jadwal->id)
                            ->where('status', 1);
                        if ($hasJenisCol) {
                            $dupQ->where('jenis_presensi', 'pst');
                        }
                        $shouldInsert = !$dupQ->exists();
                    }

                    if ($shouldInsert) {
                        $ketLog = $selectedStatus === 'Hadir'
                            ? ("Hadir Petugas PST Sesi {$sesiNum}" . ($qrCodeUsed !== '' ? " ({$qrCodeUsed})" : ''))
                            : ("{$selectedStatus} Petugas PST Sesi {$sesiNum}" . ($alasanInput !== '' ? ": {$alasanInput}" : ''));

                        $pRow = [
                            'niplama'     => $nipPst,
                            'status'      => $presensiStatusCode,
                            'id_kegiatan' => (int) $jadwal->id,
                            'ket_dinas'   => $ketLog,
                            'created_at'  => $nowWita->format('Y-m-d H:i:s'),
                        ];
                        if ($hasJenisCol) {
                            $pRow['jenis_presensi'] = 'pst';
                        }
                        DB::table('presensis')->insert($pRow);
                    }
                }
            } catch (\Throwable $e) {
                // abaikan agar update status PST utama tetap sukses
            }
        }

        return redirect()->route('pst.qr.page')
            ->with('success', "Status kehadiran PST ({$namaAktif}) berhasil diperbarui menjadi: {$selectedStatus} (pukul " . $nowWita->format('H:i') . " WITA).");
    }

    /**
     * Pegawai PST melapor berhalangan -> broadcast notifikasi ke seluruh rekan se-kategori
     * (Frontliner -> semua Frontliner; Petugas biasa -> semua Petugas biasa)
     */
    public function laporBerhalangan(Request $request, $id)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user, 401);

        $jadwal = JadwalLayanan::findOrFail($id);
        $isOwner = ((int)$jadwal->user_id === (int)$user->id)
            || (!empty($jadwal->niplama) && !empty($user->niplama) && trim($jadwal->niplama) === trim($user->niplama))
            || (stripos($jadwal->nama ?? '', explode(',', $user->nama_lengkap ?? '')[0]) !== false);
        $isAdmin = $user->isAdmin() || SimpatiRoles::canManageGrup($user, $jadwal->grup);

        if (!$isOwner && !$isAdmin) {
            return response()->json(['success' => false, 'message' => 'Anda hanya dapat melaporkan berhalangan untuk jadwal Anda sendiri atau sebagai Admin.'], 403);
        }

        if (!empty($jadwal->pengganti_nama)) {
            return response()->json(['success' => false, 'message' => 'Jadwal ini sudah digantikan oleh ' . $jadwal->pengganti_nama . '.'], 409);
        }

        $alasan = trim((string) $request->input('alasan', 'Berhalangan hadir'));
        $jadwal->status = 'Berhalangan';
        $jadwal->keterangan = $alasan;
        if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
            $jadwal->klaim_dibuka = true;
        }
        $jadwal->save();

        $sent = 0;
        if ($jadwal->grup === 'pst' && class_exists(\App\Support\PstRotationHelper::class)) {
            $sent = \App\Support\PstRotationHelper::notifyPstReplacementNeeded($jadwal, $alasan);
        }

        return response()->json([
            'success'  => true,
            'notified' => $sent,
            'message'  => "Status diperbarui menjadi Berhalangan. Notifikasi permintaan pengganti telah dikirim ke {$sent} rekan petugas.",
        ]);
    }

    /**
     * Cek status klaim pengganti PST secara live (untuk pop-up konfirmasi notifikasi)
     */
    public function claimStatus(Request $request, $id)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user, 401);

        $jadwal = JadwalLayanan::find($id);
        if (!$jadwal) {
            return response()->json(['success' => false, 'available' => false, 'message' => 'Data jadwal tidak ditemukan.'], 404);
        }

        $isFl = class_exists(\App\Support\PstRotationHelper::class)
            ? \App\Support\PstRotationHelper::isOfficialFrontliner($jadwal->niplama, $jadwal->nama)
            : false;
        $userIsFl = class_exists(\App\Support\PstRotationHelper::class)
            ? \App\Support\PstRotationHelper::isOfficialFrontliner($user->niplama, $user->nama_lengkap)
            : false;

        $alreadyClaimed = !empty($jadwal->pengganti_nama);
        $isSelf = ((int)$jadwal->user_id === (int)$user->id)
            || (!empty($jadwal->niplama) && !empty($user->niplama) && trim($jadwal->niplama) === trim($user->niplama));

        $canClaim = !$alreadyClaimed && !$isSelf;
        $reasonBlocked = null;
        if ($alreadyClaimed) {
            $reasonBlocked = 'Sudah diisi / digantikan oleh ' . $jadwal->pengganti_nama . '.';
        } elseif ($isSelf) {
            $reasonBlocked = 'Anda adalah petugas asal yang berhalangan pada jadwal ini.';
        } elseif ($jadwal->grup === 'pst' && !SimpatiRoles::isSuperAdmin($user) && $isFl !== $userIsFl) {
            $canClaim = false;
            $reasonBlocked = $isFl
                ? 'Pengganti Frontliner PST hanya dapat diambil oleh sesama petugas Frontliner.'
                : 'Pengganti Petugas PST biasa hanya dapat diambil oleh sesama Petugas PST (non-Frontliner).';
        }

        return response()->json([
            'success'        => true,
            'jadwal_id'      => $jadwal->id,
            'available'      => !$alreadyClaimed,
            'can_claim'      => $canClaim,
            'reason_blocked' => $reasonBlocked,
            'nama_asal'      => $jadwal->nama,
            'pengganti_nama' => $jadwal->pengganti_nama,
            'status'         => $jadwal->status,
            'tanggal'        => $jadwal->tanggal ? Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y') : '-',
            'sesi'           => $jadwal->sesi ? ('Sesi ' . $jadwal->sesi . ($jadwal->sesi == 1 ? ' (08:00 - 12:00 WITA)' : ' (13:00 - 15:30 WITA)')) : 'Jadwal Harian',
            'kategori'       => $isFl ? 'Frontliner PST' : 'Petugas Layanan PST',
            'is_frontliner'  => $isFl,
            'alasan'         => $jadwal->keterangan ?: 'Berhalangan hadir',
        ]);
    }

    /**
     * Klaim menggantikan petugas PST (Atomic First-Come-First-Served dengan DB lockForUpdate)
     */
    public function claimReplacement(Request $request, $id)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user, 401);

        $notifId = $request->input('notification_id');

        $result = DB::transaction(function () use ($id, $user) {
            $jadwal = JadwalLayanan::where('id', $id)->lockForUpdate()->first();
            if (!$jadwal) {
                return ['code' => 404, 'success' => false, 'message' => 'Data jadwal tidak ditemukan.'];
            }

            // Siapa cepat dia dapat: jika sudah terisi, langsung tolak!
            if (!empty($jadwal->pengganti_nama) || !empty($jadwal->pengganti_user_id)) {
                return [
                    'code'           => 409,
                    'success'        => false,
                    'already_filled' => true,
                    'pengganti_nama' => $jadwal->pengganti_nama,
                    'message'        => 'Maaf, jadwal pengganti ini sudah lebih dulu diisi oleh ' . ($jadwal->pengganti_nama ?: 'petugas lain') . '.',
                ];
            }

            $isSelf = ((int)$jadwal->user_id === (int)$user->id)
                || (!empty($jadwal->niplama) && !empty($user->niplama) && trim($jadwal->niplama) === trim($user->niplama));
            if ($isSelf) {
                return ['code' => 422, 'success' => false, 'message' => 'Anda tidak dapat menggantikan jadwal Anda sendiri.'];
            }

            if ($jadwal->grup === 'pst' && !$user->isAdmin() && class_exists(\App\Support\PstRotationHelper::class)) {
                $isFl = \App\Support\PstRotationHelper::isOfficialFrontliner($jadwal->niplama, $jadwal->nama);
                $userIsFl = \App\Support\PstRotationHelper::isOfficialFrontliner($user->niplama, $user->nama_lengkap);
                if ($isFl !== $userIsFl) {
                    return [
                        'code'    => 403,
                        'success' => false,
                        'message' => $isFl
                            ? 'Hanya sesama petugas Frontliner yang dapat menggantikan Frontliner.'
                            : 'Hanya sesama petugas PST biasa yang dapat menggantikan slot ini.',
                    ];
                }
            }

            $jadwal->status            = 'Diganti';
            $jadwal->pengganti_user_id = $user->id;
            $jadwal->pengganti_nama    = $user->nama_lengkap;
            if (Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                $jadwal->klaim_dibuka = false;
            }
            $jadwal->keterangan = 'Digantikan oleh ' . $user->nama_lengkap;
            $jadwal->save();

            // Kirim notifikasi konfirmasi ke petugas asal, pengganti, & info ke rekan se-kategori
            if (Schema::hasTable('notifications') && class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::notifyPstReplacementAssigned($jadwal, $user, true, true);
            }

            return [
                'code'           => 200,
                'success'        => true,
                'pengganti_nama' => $user->nama_lengkap,
                'message'        => 'Terima kasih! Anda resmi menggantikan ' . $jadwal->nama . '. Nama Anda kini otomatis tampil di Dashboard Pelayanan PST.',
            ];
        });

        // Tandai notifikasi sebagai terbaca untuk user yang mengklaim
        if ($notifId && Schema::hasTable('notifications')) {
            DB::table('notifications')->where('id', $notifId)->update(['read_at' => now(), 'updated_at' => now()]);
        }

        return response()->json($result, $result['code']);
    }

    /**
     * Absensi Satpam Shift 12 Jam (Masuk / Pulang) untuk mencegah bolos
     */
    public function satpamAbsen(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user, 401);

        if (!SimpatiRoles::canAbsenSatpam($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Super Admin, Admin Satpam, atau Admin CS yang dapat melakukan absensi Satpam.',
            ], 403);
        }

        $request->validate([
            'jadwal_id' => 'required|integer|exists:jadwal_layanans,id',
            'tipe'      => 'required|in:masuk,pulang,tidak_hadir',
            'catatan'   => 'nullable|string|max:255',
        ]);

        $jadwal = JadwalLayanan::findOrFail($request->input('jadwal_id'));
        if ($jadwal->grup !== 'satpam') {
            return response()->json(['success' => false, 'message' => 'Data bukan jadwal Satpam.'], 422);
        }

        $tipe = $request->input('tipe');
        $nowWita = Carbon::now('Asia/Makassar');

        if ($tipe === 'masuk') {
            if (Schema::hasColumn('jadwal_layanans', 'absen_masuk_at')) {
                $jadwal->absen_masuk_at = $nowWita;
            }
            $jadwal->status = 'Hadir';
            $note = 'Absen Masuk ' . $nowWita->format('H:i') . ' WITA';
            if ($request->filled('catatan')) {
                $note .= ' — ' . trim($request->input('catatan'));
            }
            if (Schema::hasColumn('jadwal_layanans', 'absen_catatan')) {
                $jadwal->absen_catatan = $note;
            }
            $jadwal->keterangan = $note;
        } elseif ($tipe === 'pulang') {
            if (Schema::hasColumn('jadwal_layanans', 'absen_pulang_at')) {
                $jadwal->absen_pulang_at = $nowWita;
            }
            $jadwal->status = 'Selesai';
            $note = ($jadwal->keterangan ? $jadwal->keterangan . ' | ' : '') . 'Absen Pulang ' . $nowWita->format('H:i') . ' WITA';
            if (Schema::hasColumn('jadwal_layanans', 'absen_catatan')) {
                $jadwal->absen_catatan = $note;
            }
            $jadwal->keterangan = $note;
        } else {
            // Admin menandai tidak hadir / bolos
            $jadwal->status = 'Tidak Hadir';
            $note = trim($request->input('catatan', 'Tidak hadir / tanpa keterangan'));
            if (Schema::hasColumn('jadwal_layanans', 'absen_catatan')) {
                $jadwal->absen_catatan = $note;
            }
            $jadwal->keterangan = $note;
        }

        $jadwal->save();

        return response()->json([
            'success'         => true,
            'status'          => $jadwal->status,
            'absen_masuk_at'  => $jadwal->absen_masuk_at ? Carbon::parse($jadwal->absen_masuk_at)->format('H:i') : null,
            'absen_pulang_at' => $jadwal->absen_pulang_at ? Carbon::parse($jadwal->absen_pulang_at)->format('H:i') : null,
            'message'         => 'Absensi Satpam (' . $jadwal->nama . ') berhasil dicatat: ' . $jadwal->status . '.',
        ]);
    }

    /**
     * Daftar & Simpan Evaluasi Kinerja / Kedisiplinan Satpam
     */
    public function satpamEvaluasiIndex(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user, 401);

        if (!Schema::hasTable('satpam_evaluasis')) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $query = \App\SatpamEvaluasi::orderByDesc('tanggal')->orderByDesc('id');
        if ($request->filled('nama_satpam')) {
            $query->where('nama_satpam', $request->input('nama_satpam'));
        }
        $rows = $query->take(30)->get()->map(function ($e) {
            return [
                'id'             => $e->id,
                'nama_satpam'    => $e->nama_satpam,
                'tanggal'        => $e->tanggal ? Carbon::parse($e->tanggal)->translatedFormat('d M Y') : '-',
                'shift'          => $e->shift == 1 ? 'Shift 1 (08:00-20:00)' : 'Shift 2 (20:00-08:00)',
                'kategori'       => $e->kategori,
                'skor'           => $e->skor,
                'catatan'        => $e->catatan,
                'tindak_lanjut'  => $e->tindak_lanjut ?: '-',
                'evaluator_nama' => $e->evaluator_nama ?: 'Admin Satpam',
            ];
        });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function satpamEvaluasiStore(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && ($user->isAdmin() || SimpatiRoles::canManageGrup($user, 'satpam')), 403, 'Hanya Admin Satpam atau Super Admin yang dapat mengisi evaluasi Satpam.');

        if (!Schema::hasTable('satpam_evaluasis')) {
            return response()->json(['success' => false, 'message' => 'Tabel evaluasi Satpam belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.'], 500);
        }

        $request->validate([
            'jadwal_layanan_id' => 'nullable|integer',
            'nama_satpam'       => 'required|string|max:200',
            'tanggal'           => 'nullable|date',
            'shift'             => 'nullable|integer|in:1,2',
            'kategori'          => 'required|string|max:80',
            'skor'              => 'required|integer|min:1|max:5',
            'catatan'           => 'required|string|max:1000',
            'tindak_lanjut'     => 'nullable|string|max:255',
        ]);

        $eval = \App\SatpamEvaluasi::create([
            'jadwal_layanan_id' => $request->input('jadwal_layanan_id'),
            'nama_satpam'       => $request->input('nama_satpam'),
            'tanggal'           => $request->input('tanggal', Carbon::today('Asia/Makassar')->toDateString()),
            'shift'             => (int) $request->input('shift', 1),
            'kategori'          => $request->input('kategori'),
            'skor'              => (int) $request->input('skor', 3),
            'catatan'           => trim($request->input('catatan')),
            'tindak_lanjut'     => $request->input('tindak_lanjut'),
            'evaluator_id'      => $user->id,
            'evaluator_nama'    => $user->nama_lengkap ?: ($user->username ?: 'Admin'),
        ]);

        return response()->json([
            'success' => true,
            'data'    => $eval,
            'message' => 'Evaluasi Satpam untuk ' . $eval->nama_satpam . ' berhasil disimpan.',
        ]);
    }

    /**
     * Ganti Petugas Cleaning Service (CS) per lantai oleh rekan CS lain
     */
    public function csGanti(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user, 401);

        if (!SimpatiRoles::canAbsenSatpam($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Super Admin, Admin CS, atau Admin Satpam yang dapat mengganti petugas Cleaning Service.',
            ], 403);
        }

        $request->validate([
            'jadwal_id'      => 'required|integer|exists:jadwal_layanans,id',
            'pengganti_nama' => 'required|string|max:200',
            'alasan'         => 'nullable|string|max:255',
        ]);

        $jadwal = JadwalLayanan::findOrFail($request->input('jadwal_id'));
        if ($jadwal->grup !== 'cs') {
            return response()->json(['success' => false, 'message' => 'Data bukan jadwal Cleaning Service.'], 422);
        }

        $penggantiNama = trim($request->input('pengganti_nama'));
        $penggantiRow = \App\PetugasLayanan::where('grup', 'cs')
            ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($penggantiNama)])
            ->first();

        $jadwal->status = 'Diganti';
        $jadwal->pengganti_nama = $penggantiRow ? $penggantiRow->nama : $penggantiNama;
        $jadwal->pengganti_user_id = $penggantiRow ? $penggantiRow->user_id : null;
        $alasan = trim((string)$request->input('alasan', ''));
        $jadwal->keterangan = 'Digantikan oleh ' . $jadwal->pengganti_nama . ($alasan ? " ({$alasan})" : '');
        $jadwal->save();

        return response()->json([
            'success'        => true,
            'pengganti_nama' => $jadwal->pengganti_nama,
            'message'        => 'Petugas CS ' . ($jadwal->area_tugas ?: '') . ' berhasil digantikan oleh ' . $jadwal->pengganti_nama . '.',
        ]);
    }

    /**
     * Hapus / Reset seluruh jadwal bulan tertentu untuk satu grup agar siap diunggah Excel baru tanpa bentrok jadwal sistem.
     */
    public function resetBulan(Request $request)
    {
        $user = $this->authorizeSimpati();

        $request->validate([
            'grup'  => 'required|in:' . implode(',', array_keys(SimpatiRoles::GRUPS)),
            'bulan' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'scope' => 'nullable|in:all,sistem',
        ]);

        $grup = $request->input('grup');
        $this->authorizeGrup($user, $grup);

        [$tahun, $bulan] = array_map('intval', explode('-', $request->input('bulan')));
        $scope = $request->input('scope', 'all');

        $query = JadwalLayanan::where('grup', $grup)
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan);

        if ($scope === 'sistem') {
            $query->where('sumber', 'sistem');
        }

        $deleted = $query->delete();

        // Tandai bulan ini agar auto-sync tidak langsung mengisi ulang sebelum admin mengunggah / generate baru
        \Illuminate\Support\Facades\Cache::put("ppid_month_synced_v1_{$tahun}_{$bulan}", true, now()->addHours(24));
        \Illuminate\Support\Facades\Cache::put("pst_sync_month_v2_{$tahun}_{$bulan}", true, now()->addHours(24));

        $bulanLabel = Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y');
        $scopeLabel = $scope === 'sistem' ? 'jadwal otomatis sistem' : 'seluruh jadwal';

        return $this->backWithSuccess(
            $request,
            "Berhasil mereset {$deleted} entri ({$scopeLabel}) " . SimpatiRoles::grupLabel($grup) . " pada bulan {$bulanLabel}."
        );
    }

    /**
     * Kumpulkan data laporan bulanan Absensi & Evaluasi Satpam untuk ekspor Excel/PDF.
     */
    protected function buildSatpamMonthlyReportData(string $bulanInput): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $bulanInput)) {
            $bulanInput = Carbon::now('Asia/Makassar')->format('Y-m');
        }
        [$tahun, $bulan] = array_map('intval', explode('-', $bulanInput));
        $firstDay = Carbon::create($tahun, $bulan, 1);
        $bulanLabel = $firstDay->locale('id')->translatedFormat('F Y');

        $absensiRows = Schema::hasTable('jadwal_layanans')
            ? JadwalLayanan::where('grup', 'satpam')
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->orderBy('tanggal', 'asc')
                ->orderBy('sesi', 'asc')
                ->orderBy('nama', 'asc')
                ->get()
            : collect();

        $evaluasiRows = Schema::hasTable('satpam_evaluasis')
            ? \App\SatpamEvaluasi::whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->orderBy('tanggal', 'asc')
                ->orderBy('id', 'asc')
                ->get()
            : collect();

        $evalByName = $evaluasiRows->groupBy(fn ($e) => strtolower(trim((string) $e->nama_satpam)));
        $perPetugasMap = [];

        foreach ($absensiRows as $row) {
            $key = strtolower(trim((string) $row->nama));
            if (!isset($perPetugasMap[$key])) {
                $perPetugasMap[$key] = [
                    'nama'         => $row->nama,
                    'total_shift'  => 0,
                    'absen_masuk'  => 0,
                    'absen_pulang' => 0,
                    'tidak_hadir'  => 0,
                    'avg_skor'     => null,
                ];
            }
            $perPetugasMap[$key]['total_shift']++;
            $stLower = strtolower((string) $row->status);
            if (!empty($row->absen_masuk_at) || in_array($stLower, ['hadir', 'selesai'], true)) {
                $perPetugasMap[$key]['absen_masuk']++;
            }
            if (!empty($row->absen_pulang_at) || $stLower === 'selesai') {
                $perPetugasMap[$key]['absen_pulang']++;
            }
            if (str_contains($stLower, 'tidak') || $stLower === 'alpa') {
                $perPetugasMap[$key]['tidak_hadir']++;
            }
        }

        foreach ($perPetugasMap as $key => &$pp) {
            if ($evalByName->has($key)) {
                $pp['avg_skor'] = round((float) $evalByName->get($key)->avg('skor'), 2);
            }
        }
        unset($pp);

        $perPetugas = array_values($perPetugasMap);
        usort($perPetugas, fn ($a, $b) => strcmp($a['nama'], $b['nama']));

        $summary = [
            'total_shift' => $absensiRows->count(),
            'hadir'       => $absensiRows->filter(fn ($r) => !empty($r->absen_masuk_at) || in_array(strtolower((string) $r->status), ['hadir', 'selesai'], true))->count(),
            'selesai'     => $absensiRows->filter(fn ($r) => !empty($r->absen_pulang_at) || strtolower((string) $r->status) === 'selesai')->count(),
            'tidak_hadir' => $absensiRows->filter(fn ($r) => str_contains(strtolower((string) $r->status), 'tidak') || strtolower((string) $r->status) === 'alpa')->count(),
            'total_eval'  => $evaluasiRows->count(),
            'avg_skor'    => $evaluasiRows->count() > 0 ? round((float) $evaluasiRows->avg('skor'), 2) : 0,
        ];

        return [
            'bulanInput'   => $bulanInput,
            'bulanLabel'   => $bulanLabel,
            'printedAt'    => Carbon::now('Asia/Makassar')->translatedFormat('d F Y H:i'),
            'summary'      => $summary,
            'perPetugas'   => $perPetugas,
            'absensiRows'  => $absensiRows,
            'evaluasiRows' => $evaluasiRows,
        ];
    }

    /**
     * Ekspor Laporan Bulanan Absensi & Evaluasi Satpam ke Excel (.xlsx)
     */
    public function satpamExportExcel(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && SimpatiRoles::canAbsenSatpam($user), 403, 'Hanya Super Admin, Admin Satpam, atau Admin CS yang dapat mengekspor laporan Satpam.');

        $data = $this->buildSatpamMonthlyReportData((string) $request->query('bulan', Carbon::now('Asia/Makassar')->format('Y-m')));

        $rows = [];
        foreach ($data['absensiRows'] as $idx => $r) {
            $rows[] = [
                $idx + 1,
                'Absensi Shift',
                $r->tanggal,
                $r->sesi == 2 ? 'Shift 2 (20:00-08:00)' : 'Shift 1 (08:00-20:00)',
                $r->nama,
                !empty($r->absen_masuk_at) ? Carbon::parse($r->absen_masuk_at)->format('H:i') : '-',
                !empty($r->absen_pulang_at) ? Carbon::parse($r->absen_pulang_at)->format('H:i') : '-',
                $r->status,
                '-',
                $r->absen_catatan ?: ($r->keterangan ?: '-'),
            ];
        }
        foreach ($data['evaluasiRows'] as $idx => $e) {
            $rows[] = [
                $idx + 1,
                'Evaluasi Kinerja',
                $e->tanggal ? Carbon::parse($e->tanggal)->toDateString() : '-',
                $e->shift == 2 ? 'Shift 2 (20:00-08:00)' : 'Shift 1 (08:00-20:00)',
                $e->nama_satpam,
                '-',
                '-',
                $e->kategori,
                $e->skor . '/5',
                $e->catatan . ($e->tindak_lanjut ? ' | Tindak Lanjut: ' . $e->tindak_lanjut : '') . ' (Oleh: ' . ($e->evaluator_nama ?: 'Admin') . ')',
            ];
        }

        $headings = ['No', 'Jenis Data', 'Tanggal', 'Shift', 'Nama Satpam', 'Absen Masuk', 'Absen Pulang', 'Status / Kategori', 'Skor', 'Catatan & Keterangan'];

        $export = new class($rows, $headings) implements FromArray, WithHeadings {
            public function __construct(private array $rows, private array $headings)
            {
            }

            public function headings(): array
            {
                return $this->headings;
            }

            public function array(): array
            {
                return $this->rows;
            }
        };

        $filename = 'laporan-satpam-' . str_replace('-', '', $data['bulanInput']) . '.xlsx';
        return Excel::download($export, $filename, \Maatwebsite\Excel\Excel::XLSX);
    }

    /**
     * Ekspor Laporan Bulanan Absensi & Evaluasi Satpam ke PDF
     */
    public function satpamExportPdf(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && SimpatiRoles::canAbsenSatpam($user), 403, 'Hanya Super Admin, Admin Satpam, atau Admin CS yang dapat mengekspor laporan Satpam.');

        $data = $this->buildSatpamMonthlyReportData((string) $request->query('bulan', Carbon::now('Asia/Makassar')->format('Y-m')));

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.simpati.satpam_laporan_pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-satpam-' . str_replace('-', '', $data['bulanInput']) . '.pdf');
    }

    protected function formatJam($mulai, $selesai): string
    {
        $mulai   = $mulai ? substr((string) $mulai, 0, 5) : null;
        $selesai = $selesai ? substr((string) $selesai, 0, 5) : null;

        if ($mulai && $selesai) {
            return $mulai . ' - ' . $selesai;
        }

        return $mulai ?: ($selesai ?: '-');
    }

    protected function authorizeSimpati()
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && $user->canAccessSimpati(), 403, 'Akses terbatas! Halaman ini hanya untuk Administrator, Ketua Tim/PJ, dan role admin SIMPATI.');

        return $user;
    }

    protected function authorizeGrup(User $user, string $grup): void
    {
        abort_unless(SimpatiRoles::canManageGrup($user, $grup), 403, 'Anda tidak berhak mengelola jadwal ' . SimpatiRoles::grupLabel($grup) . '.');
    }

    protected function backWithSuccess(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }

    protected function backWithError(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->with('error', $message);
    }
}
