<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Task;
use App\SubKegiatan;
use App\User;
use App\master_group;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class TimeScheduleController extends Controller
{
    protected function isSuperAdminUser(?User $user): bool
    {
        if (!$user) return false;
        if ($user->isAdmin()) return true;
        if (class_exists(\App\Support\SimpatiRoles::class) && \App\Support\SimpatiRoles::hasRole($user, 'super_admin')) {
            return true;
        }
        return false;
    }

    protected function canInputJadwalPimpinan(?User $user): bool
    {
        if (!$user) return false;
        if (class_exists(\App\Support\SimpatiRoles::class) && \App\Support\SimpatiRoles::canManageAgendaPimpinan($user)) {
            return true;
        }
        if ($this->isSuperAdminUser($user)) return true;
        if ($user->isPimpinan()) return true;
        $role = strtolower((string)($user->role_label ?? ''));
        $nama = strtolower((string)($user->nama_lengkap ?? ''));
        $uname = strtolower((string)($user->username ?? ''));
        return str_contains($role, 'sekretaris')
            || str_contains($role, 'tata usaha')
            || str_contains($role, 'kepala bagian umum')
            || str_contains($nama, 'sekretaris')
            || str_contains($uname, 'sekretaris');
    }

    protected function notifyKepalaBpsAgendaChange(Task $task, string $actionLabel, string $pengisi): void
    {
        try {
            $kepala = User::where('niplama', '340013332')->first()
                ?: User::where('nama_lengkap', 'like', '%Hadi Susanto%')->first();
            if (!$kepala) {
                return;
            }
            $tgl = $task->start_date ? Carbon::parse($task->start_date)->translatedFormat('d M Y') : '-';
            $jam = ($task->start_jam ? substr((string) $task->start_jam, 0, 5) : '08:00')
                . '–' . ($task->end_jam ? substr((string) $task->end_jam, 0, 5) : 'Selesai') . ' WITA';
            \App\Support\PstRotationHelper::insertNotificationRow(
                $kepala,
                (int) $kepala->id,
                'App\\Notifications\\JadwalPimpinanNotification',
                [
                    'judul' => "Agenda Kepala BPS {$actionLabel}: {$task->text}",
                    'pesan' => "Agenda Kepala BPS \"{$task->text}\" pada {$tgl} ({$jam}) di " . ($task->tempat ?: 'Ruang Pimpinan') . " telah {$actionLabel} oleh {$pengisi}.",
                    'url'   => '/time-schedule',
                    'type'  => 'jadwal_pimpinan',
                ],
                'jadwal_pimpinan'
            );
        } catch (\Throwable $e) {
            // Jangan gagalkan simpan bila notifikasi terkendala
        }
    }

    public function index(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        $pegawais = User::bpsStaff()->orderBy('nama_lengkap', 'asc')->get();
        $masterGroups = master_group::all();
        $selectedPerson = $request->input('person', '');
        $selectedTeam = $request->input('team', '');
        $defaultView = $request->input('view', 'month');

        $isSuperAdmin = $this->isSuperAdminUser($user);
        $canInputPimpinan = $this->canInputJadwalPimpinan($user);
        $isSekretaris = $user && class_exists(\App\Support\SimpatiRoles::class) && \App\Support\SimpatiRoles::isSekretaris($user);
        $defaultPengisi = $user
            ? trim(($isSekretaris ? 'Sekretaris Pimpinan — ' : ($user->role_label ? ($user->role_label . ' — ') : '')) . ($user->nama_lengkap ?: $user->username))
            : 'Sekretaris Pimpinan';

        $notifications = $user->unreadNotifications()->latest()->take(15)->get();
        $jumlah_notif = $user->unreadNotifications()->count();

        return view('time_schedule.index', compact(
            'pegawais',
            'masterGroups',
            'selectedPerson',
            'selectedTeam',
            'defaultView',
            'isSuperAdmin',
            'isSekretaris',
            'canInputPimpinan',
            'defaultPengisi',
            'notifications',
            'jumlah_notif'
        ));
    }

    /**
     * Simpan Jadwal Pimpinan khusus Time Schedule (bisa diisi oleh Sekretaris / Pimpinan / Super Admin,
     * namun HANYA terlihat oleh Super Admin di Time Schedule beserta info siapa yang mengisi).
     */
    public function storeJadwalPimpinan(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && $this->canInputJadwalPimpinan($user), 403, 'Anda tidak memiliki akses untuk mengisi Jadwal Pimpinan.');

        $request->validate([
            'agenda'      => 'required|string|max:255',
            'start_date'  => 'required|date',
            'date_akhir'  => 'nullable|date|after_or_equal:start_date',
            'start_jam'   => 'nullable|string|max:10',
            'end_jam'     => 'nullable|string|max:10',
            'tempat'      => 'nullable|string|max:255',
            'diisi_oleh'  => 'nullable|string|max:200',
            'keterangan'  => 'nullable|string|max:500',
        ]);

        $startDate = $request->input('start_date');
        $endDate   = $request->input('date_akhir') ?: $startDate;
        $startJam  = $request->input('start_jam') ?: '08:00';
        $endJam    = $request->input('end_jam') ?: '12:00';
        $duration  = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1;

        $pengisi = trim((string)$request->input('diisi_oleh', ''));
        if ($pengisi === '') {
            $roleLbl = trim((string)($user->role_label ?? ''));
            $pengisi = ($roleLbl ? $roleLbl . ' — ' : '') . ($user->nama_lengkap ?: $user->username);
        }

        $payload = [
            'text'             => trim($request->input('agenda')),
            'agenda'           => trim((string)$request->input('keterangan', '')) ?: trim($request->input('agenda')),
            'tempat'           => trim((string)$request->input('tempat', '')) ?: 'Ruang Pimpinan',
            'tim'              => 'Pimpinan / Kepala BPS',
            'start_date'       => $startDate,
            'date_akhir'       => $endDate,
            'start_jam'        => $startJam,
            'end_jam'          => $endJam,
            'duration'         => $duration,
            'penanggung_jawab' => 'Kepala BPS',
            'pemimpin'         => 'Kepala BPS',
            'jenis'            => 'Jadwal Pimpinan',
            'status'           => 'Terjadwal',
            'setuju_rapat'     => 1,
        ];

        if (Schema::hasColumn('tasks', 'created_by')) {
            $payload['created_by'] = $user->id;
        }
        if (Schema::hasColumn('tasks', 'dibuat_oleh')) {
            $payload['dibuat_oleh'] = $pengisi;
        }
        if (Schema::hasColumn('tasks', 'is_jadwal_pimpinan')) {
            $payload['is_jadwal_pimpinan'] = 1;
        }

        $task = Task::create($payload);
        $this->notifyKepalaBpsAgendaChange($task, 'ditambahkan', $pengisi);

        return response()->json([
            'success' => true,
            'data'    => $task,
            'message' => 'Agenda Kepala BPS berhasil ditambahkan (Diisi oleh: ' . $pengisi . ').',
        ]);
    }

    /**
     * Perbarui Agenda / Jadwal Kepala BPS (oleh Sekretaris Pimpinan / Kepala BPS / Super Admin).
     */
    public function updateJadwalPimpinan(Request $request, $id)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && $this->canInputJadwalPimpinan($user), 403, 'Anda tidak memiliki akses untuk mengubah Agenda Kepala BPS.');

        $task = Task::findOrFail($id);
        $hasJadwalPimpinanCol = Schema::hasColumn('tasks', 'is_jadwal_pimpinan');
        $isPimpinanTask = ($task->jenis === 'Jadwal Pimpinan') || ($hasJadwalPimpinanCol && !empty($task->is_jadwal_pimpinan));
        abort_unless($isPimpinanTask, 422, 'Item ini bukan Agenda Kepala BPS.');

        $request->validate([
            'agenda'      => 'required|string|max:255',
            'start_date'  => 'required|date',
            'date_akhir'  => 'nullable|date|after_or_equal:start_date',
            'start_jam'   => 'nullable|string|max:10',
            'end_jam'     => 'nullable|string|max:10',
            'tempat'      => 'nullable|string|max:255',
            'diisi_oleh'  => 'nullable|string|max:200',
            'keterangan'  => 'nullable|string|max:500',
            'status'      => 'nullable|string|max:50',
        ]);

        $startDate = $request->input('start_date');
        $endDate   = $request->input('date_akhir') ?: $startDate;
        $duration  = Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) + 1;
        $pengisi   = trim((string) $request->input('diisi_oleh', '')) ?: ($user->nama_lengkap ?: $user->username);

        $task->text       = trim($request->input('agenda'));
        $task->agenda     = trim((string) $request->input('keterangan', '')) ?: $task->text;
        $task->tempat     = trim((string) $request->input('tempat', '')) ?: 'Ruang Pimpinan';
        $task->start_date = $startDate;
        $task->date_akhir = $endDate;
        $task->start_jam  = $request->input('start_jam') ?: '08:00';
        $task->end_jam    = $request->input('end_jam') ?: '12:00';
        $task->duration   = $duration;
        if ($request->filled('status')) {
            $task->status = $request->input('status');
        }
        if (Schema::hasColumn('tasks', 'dibuat_oleh')) {
            $task->dibuat_oleh = $pengisi;
        }
        $task->save();

        $this->notifyKepalaBpsAgendaChange($task, 'diperbarui', $pengisi);

        return response()->json([
            'success' => true,
            'data'    => $task,
            'message' => 'Agenda Kepala BPS berhasil diperbarui.',
        ]);
    }

    /**
     * Hapus Agenda / Jadwal Kepala BPS (oleh Sekretaris Pimpinan / Kepala BPS / Super Admin).
     */
    public function destroyJadwalPimpinan(Request $request, $id)
    {
        $user = \App\Support\SsoAuth::user();
        abort_unless($user && $this->canInputJadwalPimpinan($user), 403, 'Anda tidak memiliki akses untuk menghapus Agenda Kepala BPS.');

        $task = Task::findOrFail($id);
        $hasJadwalPimpinanCol = Schema::hasColumn('tasks', 'is_jadwal_pimpinan');
        $isPimpinanTask = ($task->jenis === 'Jadwal Pimpinan') || ($hasJadwalPimpinanCol && !empty($task->is_jadwal_pimpinan));
        abort_unless($isPimpinanTask, 422, 'Item ini bukan Agenda Kepala BPS.');

        $pengisi = $user->nama_lengkap ?: $user->username;
        $this->notifyKepalaBpsAgendaChange($task, 'dihapus', $pengisi);
        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Agenda Kepala BPS berhasil dihapus.',
        ]);
    }

    public function events(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        $isSuperAdmin = $this->isSuperAdminUser($user);
        $canMonitorAll = $user && method_exists($user, 'canMonitorAllTasks') && $user->canMonitorAllTasks();
        $canViewPimpinan = $canMonitorAll || $isSuperAdmin || $this->canInputJadwalPimpinan($user);
        $person = $request->input('person');
        $team = $request->input('team');
        $jenisFilter = strtolower(trim((string) $request->input('jenis', '')));
        $hasJadwalPimpinanCol = Schema::hasColumn('tasks', 'is_jadwal_pimpinan');

        // Helper aman konversi array/object ke string (mis. Task->owners)
        $asFlatText = function ($val): string {
            if (is_array($val)) {
                return implode(' ', array_map(fn ($item) => is_scalar($item) ? (string) $item : (string) json_encode($item), $val));
            }
            if (is_object($val)) {
                return (string) json_encode($val);
            }
            return (string) ($val ?? '');
        };

        $matchesKepalaBpsText = function (string $haystack): bool {
            $low = strtolower($haystack);
            return str_contains($low, 'kepala bps')
                || str_contains($low, '340013332')
                || str_contains($low, '197004161992111001')
                || str_contains($low, '340012043')
                || str_contains($low, 'hadi susanto')
                || str_contains($low, 'pak hadi')
                || str_contains($low, 'pimpinan');
        };

        $isKepalaBpsTask = function ($task) use ($hasJadwalPimpinanCol, $asFlatText, $matchesKepalaBpsText): bool {
            if (strtolower(trim($asFlatText($task->jenis ?? ''))) === 'jadwal pimpinan') {
                return true;
            }
            if ($hasJadwalPimpinanCol && !empty($task->is_jadwal_pimpinan)) {
                return true;
            }
            $haystack = $asFlatText($task->tim ?? '') . ' '
                . $asFlatText($task->penanggung_jawab ?? '') . ' '
                . $asFlatText($task->pemimpin ?? '') . ' '
                . $asFlatText($task->notulis ?? '') . ' '
                . $asFlatText($task->owners ?? '') . ' '
                . $asFlatText($task->text ?? '') . ' '
                . $asFlatText($task->agenda ?? '');
            if ($matchesKepalaBpsText($haystack)) {
                return true;
            }
            if ($task->relationLoaded('penugasans') && $task->penugasans->isNotEmpty()) {
                foreach ($task->penugasans as $pen) {
                    if ($matchesKepalaBpsText(($pen->niplama ?? '') . ' ' . ($pen->peserta ?? ''))) {
                        return true;
                    }
                }
            }
            return false;
        };

        $isKepalaBpsSub = function ($sub) use ($asFlatText, $matchesKepalaBpsText, $isKepalaBpsTask): bool {
            $haystack = $asFlatText($sub->pj ?? '') . ' '
                . $asFlatText($sub->anggota ?? '') . ' '
                . $asFlatText($sub->nama_sub ?? '') . ' '
                . $asFlatText($sub->tim ?? '');
            if ($matchesKepalaBpsText($haystack)) {
                return true;
            }
            return $sub->task && $isKepalaBpsTask($sub->task);
        };

        // Jika filter person dipilih, cari juga niplama/nipbaru user tsb agar cocok dengan owners/penugasans
        $personUser = !empty($person) ? User::findByIdentifier($person) : null;
        $personNip  = $personUser ? trim((string) ($personUser->niplama ?? '')) : '';
        $personClean = !empty($person) ? trim(explode(',', (string) $person)[0]) : '';

        $events = [];

        // 1. Fetch Tasks (Rapat, Kegiatan, dan Jadwal Pimpinan untuk Super Admin, Sekretaris, Madya & Kepala BPS)
        $tasksQuery = Task::with(['creator', 'penugasans', 'subKegiatans']);

        // Jadwal Pimpinan hanya terlihat oleh Super Admin, Sekretaris Pimpinan (Masdiana), & Pimpinan
        if (!$canViewPimpinan) {
            $tasksQuery->where(function ($q) use ($hasJadwalPimpinanCol) {
                $q->whereNull('jenis')->orWhere('jenis', '!=', 'Jadwal Pimpinan');
                if ($hasJadwalPimpinanCol) {
                    $q->where(function ($sub) {
                        $sub->whereNull('is_jadwal_pimpinan')->orWhere('is_jadwal_pimpinan', 0);
                    });
                }
            });
        }

        if (!empty($team)) {
            $tasksQuery->where('tim', $team);
        }

        if (!empty($person)) {
            $tasksQuery->where(function($q) use ($person, $personNip, $personClean) {
                $q->where('pemimpin', 'LIKE', '%' . $person . '%')
                  ->orWhere('penanggung_jawab', 'LIKE', '%' . $person . '%')
                  ->orWhere('notulis', 'LIKE', '%' . $person . '%')
                  ->orWhere('tim_dokumentasi', 'LIKE', '%' . $person . '%')
                  ->orWhere('owners', 'LIKE', '%' . $person . '%');
                if ($personClean !== '' && $personClean !== $person) {
                    $q->orWhere('pemimpin', 'LIKE', '%' . $personClean . '%')
                      ->orWhere('penanggung_jawab', 'LIKE', '%' . $personClean . '%')
                      ->orWhere('owners', 'LIKE', '%' . $personClean . '%');
                }
                if ($personNip !== '') {
                    $q->orWhere('owners', 'LIKE', '%' . $personNip . '%');
                }
                $q->orWhereHas('penugasans', function ($pq) use ($person, $personNip, $personClean) {
                    $pq->where('peserta', 'LIKE', '%' . $person . '%');
                    if ($personClean !== '' && $personClean !== $person) {
                        $pq->orWhere('peserta', 'LIKE', '%' . $personClean . '%');
                    }
                    if ($personNip !== '') {
                        $pq->orWhere('niplama', $personNip);
                    }
                });
            });
        }

        $tasks = $tasksQuery->get();
        if (!$canMonitorAll) {
            $tasks = $tasks->filter(fn ($t) => $user && $user->canAccessDetailKegiatan($t))->values();
        }

        foreach ($tasks as $task) {
            $rawStartStr = trim((string) ($task->start_date ?? ''));
            $rawEndStr   = trim((string) ($task->date_akhir ?? ''));
            $isInvalidDate = fn ($d) => ($d === '' || str_starts_with($d, '0000-00-00') || str_starts_with($d, '-0001'));

            try {
                if (!$isInvalidDate($rawStartStr)) {
                    $startDate = Carbon::parse($rawStartStr)->format('Y-m-d');
                } elseif (!$isInvalidDate($rawEndStr)) {
                    $startDate = Carbon::parse($rawEndStr)->format('Y-m-d');
                } elseif (!empty($task->created_at)) {
                    $startDate = Carbon::parse($task->created_at)->format('Y-m-d');
                } else {
                    continue;
                }
                $rawEndDate = !$isInvalidDate($rawEndStr) ? Carbon::parse($rawEndStr)->format('Y-m-d') : $startDate;
            } catch (\Throwable $e) {
                continue;
            }
            if ($rawEndDate < $startDate) {
                $rawEndDate = $startDate;
            }
            $diffDays = 1;
            try {
                $diffDays = Carbon::parse($startDate)->diffInDays(Carbon::parse($rawEndDate)) + 1;
            } catch (\Exception $e) {}

            $isManualJadwalPimpinan = ($task->jenis === 'Jadwal Pimpinan') || ($hasJadwalPimpinanCol && !empty($task->is_jadwal_pimpinan));
            $isAgendaKepalaBps = $isKepalaBpsTask($task);
            $isRapat = (strtolower(trim((string) ($task->jenis ?? ''))) === 'rapat');

            // Filter berdasarkan jenis agenda jika dipilih user
            if ($jenisFilter === 'pimpinan' && !$isAgendaKepalaBps) {
                continue;
            } elseif ($jenisFilter === 'rapat' && !$isRapat) {
                continue;
            } elseif ($jenisFilter === 'kegiatan' && ($isRapat || $isManualJadwalPimpinan)) {
                continue;
            } elseif ($jenisFilter === 'sub') {
                continue;
            }

            // PENTING: Proyek tahunan/jangka panjang (mis. 01 Jan 2026 s.d. 31 Des 2026, durasi > 60 hari)
            // TIDAK boleh merentang memenuhi bulan-bulan lain — tampilkan pada tanggal/bulan mulainya saja.
            // Kegiatan/Rapat normal (1–60 hari) tampil utuh sesuai tanggal & bulan pelaksanaannya.
            $displayEndDate = ($diffDays > 60) ? $startDate : $rawEndDate;
            $displayDiffDays = ($diffDays > 60) ? 1 : $diffDays;

            $hasTime = !empty($task->start_jam);
            $startJamStr = $hasTime ? substr((string)$task->start_jam, 0, 5) : null;
            $endJamStr   = !empty($task->end_jam) ? substr((string)$task->end_jam, 0, 5) : ($hasTime ? '16:00' : null);

            if ($hasTime && $displayDiffDays === 1) {
                $fcStart  = $startDate . 'T' . $startJamStr . ':00';
                $fcEnd    = $displayEndDate . 'T' . $endJamStr . ':00';
                $fcAllDay = false;
            } else {
                $fcStart  = $startDate;
                $fcEnd    = Carbon::parse($displayEndDate)->addDay()->format('Y-m-d');
                $fcAllDay = true;
            }

            if ($isManualJadwalPimpinan) {
                $bgColor = '#7c3aed';
                $prefix = '[Agenda Kepala BPS] ';
            } elseif ($isAgendaKepalaBps && $jenisFilter === 'pimpinan') {
                $bgColor = '#7c3aed';
                $prefix = $isRapat ? '[Kepala BPS • Rapat] ' : '[Kepala BPS • Kegiatan] ';
            } elseif ($isRapat) {
                $bgColor = '#6366f1';
                $prefix = '[Rapat] ';
            } else {
                $bgColor = '#0284c7';
                $prefix = '[Kegiatan] ';
            }

            $dibuatOleh = !empty($task->dibuat_oleh)
                ? $task->dibuat_oleh
                : ($task->creator ? $task->creator->nama_lengkap : ($task->penanggung_jawab ?? $task->pemimpin ?? '-'));

            $events[] = [
                'id'              => 'task_' . $task->id,
                'title'           => $prefix . $task->text,
                'start'           => $fcStart,
                'end'             => $fcEnd,
                'allDay'          => $fcAllDay,
                'url'             => $isManualJadwalPimpinan ? '' : url('/daftarkegiatan/' . $task->id),
                'backgroundColor' => $bgColor,
                'borderColor'     => $bgColor,
                'textColor'       => '#ffffff',
                'extendedProps'   => [
                    'task_id'            => $task->id,
                    'raw_title'          => $task->text,
                    'agenda'             => $task->agenda ?: $task->text,
                    'type'               => $isManualJadwalPimpinan ? 'Agenda Kepala BPS' : ($isAgendaKepalaBps ? ('Agenda Kepala BPS (' . ($task->jenis ?: 'Kegiatan') . ')') : ($task->jenis ?: 'Kegiatan')),
                    'is_jadwal_pimpinan' => $isManualJadwalPimpinan,
                    'start_date'         => $startDate,
                    'date_akhir'         => $rawEndDate,
                    'start_jam'          => $startJamStr ?: '08:00',
                    'end_jam'            => $endJamStr ?: '12:00',
                    'pj'                 => $task->penanggung_jawab ?? $task->pemimpin ?? '-',
                    'dibuat_oleh'        => $dibuatOleh,
                    'tim'                => $task->tim ?? '-',
                    'tempat'             => $task->tempat ?? '-',
                    'tanggal_label'      => $startDate === $rawEndDate
                        ? Carbon::parse($startDate)->translatedFormat('d M Y')
                        : (Carbon::parse($startDate)->translatedFormat('d M Y') . ' s.d. ' . Carbon::parse($rawEndDate)->translatedFormat('d M Y')),
                    'jam'                => ($startJamStr ?: '08:00') . ' - ' . ($endJamStr ?: 'Selesai') . ' WITA',
                    'status'             => $task->status ?? 'Terjadwal'
                ]
            ];
        }

        // 2. Fetch Sub-Kegiatans (ikut tampil saat Semua Jenis, Sub Kegiatan, ATAU Khusus Agenda Kepala BPS!)
        if ($jenisFilter !== '' && $jenisFilter !== 'sub' && $jenisFilter !== 'pimpinan') {
            return response()->json($events);
        }

        $subQuery = SubKegiatan::with(['task.penugasans']);

        if (!empty($team)) {
            $subQuery->where('tim', $team);
        }

        if (!empty($person)) {
            $subQuery->where(function($q) use ($person, $personNip, $personClean) {
                $q->where('pj', 'LIKE', '%' . $person . '%')
                  ->orWhere('anggota', 'LIKE', '%' . $person . '%');
                if ($personClean !== '' && $personClean !== $person) {
                    $q->orWhere('pj', 'LIKE', '%' . $personClean . '%')
                      ->orWhere('anggota', 'LIKE', '%' . $personClean . '%');
                }
                if ($personNip !== '') {
                    $q->orWhere('anggota', 'LIKE', '%' . $personNip . '%');
                }
            });
        }

        $subs = $subQuery->get();
        if (!$canMonitorAll) {
            $subs = $subs->filter(function ($sub) use ($user) {
                if (!$user) {
                    return false;
                }
                if ($user->matchesPersonIdentifier($sub->pj ?? null)) {
                    return true;
                }
                $angRaw = is_array($sub->anggota) ? json_encode($sub->anggota) : (string) ($sub->anggota ?? '');
                if ($angRaw !== '') {
                    $low = strtolower($angRaw);
                    $nama = strtolower(trim((string) ($user->nama_lengkap ?? '')));
                    $clean = strtolower(trim(explode(',', (string) ($user->nama_lengkap ?? ''))[0]));
                    $nip = trim((string) ($user->niplama ?? ''));
                    if (($nip !== '' && $nip !== '-' && str_contains($low, strtolower($nip)))
                        || ($nama !== '' && strlen($nama) >= 5 && str_contains($low, $nama))
                        || ($clean !== '' && strlen($clean) >= 5 && str_contains($low, $clean))) {
                        return true;
                    }
                }
                return $sub->task && $user->canAccessDetailKegiatan($sub->task);
            })->values();
        }

        foreach ($subs as $sub) {
            $isSubKepalaBps = $isKepalaBpsSub($sub);
            if ($jenisFilter === 'pimpinan' && !$isSubKepalaBps) {
                continue;
            }

            $rawSubStart = trim((string) ($sub->start_date ?? ''));
            $rawSubEnd   = trim((string) ($sub->end_date ?? ''));
            $isInvalidSub = fn ($d) => ($d === '' || str_starts_with($d, '0000-00-00') || str_starts_with($d, '-0001'));
            try {
                if (!$isInvalidSub($rawSubStart)) {
                    $startDate = Carbon::parse($rawSubStart)->format('Y-m-d');
                } elseif (!$isInvalidSub($rawSubEnd)) {
                    $startDate = Carbon::parse($rawSubEnd)->format('Y-m-d');
                } elseif (!empty($sub->created_at)) {
                    $startDate = Carbon::parse($sub->created_at)->format('Y-m-d');
                } else {
                    continue;
                }
                $rawEnd = !$isInvalidSub($rawSubEnd) ? Carbon::parse($rawSubEnd)->format('Y-m-d') : $startDate;
            } catch (\Throwable $e) {
                continue;
            }
            if ($rawEnd < $startDate) {
                $rawEnd = $startDate;
            }
            $subDiffDays = 1;
            try {
                $subDiffDays = Carbon::parse($startDate)->diffInDays(Carbon::parse($rawEnd)) + 1;
            } catch (\Exception $e) {}

            // Sub kegiatan jangka panjang/tahunan (> 60 hari) hanya tampil di tanggal/bulan mulainya agar tidak memenuhi bulan berikutnya
            $displaySubEnd = ($subDiffDays > 60) ? $startDate : $rawEnd;
            $endDate = Carbon::parse($displaySubEnd)->addDay()->format('Y-m-d');

            $bgColor = ($jenisFilter === 'pimpinan' && $isSubKepalaBps)
                ? '#7c3aed'
                : (($sub->status === 'Selesai') ? '#10b981' : '#f59e0b');
            $subTitlePrefix = ($jenisFilter === 'pimpinan' && $isSubKepalaBps) ? '[Kepala BPS • Sub] ' : '[Sub] ';

            $events[] = [
                'id'              => 'sub_' . $sub->id,
                'title'           => $subTitlePrefix . $sub->nama_sub,
                'start'           => $startDate,
                'end'             => $endDate,
                'allDay'          => true,
                'url'             => url('/sub-kegiatan?task_id=' . $sub->task_id),
                'backgroundColor' => $bgColor,
                'borderColor'     => $bgColor,
                'textColor'       => '#ffffff',
                'extendedProps'   => [
                    'raw_title'   => $sub->nama_sub,
                    'type'        => $isSubKepalaBps ? 'Agenda Kepala BPS (Sub Kegiatan)' : 'Sub Kegiatan',
                    'pj'          => $sub->pj ?? '-',
                    'dibuat_oleh' => $sub->pj ?? '-',
                    'tim'         => $sub->tim ?? '-',
                    'tempat'      => $sub->task ? ($sub->task->tempat ?? '-') : '-',
                    'tanggal_label' => $startDate === $rawEnd
                        ? Carbon::parse($startDate)->translatedFormat('d M Y')
                        : (Carbon::parse($startDate)->translatedFormat('d M Y') . ' s.d. ' . Carbon::parse($rawEnd)->translatedFormat('d M Y')),
                    'jam'         => 'Sepanjang Hari',
                    'status'      => $sub->status,
                    'parent'      => $sub->task ? $sub->task->text : '-'
                ]
            ];
        }

        return response()->json($events);
    }
}