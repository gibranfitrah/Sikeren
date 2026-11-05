<?php
  
namespace App\Http\Controllers;
  
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Task;
use App\SubKegiatan;
use App\penugasan;
use App\User;
use App\Venue;
use App\RoomBooking;
use Auth; 
use DB;

class DashboardController extends Controller
{
    public function index()
    {
        Carbon::setWeekStartsAt(Carbon::SUNDAY);
        Carbon::setWeekEndsAt(Carbon::SATURDAY);

        $today = Carbon::now()->format('Y-m-d');
        $user  = Auth::user();
        $nip   = $user->niplama ?? '';
        $nama  = $user->nama_lengkap ?? '';
        $username = $user->username ?? '';

        // 1. Task IDs from penugasan
        $taskIdsFromPenugasan = penugasan::where('niplama', $nip)
            ->orWhere('peserta', $nip)
            ->orWhere('peserta', 'LIKE', '%' . $nama . '%')
            ->pluck('id_kegiatan')
            ->filter()
            ->unique()
            ->toArray();

        // 2. Base query for all user's activities
        $userTaskQuery = function() use ($nip, $nama, $username, $taskIdsFromPenugasan) {
            return Task::with('subKegiatans')->where(function ($q) use ($nip, $nama, $username, $taskIdsFromPenugasan) {
                $q->where('owners', 'LIKE', '%' . $nip . '%')
                  ->orWhere('owners', 'LIKE', '%' . $nama . '%')
                  ->orWhere('pemimpin', 'LIKE', '%' . $nama . '%')
                  ->orWhere('notulis', 'LIKE', '%' . $nama . '%')
                  ->orWhere('tim_dokumentasi', 'LIKE', '%' . $nama . '%')
                  ->orWhere('penanggung_jawab', 'LIKE', '%' . $nama . '%')
                  ->orWhere('penanggung_jawab', $username);

                if (!empty($taskIdsFromPenugasan)) {
                    $q->orWhereIn('id', $taskIdsFromPenugasan);
                }
            });
        };

        // Sinkronisasi status kegiatan yang sudah lewat tanggal menjadi Selesai
        Task::updateExpiredKegiatanStatus();

        // All activities (Rapat + Kegiatan)
        $allTasks = Task::with('subKegiatans')->orderBy('start_date', 'desc')->get();
        $kegiatansSaya = $userTaskQuery()->orderBy('start_date', 'desc')->get();

        // Sub kegiatans involving user
        $subKegiatansSaya = SubKegiatan::with('task')->where(function($q) use ($nama, $username, $nip) {
            $q->where('pj', 'LIKE', '%' . $nama . '%')
              ->orWhere('pj', $username)
              ->orWhere('anggota', 'LIKE', '%' . $nama . '%')
              ->orWhere('anggota', 'LIKE', '%' . $username . '%')
              ->orWhere('anggota', 'LIKE', '%' . $nip . '%');
        })->orderBy('end_date', 'asc')->get();

        // Kegiatan Belum & Selesai
        // Jika akun Administrator: tampilkan statistik akumulasi seluruh kegiatan di kantor BPS
        // Jika akun Pegawai biasa: tampilkan statistik penugasan personal pegawai tersebut
        if ($user->isAdmin()) {
            $kegiatan_belum = Task::where(function($q) {
                    $q->where('status', '!=', 'Selesai')
                      ->orWhereNull('status');
                })
                ->where(function($q) {
                    $q->where('notulen_selesai', '!=', 1)
                      ->orWhereNull('notulen_selesai');
                })
                ->orderBy('start_date', 'ASC')
                ->get();

            $kegiatan_selesai = Task::where(function($q) {
                    $q->where('status', 'Selesai')
                      ->orWhere('notulen_selesai', 1);
                })
                ->orderBy('start_date', 'ASC')
                ->get();
        } else {
            $kegiatan_belum = $userTaskQuery()
                ->where(function($q) {
                    $q->where('status', '!=', 'Selesai')
                      ->orWhereNull('status');
                })
                ->where(function($q) {
                    $q->where('notulen_selesai', '!=', 1)
                      ->orWhereNull('notulen_selesai');
                })
                ->orderBy('start_date', 'ASC')
                ->get();

            $kegiatan_selesai = $userTaskQuery()
                ->where(function($q) {
                    $q->where('status', 'Selesai')
                      ->orWhere('notulen_selesai', 1);
                })
                ->orderBy('start_date', 'ASC')
                ->get();
        }

        $startOfWeek = Carbon::now()->startOfWeek()->format('Y-m-d');
        $endOfWeek   = Carbon::now()->endOfWeek()->format('Y-m-d');

        $kegiatan_mingguan = $userTaskQuery()
            ->where(function($q) use ($startOfWeek, $endOfWeek) {
                $q->whereBetween('start_date', [$startOfWeek, $endOfWeek])
                  ->orWhereBetween('date_akhir', [$startOfWeek, $endOfWeek]);
            })
            ->orderBy('start_date', 'ASC')
            ->get();

        $jumlah_kegiatan         = count($allTasks);
        $jumlah_kegiatan_saya    = count($kegiatansSaya);
        $jumlah_kegiatan_belum   = count($kegiatan_belum);
        $jumlah_kegiatan_selesai = count($kegiatan_selesai);
        $jumlah_sub_kegiatan     = SubKegiatan::count();

        // Monthly chart data
        $users = Task::select('id', 'start_date')
            ->get()
            ->groupBy(function($date) {
                return Carbon::parse($date->start_date)->format('m');
            });

        $usermcount = [];
        $userArr    = [];

        foreach ($users as $key => $value) {
            $usermcount[(int)$key] = count($value);
        }

        for ($i = 1; $i <= 12; $i++) {
            $userArr[$i] = !empty($usermcount[$i]) ? $usermcount[$i] : 0;
        }

        // Generate JSON Events for Dashboard Interactive Calendar
        $calendarEvents = [];
        foreach ($allTasks as $task) {
            $sDate = $task->start_date ?: $today;
            $eDate = $task->date_akhir ? Carbon::parse($task->date_akhir)->addDay()->format('Y-m-d') : $sDate;
            $isRapat = ($task->jenis === 'Rapat');

            $diffDays = 1;
            if ($task->start_date && $task->date_akhir) {
                try {
                    $diffDays = Carbon::parse($task->start_date)->diffInDays(Carbon::parse($task->date_akhir)) + 1;
                } catch (\Exception $e) {}
            }
            $isTahunan = (!$isRapat && $diffDays > 35);

            $calendarEvents[] = [
                'id'    => 'task_' . $task->id,
                'title' => ($isRapat ? '[Rapat] ' : '[Kegiatan] ') . $task->text,
                'start' => $sDate . ($task->start_jam ? 'T' . $task->start_jam : ''),
                'end'   => $eDate . ($task->end_jam ? 'T' . $task->end_jam : ''),
                'url'   => url('/daftarkegiatan/' . $task->id),
                'backgroundColor' => $isRapat ? '#6366f1' : ($isTahunan ? '#38bdf8' : '#0284c7'),
                'borderColor'     => $isRapat ? '#4f46e5' : ($isTahunan ? '#0284c7' : '#0369a1'),
                'textColor'       => '#ffffff',
                'extendedProps'   => [
                    'raw_title'       => $task->text,
                    'jenis'           => $isRapat ? 'Rapat' : 'Kegiatan',
                    'is_tahunan'      => $isTahunan,
                    'agenda'          => $task->agenda ?? $task->perihal ?? $task->text,
                    'start_formatted' => $task->start_date ? Carbon::parse($task->start_date)->translatedFormat('d M Y') : '-',
                    'end_formatted'   => $task->date_akhir ? Carbon::parse($task->date_akhir)->translatedFormat('d M Y') : '-',
                    'jam'             => ($task->start_jam ? substr($task->start_jam, 0, 5) : '08:00') . ' - ' . ($task->end_jam ? substr($task->end_jam, 0, 5) : 'Selesai'),
                    'tim'             => $task->tim ?? '-',
                    'pj'              => $task->penanggung_jawab ?? $task->pemimpin ?? '-',
                    'tempat'          => $task->tempat ?? '-',
                    'status'          => $task->status ?? 'Terjadwal'
                ]
            ];
        }

        // Generate Structured Data for Interactive Gantt Chart Navigation
        $ganttDays = [];
        $startDate = Carbon::today()->subDays(7);
        $endDate = Carbon::today()->addDays(21);
        $todayStr = Carbon::today()->format('Y-m-d');
        $todayGanttIndex = 7;

        $curr = $startDate->copy();
        $gIdx = 0;
        while ($curr->lte($endDate)) {
            $dayStr = $curr->format('Y-m-d');
            $isToday = ($dayStr === $todayStr);
            if ($isToday) {
                $todayGanttIndex = $gIdx;
            }
            $isWeekend = $curr->isWeekend();

            // Find all tasks touching this day
            $tasksOnDay = $allTasks->filter(function($t) use ($dayStr) {
                $tStart = $t->start_date ?: '';
                $tEnd = $t->date_akhir ?: $tStart;
                return ($dayStr >= $tStart && $dayStr <= $tEnd);
            });

            $rapatList = [];
            $kegiatanList = [];
            $proyekTahunanList = [];

            foreach ($tasksOnDay as $t) {
                $isRapat = ($t->jenis === 'Rapat');
                $diffDays = 1;
                if ($t->start_date && $t->date_akhir) {
                    try {
                        $diffDays = Carbon::parse($t->start_date)->diffInDays(Carbon::parse($t->date_akhir)) + 1;
                    } catch (\Exception $e) {}
                }
                $isTahunan = (!$isRapat && $diffDays > 35);

                $item = [
                    'id'        => $t->id,
                    'text'      => $t->text,
                    'jenis'     => $t->jenis,
                    'is_rapat'  => $isRapat,
                    'start_jam' => $t->start_jam ? substr($t->start_jam, 0, 5) : '08:30',
                    'end_jam'   => $t->end_jam ? substr($t->end_jam, 0, 5) : 'Selesai',
                    'tim'       => $t->tim ?? '-',
                    'pj'        => $t->penanggung_jawab ?? $t->pemimpin ?? '-',
                    'tempat'    => $t->tempat ?? '-',
                    'status'    => $t->status ?? 'Terjadwal',
                    'url'       => url('/daftarkegiatan/' . $t->id)
                ];

                if ($isRapat) {
                    $rapatList[] = $item;
                } elseif ($isTahunan) {
                    $proyekTahunanList[] = $item;
                } else {
                    $kegiatanList[] = $item;
                }
            }

            // Agendas that take specific daily time
            $activeAgendas = array_merge($rapatList, $kegiatanList);
            usort($activeAgendas, function($a, $b) {
                return strcmp($a['start_jam'], $b['start_jam']);
            });

            // Aturan Jam Kerja BPS:
            // Senin - Kamis: 07:30 - 16:00 WITA (510 menit / 8.5 jam)
            // Khusus Jumat: 07:30 - 16:30 WITA (540 menit / 9.0 jam)
            $isFriday = ($curr->dayOfWeek === Carbon::FRIDAY);
            $workStartM = 450; // 07:30
            if ($isFriday) {
                $workEndM = 990; // 16:30
                $workEndStr = '16:30';
                $workDurationM = 540; // 9 jam
                $workHoursLabel = '07:30 - 16:30 WITA';
                $rulerTicks = [
                    ['time' => '07:30', 'pct' => 0],
                    ['time' => '08:30', 'pct' => 11.11],
                    ['time' => '09:30', 'pct' => 22.22],
                    ['time' => '10:30', 'pct' => 33.33],
                    ['time' => '11:30', 'pct' => 44.44],
                    ['time' => '12:30', 'pct' => 55.56],
                    ['time' => '13:30', 'pct' => 66.67],
                    ['time' => '14:30', 'pct' => 77.78],
                    ['time' => '15:30', 'pct' => 88.89],
                    ['time' => '16:30', 'pct' => 100]
                ];
            } else {
                $workEndM = 960; // 16:00
                $workEndStr = '16:00';
                $workDurationM = 510; // 8.5 jam
                $workHoursLabel = '07:30 - 16:00 WITA';
                $rulerTicks = [
                    ['time' => '07:30', 'pct' => 0],
                    ['time' => '08:30', 'pct' => round((60 / 510) * 100, 2)],
                    ['time' => '09:30', 'pct' => round((120 / 510) * 100, 2)],
                    ['time' => '10:30', 'pct' => round((180 / 510) * 100, 2)],
                    ['time' => '11:30', 'pct' => round((240 / 510) * 100, 2)],
                    ['time' => '12:30', 'pct' => round((300 / 510) * 100, 2)],
                    ['time' => '13:30', 'pct' => round((360 / 510) * 100, 2)],
                    ['time' => '14:30', 'pct' => round((420 / 510) * 100, 2)],
                    ['time' => '16:00', 'pct' => 100]
                ];
            }

            // Calculate busy intervals in working hours
            $occupied = [];
            foreach ($activeAgendas as &$ag) {
                $sM = $workStartM;
                if (!empty($ag['start_jam'])) {
                    $parts = explode(':', $ag['start_jam']);
                    $sM = max($workStartM, ((int)$parts[0] * 60) + (int)($parts[1] ?? 0));
                }
                $eM = min($workEndM, $sM + 120);
                if (!empty($ag['end_jam']) && $ag['end_jam'] !== 'Selesai') {
                    $parts = explode(':', $ag['end_jam']);
                    $eM = min($workEndM, max($sM + 30, ((int)$parts[0] * 60) + (int)($parts[1] ?? 0)));
                }
                $occupied[] = ['start' => $sM, 'end' => $eM];
                $leftPct = round((($sM - $workStartM) / $workDurationM) * 100, 1);
                $widthPct = max(6, round((($eM - $sM) / $workDurationM) * 100, 1));
                if ($leftPct + $widthPct > 100) {
                    $widthPct = max(4, 100 - $leftPct);
                }
                $ag['left_pct'] = $leftPct;
                $ag['width_pct'] = $widthPct;
            }
            unset($ag);

            usort($occupied, fn($a, $b) => $a['start'] <=> $b['start']);
            $merged = [];
            foreach ($occupied as $occ) {
                if (empty($merged)) {
                    $merged[] = $occ;
                } else {
                    $last = &$merged[count($merged) - 1];
                    if ($occ['start'] <= $last['end']) {
                        $last['end'] = max($last['end'], $occ['end']);
                    } else {
                        $merged[] = $occ;
                    }
                }
            }

            $freeSlots = [];
            $pointer = $workStartM;
            foreach ($merged as $m) {
                if ($m['start'] > $pointer) {
                    $freeSlots[] = [
                        'start'     => sprintf('%02d:%02d', floor($pointer / 60), $pointer % 60),
                        'end'       => sprintf('%02d:%02d', floor($m['start'] / 60), $m['start'] % 60),
                        'left_pct'  => round((($pointer - $workStartM) / $workDurationM) * 100, 1),
                        'width_pct' => round((($m['start'] - $pointer) / $workDurationM) * 100, 1)
                    ];
                }
                $pointer = max($pointer, $m['end']);
            }
            if ($pointer < $workEndM) {
                $freeSlots[] = [
                    'start'     => sprintf('%02d:%02d', floor($pointer / 60), $pointer % 60),
                    'end'       => $workEndStr,
                    'left_pct'  => round((($pointer - $workStartM) / $workDurationM) * 100, 1),
                    'width_pct' => round((($workEndM - $pointer) / $workDurationM) * 100, 1)
                ];
            }

            $busyMin = array_sum(array_map(fn($m) => $m['end'] - $m['start'], $merged));
            $freeMin = max(0, $workDurationM - $busyMin);

            // Timeline Blocks
            $timelineBlocks = [];
            foreach ($freeSlots as $fs) {
                $timelineBlocks[] = [
                    'type'      => 'free',
                    'title'     => 'Waktu Lowong',
                    'time'      => $fs['start'] . ' - ' . $fs['end'],
                    'left_pct'  => $fs['left_pct'],
                    'width_pct' => $fs['width_pct']
                ];
            }
            foreach ($activeAgendas as $ag) {
                $sM = $workStartM;
                if (!empty($ag['start_jam'])) {
                    $parts = explode(':', $ag['start_jam']);
                    $sM = max($workStartM, ((int)$parts[0] * 60) + (int)($parts[1] ?? 0));
                }
                $eM = min($workEndM, $sM + 120);
                if (!empty($ag['end_jam']) && $ag['end_jam'] !== 'Selesai') {
                    $parts = explode(':', $ag['end_jam']);
                    $eM = min($workEndM, max($sM + 30, ((int)$parts[0] * 60) + (int)($parts[1] ?? 0)));
                }
                $timelineBlocks[] = [
                    'type'      => $ag['is_rapat'] ? 'rapat' : 'kegiatan',
                    'title'     => $ag['text'],
                    'time'      => $ag['start_jam'] . ' - ' . $ag['end_jam'],
                    'left_pct'  => round((($sM - $workStartM) / $workDurationM) * 100, 1),
                    'width_pct' => max(4, round((($eM - $sM) / $workDurationM) * 100, 1))
                ];
            }

            $ganttDays[] = [
                'index'                => $gIdx,
                'date'                 => $dayStr,
                'day_name'             => $curr->translatedFormat('l'),
                'day_num'              => $curr->format('d'),
                'month_name'           => $curr->translatedFormat('M'),
                'full_date'            => $curr->translatedFormat('l, d F Y'),
                'is_today'             => $isToday,
                'is_weekend'           => $isWeekend,
                'is_friday'            => $isFriday,
                'work_end_str'         => $workEndStr,
                'work_hours_label'     => $workHoursLabel,
                'ruler_ticks'          => $rulerTicks,
                'active_agendas'       => $activeAgendas,
                'total_agendas'        => count($activeAgendas),
                'proyek_tahunan'       => $proyekTahunanList,
                'total_proyek_tahunan' => count($proyekTahunanList),
                'free_slots'           => $freeSlots,
                'timeline_blocks'      => $timelineBlocks,
                'total_free_hours'     => round($freeMin / 60, 1),
                'total_busy_hours'     => round($busyMin / 60, 1),
                'total_work_hours'     => round($workDurationM / 60, 1),
                'url_buat_rapat'       => url('/rapat?date=' . $dayStr)
            ];

            $curr->addDay();
            $gIdx++;
        }

        $notifications = Auth::user()->notifications()
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($notif) {
                $notif->time_ago = Carbon::parse($notif->created_at)->diffForHumans();
                return $notif;
            });

