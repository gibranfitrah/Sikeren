<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Task;
use App\penugasan;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KegiatanApiController extends Controller
{
    private function getAuthenticatedUser(Request $request)
    {
        $token = $request->bearerToken() ?: $request->header('X-Token') ?: $request->input('token');
        if ($token) {
            $user = User::where('token_id', $token)->first();
            if ($user) return $user;
        }

        // Fallback to niplama if passed directly
        if ($request->has('niplama')) {
            return User::where('niplama', $request->niplama)->first();
        }

        return User::first(); // Fallback for convenience in dev
    }

    /**
     * Get user activities & meetings
     */
    public function index(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 401);
        }

        $timezone = config('app.timezone', 'Asia/Makassar');
        $today = Carbon::now($timezone)->format('Y-m-d');
        $search = $request->input('search');
        $type = $request->input('type'); // 'all', 'today', 'upcoming', 'rapat', 'kegiatan', 'history'
        $scope = $request->input('scope', 'auto'); // 'my', 'office', 'auto'

        // Sinkronisasi status kegiatan expired maks 1x per 5 menit (hindari full-table UPDATE setiap request)
        if (method_exists(Task::class, 'updateExpiredKegiatanStatus')) {
            Cache::remember('sikeren_expired_tasks_synced_v1', 300, function () {
                Task::updateExpiredKegiatanStatus();
                return true;
            });
        }

        $schemaFlags = Cache::remember('sikeren_kegiatan_schema_flags_v1', 3600, function () {
            return [
                'sub_kegiatans'      => Schema::hasTable('sub_kegiatans'),
                'groups'             => Schema::hasTable('groups'),
                'is_jadwal_pimpinan' => Schema::hasColumn('tasks', 'is_jadwal_pimpinan'),
            ];
        });
        $hasSubTable = !empty($schemaFlags['sub_kegiatans']);
        $hasGroupsTable = !empty($schemaFlags['groups']);
        $hasJadwalPimpinanCol = !empty($schemaFlags['is_jadwal_pimpinan']);

        $nip = trim((string)($user->niplama ?? ''));
        $nipbaru = trim((string)($user->nipbaru ?? ''));
        $nama = trim((string)($user->nama_lengkap ?? ''));
        $cleanName = trim(explode(',', $nama)[0]);
        $username = trim((string)($user->username ?? ''));
        $isAdmin = class_exists(\App\Support\SimpatiRoles::class)
            ? \App\Support\SimpatiRoles::isSuperAdmin($user)
            : (method_exists($user, 'isAdmin') ? $user->isAdmin() : false);
        $isPimpinan = method_exists($user, 'isPimpinan') ? $user->isPimpinan() : false;

        $taskIdsFromPenugasan = DB::table('penugasans')
            ->where(function ($q) use ($nip, $nipbaru, $nama, $cleanName) {
                if (!empty($nip) && $nip !== '-') {
                    $q->where('niplama', $nip)->orWhere('peserta', $nip);
                }
                if (!empty($nipbaru) && $nipbaru !== '-') {
                    $q->orWhere('niplama', $nipbaru)->orWhere('peserta', $nipbaru);
                }
                if (!empty($nama)) {
                    $q->orWhere('peserta', 'LIKE', '%' . $nama . '%');
                }
                if (!empty($cleanName) && $cleanName !== $nama) {
                    $q->orWhere('peserta', 'LIKE', '%' . $cleanName . '%');
                }
            })
            ->pluck('id_kegiatan')
            ->filter()
            ->unique()
            ->toArray();

        // Satu kali query sub_kegiatans untuk allowedTaskIds + peta PJ + anggota tim PJ
        $mySubs = $hasSubTable
            ? DB::table('sub_kegiatans')
                ->select(['task_id', 'pj', 'anggota'])
                ->where(function ($q) use ($nama, $cleanName, $username, $nip, $nipbaru) {
                    if (!empty($nama)) {
                        $q->where('pj', 'LIKE', '%' . $nama . '%')->orWhere('anggota', 'LIKE', '%' . $nama . '%');
                    }
                    if (!empty($cleanName) && $cleanName !== $nama) {
                        $q->orWhere('pj', 'LIKE', '%' . $cleanName . '%')->orWhere('anggota', 'LIKE', '%' . $cleanName . '%');
                    }
                    if (!empty($username)) {
                        $q->orWhere('pj', $username)->orWhere('anggota', 'LIKE', '%' . $username . '%');
                    }
                    if (!empty($nip) && $nip !== '-') {
                        $q->orWhere('anggota', 'LIKE', '%' . $nip . '%');
                    }
                    if (!empty($nipbaru) && $nipbaru !== '-') {
                        $q->orWhere('anggota', 'LIKE', '%' . $nipbaru . '%');
                    }
                })
                ->get()
            : collect();

        $taskIdsFromSub = $mySubs->pluck('task_id')->filter()->unique()->toArray();
        $allowedTaskIds = array_unique(array_merge($taskIdsFromPenugasan, $taskIdsFromSub));

        $userFilter = function ($q) use ($nip, $nipbaru, $nama, $cleanName, $username, $allowedTaskIds) {
            if (!empty($nip) && $nip !== '-') {
                $q->where('owners', 'LIKE', '%' . $nip . '%');
            }
            if (!empty($nipbaru) && $nipbaru !== '-') {
                $q->orWhere('owners', 'LIKE', '%' . $nipbaru . '%');
            }
            if (!empty($nama)) {
                $q->orWhere('owners', 'LIKE', '%' . $nama . '%')
                  ->orWhere('pemimpin', 'LIKE', '%' . $nama . '%')
                  ->orWhere('notulis', 'LIKE', '%' . $nama . '%')
                  ->orWhere('tim_dokumentasi', 'LIKE', '%' . $nama . '%')
                  ->orWhere('penanggung_jawab', 'LIKE', '%' . $nama . '%');
            }
            if (!empty($cleanName) && $cleanName !== $nama) {
                $q->orWhere('owners', 'LIKE', '%' . $cleanName . '%')
                  ->orWhere('pemimpin', 'LIKE', '%' . $cleanName . '%')
                  ->orWhere('notulis', 'LIKE', '%' . $cleanName . '%')
                  ->orWhere('tim_dokumentasi', 'LIKE', '%' . $cleanName . '%')
                  ->orWhere('penanggung_jawab', 'LIKE', '%' . $cleanName . '%');
            }
            if (!empty($username)) {
                $q->orWhere('penanggung_jawab', $username);
            }
            if (!empty($allowedTaskIds)) {
                $q->orWhereIn('id', $allowedTaskIds);
            }
        };

        // Role-Based Access Control (100% sinkron dengan DashboardController Website Dec 8):
        // - super_admin / kepala_bps (Pak Hadi) / madya: melihat seluruh agenda (Kepala BPS, Madya, PJ, Anggota)
        // - pj: melihat jadwal dirinya + kegiatan yang dibuatnya + jadwal anggota/tim di bawah tanggung jawabnya
        // - anggota: HANYA melihat jadwalnya sendiri beserta info PJ yang menunjuknya (ditunjuk_oleh) & pembuat (dibuat_oleh)
        $agendaRole = method_exists($user, 'getAgendaAccessLevel') ? $user->getAgendaAccessLevel() : ($isAdmin ? 'super_admin' : 'anggota');
        $agendaRoleLabel = method_exists($user, 'getAgendaAccessLabel') ? $user->getAgendaAccessLabel() : '';
        $canViewKepalaBps = in_array($agendaRole, ['super_admin', 'kepala_bps', 'madya'], true);

        // Peta PJ penunjuk per task_id untuk Anggota (memakai $mySubs yang sudah dimuat)
        $subPjByTaskId = [];
        $pjMemberNames = [];
        $pjTeams = [];
        foreach ($mySubs as $sk) {
            if (!empty($sk->task_id) && !empty($sk->pj) && empty($subPjByTaskId[(int)$sk->task_id])) {
                $subPjByTaskId[(int)$sk->task_id] = trim((string)$sk->pj);
            }
            if ($agendaRole === 'pj' && !empty($sk->pj) && $nama !== '' && stripos($sk->pj, $nama) !== false && !empty($sk->anggota)) {
                foreach (preg_split('/[,;\n]+/', (string)$sk->anggota) as $mName) {
                    $mClean = trim($mName);
                    if (strlen($mClean) >= 3) {
                        $pjMemberNames[] = $mClean;
                    }
                }
            }
        }
        $pjMemberNames = array_values(array_unique($pjMemberNames));

        if ($agendaRole === 'pj' && !empty($nip) && $hasGroupsTable) {
            $pjTeams = DB::table('groups')->where('niplama', $nip)->pluck('grup')
                ->filter()
                ->map(fn($g) => trim((string)$g))
                ->unique()
                ->values()
                ->all();
        }

        $selectCols = [
            'id', 'text', 'agenda', 'tempat', 'pemimpin', 'notulis', 'tim',
            'penanggung_jawab', 'dibuat_oleh', 'id_user', 'jenis', 'jenis_kegiatan',
            'nomor', 'start_date', 'date_akhir', 'start_jam', 'end_jam',
            'status', 'notulen_selesai', 'progress', 'surat',
        ];
        if ($hasJadwalPimpinanCol) {
            $selectCols[] = 'is_jadwal_pimpinan';
        }

        if ($canViewKepalaBps) {
            // Super Admin, Kepala BPS (Pak Hadi), dan Pegawai Madya melihat seluruh agenda BPS
            $baseQuery = Task::select($selectCols)->with('creator:id,nama_lengkap');
        } elseif ($agendaRole === 'pj') {
            // PJ melihat jadwal dirinya + yang dibuatnya + tim yang diampunya + anggota di bawah tanggung jawabnya
            $baseQuery = Task::select($selectCols)->with('creator:id,nama_lengkap')->where(function ($q) use ($userFilter, $user, $nama, $pjTeams, $pjMemberNames) {
                $q->where($userFilter);
                if (!empty($user->id)) {
                    $q->orWhere('id_user', $user->id);
                }
                if (!empty($nama)) {
                    $q->orWhere('dibuat_oleh', 'LIKE', '%' . $nama . '%');
                }
                foreach ($pjTeams as $pt) {
                    if ($pt !== '') {
                        $q->orWhere('tim', 'LIKE', '%' . $pt . '%');
                    }
                }
                foreach ($pjMemberNames as $mName) {
                    $q->orWhere('owners', 'LIKE', '%' . $mName . '%')
                      ->orWhere('penanggung_jawab', 'LIKE', '%' . $mName . '%')
                      ->orWhere('pemimpin', 'LIKE', '%' . $mName . '%')
                      ->orWhere('notulis', 'LIKE', '%' . $mName . '%');
                }
            });
            // Non-Pimpinan tidak boleh melihat Jadwal Pimpinan
            $baseQuery->where(function ($q) use ($hasJadwalPimpinanCol) {
                $q->whereNull('jenis')->orWhere('jenis', '!=', 'Jadwal Pimpinan');
                if ($hasJadwalPimpinanCol) {
                    $q->where(function ($sub) {
                        $sub->whereNull('is_jadwal_pimpinan')->orWhere('is_jadwal_pimpinan', 0);
                    });
                }
            });
        } else {
            // Anggota: HANYA jadwalnya sendiri (tanpa Jadwal Pimpinan)
            $baseQuery = Task::select($selectCols)->with('creator:id,nama_lengkap')->where($userFilter);
            $baseQuery->where(function ($q) use ($hasJadwalPimpinanCol) {
                $q->whereNull('jenis')->orWhere('jenis', '!=', 'Jadwal Pimpinan');
                if ($hasJadwalPimpinanCol) {
                    $q->where(function ($sub) {
                        $sub->whereNull('is_jadwal_pimpinan')->orWhere('is_jadwal_pimpinan', 0);
                    });
                }
            });
        }

        // Kegiatan PST hanya ditampilkan untuk hari ini saja (tidak membanjiri daftar dengan jadwal PST tanggal lain)
        $baseQuery->where(function ($q) use ($today) {
            $q->where(function ($nonPst) {
                $nonPst->where(function ($jq) {
                    $jq->whereNull('jenis_kegiatan')
                       ->orWhere('jenis_kegiatan', 'not like', '%Pelayanan Statistik Terpadu%');
                })
                ->where('text', 'not like', '%Pelayanan Statistik Terpadu%')
                ->where('text', 'not like', '%Petugas PST%')
                ->where('text', 'not like', '%Jadwal PST%');
            })
            ->orWhere('start_date', $today);
        });

        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('text', 'like', "%{$search}%")
                  ->orWhere('agenda', 'like', "%{$search}%")
                  ->orWhere('tempat', 'like', "%{$search}%");
            });
        }

        // Cukup 1x query DB (tidak double-query clone + get) — hitung statistik & filter tab di memori
        $allTasks = $baseQuery->orderBy('start_date', 'desc')
                              ->orderBy('id', 'desc')
                              ->get();

        $totalToday = $allTasks->filter(function ($t) use ($today) {
            return !empty($t->start_date) && $t->start_date <= $today && ($t->date_akhir ? $t->date_akhir >= $today : $t->start_date === $today);
        })->count();

        $totalUpcoming = $allTasks->filter(function ($t) use ($today) {
            return !empty($t->start_date) && $t->start_date > $today;
        })->count();

        $totalRapat = $allTasks->filter(fn($t) => strtolower((string)($t->jenis ?? '')) === 'rapat')->count();
        $totalKegiatan = $allTasks->filter(fn($t) => strtolower((string)($t->jenis ?? '')) !== 'rapat')->count();

        // Filter tab di memori (0 query DB tambahan!)
        $filteredTasks = $allTasks;
        if ($type === 'today') {
            $filteredTasks = $allTasks->filter(function ($t) use ($today) {
                return !empty($t->start_date) && $t->start_date <= $today && ($t->date_akhir ? $t->date_akhir >= $today : $t->start_date === $today);
            });
        } elseif ($type === 'upcoming') {
            $filteredTasks = $allTasks->filter(fn($t) => !empty($t->start_date) && $t->start_date > $today);
        } elseif ($type === 'history') {
            $filteredTasks = $allTasks->filter(function ($t) use ($today) {
                return strtolower((string)($t->status ?? '')) === 'selesai'
                    || (int)($t->notulen_selesai ?? 0) === 1
                    || (int)($t->progress ?? 0) >= 100
                    || (!empty($t->date_akhir) && $t->date_akhir < $today)
                    || (empty($t->date_akhir) && !empty($t->start_date) && $t->start_date < $today);
            });
        } elseif ($type === 'rapat') {
            $filteredTasks = $allTasks->filter(fn($t) => strtolower((string)($t->jenis ?? '')) === 'rapat');
        } elseif ($type === 'kegiatan') {
            $filteredTasks = $allTasks->filter(fn($t) => strtolower((string)($t->jenis ?? '')) !== 'rapat');
        }

        // Batasi maksimal 200 item terbaru di daftar agar respons ringan & cepat di HP
        $tasks = $filteredTasks->take(200)->values();

        // Format tasks (tanpa blob notulen besar di list; notulen lengkap dimuat di /kegiatan/{id})
        $formatted = $tasks->map(function ($t) use ($today, $subPjByTaskId, $hasJadwalPimpinanCol) {
            $startDate = !empty($t->start_date) ? Carbon::parse($t->start_date) : Carbon::now();

            $isToday = (!empty($t->start_date) && $t->start_date <= $today && ($t->date_akhir ? $t->date_akhir >= $today : $t->start_date === $today));
            $isUpcoming = (!empty($t->start_date) && $t->start_date > $today);
            $isJadwalPimpinan = (strtolower(trim((string)($t->jenis ?? ''))) === 'jadwal pimpinan')
                || ($hasJadwalPimpinanCol && !empty($t->is_jadwal_pimpinan));

            $dibuatOleh = !empty($t->dibuat_oleh)
                ? trim((string)$t->dibuat_oleh)
                : ($t->creator ? $t->creator->nama_lengkap : ($t->penanggung_jawab ?: ($t->pemimpin ?: '-')));

            $ditunjukOleh = $subPjByTaskId[(int)$t->id]
                ?? (!empty($t->penanggung_jawab) ? trim((string)$t->penanggung_jawab)
                : (!empty($t->pemimpin) ? trim((string)$t->pemimpin) : $dibuatOleh));

            return [
                'id'                 => $t->id,
                'judul'              => $t->text ?: 'Kegiatan BPS',
                'agenda'             => $t->agenda ?: '-',
                'tempat'             => $t->tempat ?: 'Kantor BPS Sultra',
                'pemimpin'           => $t->penanggung_jawab ?: ($t->pemimpin ?: '-'),
                'notulis'            => $t->notulis ?: '-',
                'tim'                => $t->tim ?: '-',
                'ditunjuk_oleh'      => $ditunjukOleh ?: '-',
                'dibuat_oleh'        => $dibuatOleh ?: '-',
                'is_jadwal_pimpinan' => $isJadwalPimpinan,
                'jenis'              => $isJadwalPimpinan ? 'Jadwal Pimpinan' : ($t->jenis ?: 'Kegiatan'),
                'nomor'              => $t->nomor,
                'start_date'         => $t->start_date,
                'date_akhir'         => $t->date_akhir ?: $t->start_date,
                'start_jam'          => (!empty($t->start_jam) && !in_array(trim($t->start_jam), ['00:00', '00:00:00'], true)) ? substr($t->start_jam, 0, 5) : '08:00',
                'end_jam'            => (!empty($t->end_jam) && !in_array(trim($t->end_jam), ['00:00', '00:00:00'], true)) ? substr($t->end_jam, 0, 5) : 'Selesai',
                'jam_display'        => ((!empty($t->start_jam) && !in_array(trim($t->start_jam), ['00:00', '00:00:00'], true)) ? substr($t->start_jam, 0, 5) : '08:00') . ' - ' . ((!empty($t->end_jam) && !in_array(trim($t->end_jam), ['00:00', '00:00:00'], true)) ? substr($t->end_jam, 0, 5) : 'Selesai'),
                'tanggal_display'    => $startDate->translatedFormat('d M Y'),
                'hari'               => $startDate->translatedFormat('l'),
                'status'             => $t->status ?: ($isToday ? 'Hari Ini' : ($isUpcoming ? 'Mendatang' : 'Selesai')),
                'is_today'           => $isToday,
                'is_upcoming'        => $isUpcoming,
                'notulen'            => null,
                'surat'              => $t->surat,
            ];
        });

        return response()->json([
            'success'           => true,
            'agenda_role'       => $agendaRole,
            'agenda_role_label' => $agendaRoleLabel,
            'stats'             => [
                'total_all'      => $allTasks->count(),
                'total_today'    => $totalToday,
                'total_upcoming' => $totalUpcoming,
                'total_rapat'    => $totalRapat,
                'total_kegiatan' => $totalKegiatan
            ],
            'data'              => $formatted
        ]);
    }

    /**
     * Get detail of a specific activity (dengan validasi Role Access persis website)
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthenticatedUser($request);
        $task = Task::with('creator')->findOrFail($id);

        if ($user && method_exists($user, 'canAccessDetailKegiatan') && !$user->canAccessDetailKegiatan($task)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses untuk rapat/kegiatan ini.'
            ], 403);
        }

        // Fetch participants beserta status kehadiran & waktu hadirnya dari penugasans
        $penugasanRows = penugasan::where('id_kegiatan', $id)->get();
        $participantNips = $penugasanRows->pluck('niplama')->filter()->toArray();
        if (!empty($task->owners)) {
            $ownerNips = is_array($task->owners)
                ? array_map(fn($v) => trim((string)$v), $task->owners)
                : array_map('trim', explode(',', (string)$task->owners));
            $participantNips = array_unique(array_merge($participantNips, array_filter($ownerNips)));
        }

        $usersByNip = !empty($participantNips)
            ? User::whereIn('niplama', $participantNips)->get()->keyBy('niplama')
            : collect();

        $formatWaktu = function ($pr) {
            $raw = trim((string)($pr->waktu_kehadiran ?? ''));
            if ($raw !== '' && !str_starts_with($raw, '0000-00-00') && !str_starts_with($raw, '-0001')) {
                if (preg_match('/^\d{1,2}:\d{2}/', $raw)) {
                    return str_contains(strtoupper($raw), 'WITA') ? $raw : ($raw . ' WITA');
                }
                try {
                    return Carbon::parse($raw, config('app.timezone', 'Asia/Makassar'))->format('H:i') . ' WITA';
                } catch (\Throwable $e) {
                    return $raw;
                }
            }
            $upd = trim((string)($pr->updated_at ?? ''));
            if ($upd !== '' && !str_starts_with($upd, '0000-00-00') && !str_starts_with($upd, '-0001')) {
                try {
                    return Carbon::parse($upd, config('app.timezone', 'Asia/Makassar'))->format('H:i') . ' WITA';
                } catch (\Throwable $e) {}
            }
            return null;
        };

        $participants = [];
        $seenKeys = [];
        foreach ($penugasanRows as $pr) {
            $uObj = $pr->niplama ? $usersByNip->get($pr->niplama) : null;
            $pNama = ($uObj && !empty($uObj->nama_lengkap)) ? $uObj->nama_lengkap : ($pr->peserta ?: 'Pegawai');
            $pNip  = $pr->niplama ?: ($uObj ? $uObj->niplama : '');
            $dedup = strtolower($pNip ?: $pNama);
            if (isset($seenKeys[$dedup])) continue;
            $seenKeys[$dedup] = true;

            $participants[] = [
                'id'               => $uObj ? $uObj->id : $pr->id,
                'nama_lengkap'     => $pNama,
                'niplama'          => $pNip,
                'foto'             => ($uObj && $uObj->foto) ? url('storage/foto/' . $uObj->foto) : null,
                'status_kehadiran' => $pr->status_kehadiran ?: 'Terdaftar',
                'waktu_kehadiran'  => $formatWaktu($pr),
                'keterangan'       => $pr->keterangan ?: null,
            ];
        }
        foreach ($usersByNip as $nipKey => $uObj) {
            $dedup = strtolower($nipKey ?: $uObj->nama_lengkap);
            if (isset($seenKeys[$dedup])) continue;
            $seenKeys[$dedup] = true;
            $participants[] = [
                'id'               => $uObj->id,
                'nama_lengkap'     => $uObj->nama_lengkap,
                'niplama'          => $uObj->niplama,
                'foto'             => $uObj->foto ? url('storage/foto/' . $uObj->foto) : null,
                'status_kehadiran' => 'Terdaftar',
                'waktu_kehadiran'  => null,
                'keterangan'       => null,
            ];
        }

        // Fetch Sub-Kegiatan milik task ini
        $subKegiatans = [];
        $completedSub = 0;
        if (DB::getSchemaBuilder()->hasTable('sub_kegiatans')) {
            $subs = \App\SubKegiatan::where('task_id', $task->id)->orderBy('end_date', 'asc')->get();
            foreach ($subs as $sub) {
                $prog = (int)($sub->progress ?? 0);
                if ($prog >= 100 || strtolower($sub->status ?? '') === 'selesai') {
                    $completedSub++;
                }
                $subKegiatans[] = [
                    'id'            => $sub->id,
                    'task_id'       => $sub->task_id,
                    'nama_sub'      => $sub->nama_sub ?: ($sub->nama ?? 'Sub Kegiatan'),
                    'nama_kegiatan' => $task->text,
                    'tim'           => $sub->tim ?: ($task->tim ?: '-'),
                    'pj'            => $sub->pj ?: '-',
                    'anggota'       => $sub->anggota ?: '-',
                    'end_date'      => $sub->end_date ? Carbon::parse($sub->end_date)->translatedFormat('d M Y') : '-',
                    'progress'      => $prog,
                    'status'        => $sub->status ?: 'Berjalan',
                ];
            }
        }

        $totalSub = count($subKegiatans);
        $overallProgress = $totalSub > 0
            ? (int) round(array_sum(array_column($subKegiatans, 'progress')) / $totalSub)
            : (int)($task->progress ?? (strtolower($task->status ?? '') === 'selesai' ? 100 : 0));

        $startDateObj = $task->start_date ? Carbon::parse($task->start_date) : Carbon::now();
        $endDateObj   = $task->date_akhir ? Carbon::parse($task->date_akhir) : $startDateObj;
        $durasiHari   = max(1, $startDateObj->diffInDays($endDateObj) + 1);

        $dibuatOleh = !empty($task->dibuat_oleh)
            ? trim((string)$task->dibuat_oleh)
            : ($task->creator ? $task->creator->nama_lengkap : ($task->penanggung_jawab ?: ($task->pemimpin ?: '-')));
        $ditunjukOleh = !empty($task->penanggung_jawab)
            ? trim((string)$task->penanggung_jawab)
            : (!empty($task->pemimpin) ? trim((string)$task->pemimpin) : $dibuatOleh);

        // Cek status kehadiran user login pada kegiatan ini
        $myAttendance = 'Belum Hadir';
        $myAttendanceTime = null;
        if ($user) {
            $myP = $penugasanRows->first(function ($pr) use ($user) {
                return (!empty($user->niplama) && $pr->niplama === $user->niplama)
                    || (!empty($user->nama_lengkap) && stripos($pr->peserta ?? '', $user->nama_lengkap) !== false);
            });
            if ($myP) {
                $myAttendance = $myP->status_kehadiran ?: 'Terdaftar';
                $myAttendanceTime = $formatWaktu($myP);
            }
        }

        $canApprove = $user && method_exists($user, 'canApproveTask')
            ? $user->canApproveTask($task)
            : ($user && ($user->isAdmin() || $user->isKetuaTimOrPj()));
        $setujuVal = (int)($task->setuju_rapat ?? 0);
        $stLower = strtolower(trim((string)($task->status ?? '')));
        $needsApproval = $canApprove && $setujuVal === 0 && !in_array($stLower, ['disetujui', 'selesai', 'ditolak', 'dibatalkan'], true);

        return response()->json([
            'success' => true,
            'data'    => [
                'id'                 => $task->id,
                'judul'              => $task->text,
                'agenda'             => $task->agenda ?: '-',
                'tempat'             => $task->tempat ?: 'Kantor BPS Sultra',
                'pemimpin'           => $task->penanggung_jawab ?: ($task->pemimpin ?: '-'),
                'notulis'            => $task->notulis ?: '-',
                'tim_dokumentasi'    => $task->tim_dokumentasi ?: '-',
                'tim'                => $task->tim ?: '-',
                'ditunjuk_oleh'      => $ditunjukOleh ?: '-',
                'dibuat_oleh'        => $dibuatOleh ?: '-',
                'jenis'              => $task->jenis ?: 'Kegiatan',
                'nomor'              => $task->nomor,
                'status'             => $task->status ?: 'Berjalan',
                'alasan_status'      => $task->alasan_status ?: null,
                'start_date'         => $task->start_date,
                'date_akhir'         => $task->date_akhir ?: $task->start_date,
                'start_formatted'    => $startDateObj->translatedFormat('d F Y'),
                'end_formatted'      => $endDateObj->translatedFormat('d F Y'),
                'durasi_hari'        => $durasiHari,
                'start_jam'          => (!empty($task->start_jam) && !in_array(trim($task->start_jam), ['00:00', '00:00:00'], true)) ? substr($task->start_jam, 0, 5) : '08:00',
                'end_jam'            => (!empty($task->end_jam) && !in_array(trim($task->end_jam), ['00:00', '00:00:00'], true)) ? substr($task->end_jam, 0, 5) : 'Selesai',
                'progress'           => $overallProgress,
                'completed_sub'      => $completedSub,
                'total_sub'          => $totalSub,
                'notulen'            => $task->notulen ? strip_tags((string)$task->notulen) : null,
                'surat'              => $task->surat,
                'surat_url'          => $task->surat ? url('storage/surat/' . $task->surat) : null,
                'pdf_url'            => url('/employee/pdf_kegiatan/' . $task->id),
                'my_attendance'      => $myAttendance,
                'my_attendance_time' => $myAttendanceTime,
                'can_approve'        => $needsApproval,
                'participants'       => $participants,
                'sub_kegiatans'      => $subKegiatans,
            ]
        ]);
    }

    /**
     * Daily Dashboard Summary
     */
    public function dailySummary(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 401);
        }

        $today = Carbon::now('Asia/Singapore')->format('Y-m-d');
        $nip = $user->niplama;
        $nama = $user->nama_lengkap;

        $taskIdsFromPenugasan = DB::table('penugasans')
            ->where('niplama', $nip)
            ->orWhere('peserta', $nip)
            ->orWhere('peserta', 'LIKE', '%' . $nama . '%')
            ->pluck('id_kegiatan')
            ->filter()
            ->unique()
            ->toArray();

        // Today's activities
        $todayTasksQuery = Task::where(function ($q) use ($nip, $nama, $taskIdsFromPenugasan) {
            $q->where('owners', 'LIKE', '%' . $nip . '%')
              ->orWhere('owners', 'LIKE', '%' . $nama . '%')
              ->orWhere('pemimpin', 'LIKE', '%' . $nama . '%')
              ->orWhere('notulis', 'LIKE', '%' . $nama . '%');

            if (!empty($taskIdsFromPenugasan)) {
                $q->orWhereIn('id', $taskIdsFromPenugasan);
            }
        })
        ->where('start_date', '<=', $today)
        ->where(function($q) use ($today) {
            $q->where('date_akhir', '>=', $today)
              ->orWhereNull('date_akhir');
        });

        $todayTasks = $todayTasksQuery->orderBy('start_jam', 'asc')->get();

        // If no user activities today, fetch today's office activities
        if ($todayTasks->isEmpty()) {
            $todayTasks = Task::where('start_date', '<=', $today)
                ->where(function($q) use ($today) {
                    $q->where('date_akhir', '>=', $today)
                      ->orWhereNull('date_akhir');
                })
                ->orderBy('start_jam', 'asc')
                ->get();
        }

        // Presensi status today
        $presensiToday = DB::table('presensis')
            ->where('niplama', $user->niplama)
            ->whereDate('created_at', $today)
            ->orderBy('created_at', 'asc')
            ->get();

        $latestPresensi = $presensiToday->last();

        $statusLabels = [
            1 => 'Masuk',
            2 => 'Keluar Pribadi',
            3 => 'Kembali',
            4 => 'Pulang',
            5 => 'Keluar Dinas',
            6 => 'Cuti',
            7 => 'Tugas Luar',
        ];

        $currentPresensiStatus = $latestPresensi 
            ? ($statusLabels[$latestPresensi->status] ?? 'Tercatat')
            : 'Belum Hadir';

        $checkInTime = null;
        $firstMasuk = $presensiToday->firstWhere('status', 1);
        if ($firstMasuk) {
            $checkInTime = Carbon::parse($firstMasuk->created_at)->format('H:i');
        }

        // Unread notifications
        $unreadNotifCount = DB::table('notifications')
            ->where('niplama', $user->niplama)
            ->where('is_read', 0)
            ->count();

        // Jadwal Petugas PST Hari Ini
        $hasJadwalPsts = \Illuminate\Support\Facades\Schema::hasTable('jadwal_psts');
        $todayPst = $hasJadwalPsts
            ? \App\JadwalPst::where('tanggal', $today)
                ->orderBy('sesi')
                ->get()
                ->map(function ($item) {
                    return [
                        'id'               => $item->id,
                        'sesi'             => $item->sesi,
                        'sesi_label'       => $item->sesi_label,
                        'jam'              => "{$item->jam_mulai} - {$item->jam_selesai}",
                        'nama_petugas'     => $item->nama_petugas,
                        'status_kehadiran' => $item->status_kehadiran,
                        'status_tukar'     => $item->status_tukar,
                        'pengganti_nama'   => $item->pengganti_nama,
                        'display_nama'     => !empty($item->pengganti_nama) 
                                              ? "{$item->pengganti_nama} (Gantikan {$item->nama_petugas})" 
                                              : $item->nama_petugas
                    ];
                })
            : collect();

        // Cek apakah user bertugas PST hari ini
        $myPst = $hasJadwalPsts
            ? \App\JadwalPst::where('tanggal', $today)
                ->where(function ($q) use ($user) {
                    $q->where('niplama', $user->niplama)
                      ->orWhere('pengganti_niplama', $user->niplama);
                })
                ->first()
            : null;

        $myPstData = null;
        if ($myPst) {
            $myPstData = [
                'id'                 => $myPst->id,
                'sesi'               => $myPst->sesi,
                'sesi_label'         => $myPst->sesi_label,
                'jam'                => "{$myPst->jam_mulai} - {$myPst->jam_selesai} WITA",
                'status_kehadiran'   => $myPst->status_kehadiran,
                'status_tukar'       => $myPst->status_tukar,
                'can_report_absence' => ($myPst->status_kehadiran !== 'Berhalangan' && $myPst->status_kehadiran !== 'Digantikan')
            ];
        }

        $rapatList = $todayTasks->filter(function ($t) {
            return $t->jenis === 'Rapat' || stripos($t->text, 'rapat') !== false;
        })->values();

        return response()->json([
            'success' => true,
            'today_date' => Carbon::now('Asia/Singapore')->translatedFormat('l, d F Y'),
            'is_pimpinan' => $user->isPimpinan(),
            'is_admin_pst' => $user->isAdminPst(),
            'presensi' => [
                'current_status' => $currentPresensiStatus,
                'has_checked_in' => $firstMasuk ? true : false,
                'check_in_time'  => $checkInTime,
                'latest_time'    => $latestPresensi ? Carbon::parse($latestPresensi->created_at)->format('H:i') : null,
                'total_logs'     => $presensiToday->count(),
            ],
            'unread_notifications' => $unreadNotifCount,
            'kegiatan_today_count' => $todayTasks->count(),
            'kegiatan_today'       => $todayTasks->map(function ($t) {
                return [
                    'id'          => $t->id,
                    'judul'       => $t->text,
                    'agenda'      => $t->agenda,
                    'tempat'      => $t->tempat,
                    'jenis'       => $t->jenis,
                    'pemimpin'    => $t->pemimpin,
                    'start_jam'   => $t->start_jam ? substr($t->start_jam, 0, 5) : '08:00',
                    'end_jam'     => $t->end_jam ? substr($t->end_jam, 0, 5) : 'Selesai',
                ];
            }),
            'rapat_today'          => $rapatList->map(function ($t) {
                return [
                    'id'          => $t->id,
                    'judul'       => $t->text,
                    'agenda'      => $t->agenda,
                    'tempat'      => $t->tempat,
                    'jenis'       => 'Rapat',
                    'pemimpin'    => $t->pemimpin,
                    'start_jam'   => $t->start_jam ? substr($t->start_jam, 0, 5) : '08:00',
                    'end_jam'     => $t->end_jam ? substr($t->end_jam, 0, 5) : 'Selesai',
                ];
            }),
            'pst_today'            => $todayPst,
            'my_pst_today'         => $myPstData,
        ]);
    }
}