        $jumlah_notif = Auth::user()->unreadNotifications()->count();
        $pegawais = User::orderBy('nama_lengkap', 'asc')->get();

        // 10. Real-time Status Ketersediaan 3 Ruangan & 2 Akun Zoom Hari Ini
        $currentTime = Carbon::now()->format('H:i:s');
        $venuesList = Venue::whereIn('id', [1, 2, 3])->orderBy('id', 'asc')->get();
        if ($venuesList->isEmpty()) {
            $venuesList = collect([
                (object)['id' => 1, 'name' => 'Aula Lantai 1', 'capacity' => 100, 'description' => 'Lantai 1 • Sound System, Proyektor, AC'],
                (object)['id' => 2, 'name' => 'Vicon Lantai 3', 'capacity' => 25, 'description' => 'Lantai 3 • TV Smart, Camera 360, Mic Polycom'],
                (object)['id' => 3, 'name' => 'Aula Lantai 4', 'capacity' => 150, 'description' => 'Lantai 4 • Videotron LED, Sound Besar, AC Central'],
            ]);
        }

        $todayRoomBookings = RoomBooking::with('task')
            ->where('booking_date', $today)
            ->where('status', '!=', 'Dibatalkan')
            ->orderBy('start_time', 'asc')
            ->get();

        $dashboardVenuesStatus = [];
        foreach ($venuesList as $venue) {
            $rBookings = $todayRoomBookings->where('venue_id', $venue->id);
            $activeNow = $rBookings->first(function ($b) use ($currentTime) {
                return $currentTime >= $b->start_time && $currentTime <= $b->end_time;
            });
            $nextBooking = $rBookings->first(function ($b) use ($currentTime) {
                return $b->start_time > $currentTime;
            });

            $dashboardVenuesStatus[$venue->id] = [
                'venue'        => $venue,
                'is_in_use'    => !is_null($activeNow),
                'active_now'   => $activeNow,
                'next_booking' => $nextBooking,
                'total_today'  => $rBookings->count(),
                'bookings'     => $rBookings
            ];
        }

        $dashboardZoomStatus = [];
        foreach (RoomBooking::$zoomAccounts as $key => $zoom) {
            $zBookings = $todayRoomBookings->where('zoom_account', $key);
            $activeNow = $zBookings->first(function ($b) use ($currentTime) {
                return $currentTime >= $b->start_time && $currentTime <= $b->end_time;
            });

            $dashboardZoomStatus[$key] = [
                'info'        => $zoom,
                'is_in_use'   => !is_null($activeNow),
                'active_now'  => $activeNow,
                'total_today' => $zBookings->count(),
                'bookings'    => $zBookings
            ];
        }

        // 5. Data Petugas yang Bertugas Hari Ini (Widget Bawah Dashboard)
        $petugasHariIni = [
            'pst'            => collect(),
            'ppid'           => collect(),
            'satpam_cs'      => collect(),
            'penjaga_kantor' => collect(),
        ];

        // Sumber 1: jadwal_layanans (SIMPATI Layanan)
        if (\Illuminate\Support\Facades\Schema::hasTable('jadwal_layanans')) {
            $jlRows = \App\JadwalLayanan::with('user')->where('tanggal', $today)->get();

            // Jika jadwal PST hari ini belum 8 orang (4 Sesi 1 dan 4 Sesi 2) di database lokal perangkat lain, sinkronkan otomatis
            $pstSesi1Count = $jlRows->where('grup', 'pst')->where('sesi', 1)->count();
            $pstSesi2Count = $jlRows->where('grup', 'pst')->where('sesi', 2)->count();

            if ($pstSesi1Count < 4 || $pstSesi2Count < 4) {
                if (file_exists(database_path('seeders/KegiatanPenugasanLengkapSeeder.php'))) {
                    require_once database_path('seeders/KegiatanPenugasanLengkapSeeder.php');
                    $seeder = new \Database\Seeders\KegiatanPenugasanLengkapSeeder();
                    $seeder->run();
                    $jlRows = \App\JadwalLayanan::with('user')->where('tanggal', $today)->get();
                    $pstSesi1Count = $jlRows->where('grup', 'pst')->where('sesi', 1)->count();
                    $pstSesi2Count = $jlRows->where('grup', 'pst')->where('sesi', 2)->count();
                } elseif (file_exists(database_path('seeds/KegiatanPenugasanLengkapSeeder.php'))) {
                    require_once database_path('seeds/KegiatanPenugasanLengkapSeeder.php');
                    $seeder = new \KegiatanPenugasanLengkapSeeder();
                    $seeder->run();
                    $jlRows = \App\JadwalLayanan::with('user')->where('tanggal', $today)->get();
                    $pstSesi1Count = $jlRows->where('grup', 'pst')->where('sesi', 1)->count();
                    $pstSesi2Count = $jlRows->where('grup', 'pst')->where('sesi', 2)->count();
                }

                // Jika masih kurang dari 4 per sesi (misal tanggal di luar seeder), lengkapi dari PetugasLayanan
                if (($pstSesi1Count < 4 || $pstSesi2Count < 4) && class_exists(\App\PetugasLayanan::class)) {
                    $availablePst = \App\PetugasLayanan::where('grup', 'pst')->where('is_aktif', 1)->get();
                    if ($availablePst->isNotEmpty()) {
                        $existingUsers = $jlRows->where('grup', 'pst')->pluck('user_id')->filter()->toArray();
                        $candidateOfficers = $availablePst->whereNotIn('user_id', $existingUsers)->values();
                        $cIdx = 0;

                        // Lengkapi Sesi 1 sampai 4 orang
                        for ($s = $pstSesi1Count; $s < 4; $s++) {
                            if (isset($candidateOfficers[$cIdx])) {
                                $cOff = $candidateOfficers[$cIdx++];
                                \App\JadwalLayanan::create([
                                    'grup'        => 'pst',
                                    'tanggal'     => $today,
                                    'sesi'        => 1,
                                    'jam_mulai'   => '08:00:00',
                                    'jam_selesai' => '12:00:00',
                                    'user_id'     => $cOff->user_id,
                                    'niplama'     => $cOff->niplama,
                                    'nama'        => $cOff->nama,
                                    'status'      => 'Bertugas',
                                    'sumber'      => 'sistem',
                                    'keterangan'  => 'Jadwal PST Sesi 1 (Pagi)',
                                ]);
                            }
                        }

                        // Lengkapi Sesi 2 sampai 4 orang
                        for ($s = $pstSesi2Count; $s < 4; $s++) {
                            if (isset($candidateOfficers[$cIdx])) {
                                $cOff = $candidateOfficers[$cIdx++];
                                \App\JadwalLayanan::create([
                                    'grup'        => 'pst',
                                    'tanggal'     => $today,
                                    'sesi'        => 2,
                                    'jam_mulai'   => '13:00:00',
                                    'jam_selesai' => '16:00:00',
                                    'user_id'     => $cOff->user_id,
                                    'niplama'     => $cOff->niplama,
                                    'nama'        => $cOff->nama,
                                    'status'      => 'Bertugas',
                                    'sumber'      => 'sistem',
                                    'keterangan'  => 'Jadwal PST Sesi 2 (Siang)',
                                ]);
                            }
                        }
                        $jlRows = \App\JadwalLayanan::with('user')->where('tanggal', $today)->get();
                    }
                }
            }

            foreach ($jlRows as $jl) {
                $code = $jl->grup;
                if ($code === 'satpam' || $code === 'cs') {
                    $code = 'satpam_cs';
                }

                if (isset($petugasHariIni[$code])) {
                    $userJl = $jl->user;
                    $petugasHariIni[$code]->push((object) [
                        'id'                  => $jl->id,
                        'user'                => $userJl,
                        'petugas_bertugas'    => $userJl ?: (object)['nama_lengkap' => $jl->nama, 'role_label' => class_exists(\App\Support\SimpatiRoles::class) ? \App\Support\SimpatiRoles::grupLabel($jl->grup) : ucfirst($jl->grup)],
                        'sesi'                => $jl->sesi,
                        'sesi_label'          => $jl->sesi ? 'Sesi ' . $jl->sesi . ' (' . ($jl->sesi === 1 ? '08:00 - 12:00 WITA' : '13:00 - 16:00 WITA') . ')' : 'Jadwal Harian',
                        'jam_mulai'           => $jl->jam_mulai,
                        'jam_selesai'         => $jl->jam_selesai,
                        'tipe_tugas'          => ($jl->status === 'Standby' ? 'standby' : 'bertugas'),
                        'status_ketersediaan' => $jl->status,
                        'status_color'        => 'emerald',
                        'pengganti'           => null,
                    ]);
                }
            }
        }

        // Sumber 2: jadwal_petugas_pelayanan (jika model tersedia)
        if (class_exists('App\JadwalPetugasPelayanan') && \Illuminate\Support\Facades\Schema::hasTable('jadwal_petugas_pelayanan')) {
            $jadwalsToday = \App\JadwalPetugasPelayanan::with(['kelompok', 'user', 'pengganti'])
                ->where('tanggal', $today)
                ->get();

            foreach ($jadwalsToday as $j) {
                $code = $j->kelompok->kode ?? 'pst';
                if (isset($petugasHariIni[$code])) {
                    $petugasHariIni[$code]->push($j);
                }
            }
        }

        // Sumber 3: Fallback PST dari penugasans kegiatan jika belum ada di tabel layanan
        if ($petugasHariIni['pst']->isEmpty()) {
            $legacyPst = penugasan::whereHas('task', function ($q) use ($today) {
                    $q->where('start_date', $today)
                      ->where(function ($sq) {
                          $sq->where('jenis_kegiatan', 'Pelayanan Statistik Terpadu (PST)')
                             ->orWhere('text', 'like', '%Pelayanan Statistik Terpadu%')
                             ->orWhere('text', 'like', '%PST%');
                      });
                })
                ->with(['task', 'user'])
                ->get();

            foreach ($legacyPst as $lp) {
                $sesi = 1;
                if (preg_match('/Sesi\s*(\d+)/i', $lp->keterangan ?? '', $matches)) {
                    $sesi = (int)$matches[1];
                }
                $userLp = $lp->user;
                $petugasHariIni['pst']->push((object) [
                    'id'                  => $lp->id,
                    'user'                => $userLp,
                    'petugas_bertugas'    => $userLp ?: (object)['nama_lengkap' => $lp->peserta, 'role_label' => 'Petugas PST'],
                    'sesi'                => $sesi,
                    'sesi_label'          => 'Sesi ' . $sesi . ' (' . ($sesi === 1 ? '08:00 - 12:00 WITA' : '13:00 - 16:00 WITA') . ')',
                    'tipe_tugas'          => 'bertugas',
                    'status_ketersediaan' => $lp->status_kehadiran ?: 'Tersedia',
                    'status_color'        => 'emerald',
                    'pengganti'           => null,
                ]);
            }
        }
        $todayPstOfficers = \Illuminate\Support\Facades\Schema::hasTable('jadwal_psts')
            ? \App\JadwalPst::where('tanggal', $today)->orderBy('sesi')->get()
            : collect();

        $dressCode = \App\Support\DressCodeHelper::getTodayDressCode($today);

        return view('dashboard', compact(
            'userArr',
            'allTasks',
            'kegiatansSaya',
            'subKegiatansSaya',
            'jumlah_kegiatan',
            'jumlah_kegiatan_saya',
            'jumlah_kegiatan_belum',
            'jumlah_kegiatan_selesai',
            'jumlah_sub_kegiatan',
            'kegiatan_mingguan',
            'today',
            'kegiatan_belum',
            'notifications',
            'jumlah_notif',
            'calendarEvents',
            'pegawais',
            'dashboardVenuesStatus',
            'dashboardZoomStatus',
            'ganttDays',
            'todayGanttIndex',
            'petugasHariIni',
            'todayPstOfficers',
            'dressCode'
        ));
    }   
}