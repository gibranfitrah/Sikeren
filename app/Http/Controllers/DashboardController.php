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
        $user  = \App\Support\SsoAuth::user();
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
            return Task::where(function ($q) use ($nip, $nama, $username, $taskIdsFromPenugasan) {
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

        // All activities (Rapat + Kegiatan) - dibatasi pada tahun berjalan agar dashboard cepat (< 0.2 detik)
        $currentYear = Carbon::now()->year;
        $hasJadwalPimpinanCol = \Illuminate\Support\Facades\Schema::hasColumn('tasks', 'is_jadwal_pimpinan');
        $agendaRole = $user->getAgendaAccessLevel();
        $agendaRoleLabel = $user->getAgendaAccessLabel();
        $canViewKepalaBpsTab = in_array($agendaRole, ['super_admin', 'kepala_bps', 'madya'], true);

        $allTasksQuery = Task::with('creator')->where(function($q) use ($currentYear) {
                $q->whereYear('start_date', $currentYear)
                  ->orWhereYear('date_akhir', $currentYear)
                  ->orWhereNull('start_date');
            });

        // Hanya Super Admin, Kepala BPS, dan Pegawai Madya yang melihat Agenda/Jadwal Kepala BPS
        if (!$canViewKepalaBpsTab) {
            $allTasksQuery->where(function($q) use ($hasJadwalPimpinanCol) {
                $q->whereNull('jenis')->orWhere('jenis', '!=', 'Jadwal Pimpinan');
                if ($hasJadwalPimpinanCol) {
                    $q->where(function($sub) {
                        $sub->whereNull('is_jadwal_pimpinan')->orWhere('is_jadwal_pimpinan', 0);
                    });
                }
            });
        }

        $rawAllTasks = $allTasksQuery->orderBy('start_date', 'desc')->get();

        // Sub kegiatans involving user (baik sebagai PJ maupun Anggota)
        $subKegiatansSaya = SubKegiatan::with('task')->where(function($q) use ($nama, $username, $nip) {
            $q->where('pj', 'LIKE', '%' . $nama . '%')
              ->orWhere('pj', $username)
              ->orWhere('anggota', 'LIKE', '%' . $nama . '%')
              ->orWhere('anggota', 'LIKE', '%' . $username . '%')
              ->orWhere('anggota', 'LIKE', '%' . $nip . '%');
        })->orderBy('end_date', 'asc')->get();

        // Peta PJ penunjuk per task_id untuk Anggota (berdasarkan sub_kegiatans tempat user ditunjuk sebagai anggota)
        $subPjByTaskId = [];
        $subTaskIdsSaya = [];
        $pjMemberNames = [];
        foreach ($subKegiatansSaya as $sk) {
            if (!empty($sk->task_id)) {
                $subTaskIdsSaya[] = (int)$sk->task_id;
                if (!empty($sk->pj) && empty($subPjByTaskId[(int)$sk->task_id])) {
                    $subPjByTaskId[(int)$sk->task_id] = trim((string)$sk->pj);
                }
            }
            // Jika user adalah PJ pada sub kegiatan ini, kumpulkan nama anggota di bawah tanggung jawabnya
            if ($agendaRole === 'pj' && !empty($sk->pj) && $nama !== '' && stripos($sk->pj, $nama) !== false && !empty($sk->anggota)) {
                foreach (preg_split('/[,;\n]+/', (string)$sk->anggota) as $mName) {
                    $mClean = trim($mName);
                    if (strlen($mClean) >= 3) {
                        $pjMemberNames[] = strtolower($mClean);
                    }
                }
            }
        }
        $subTaskIdsSaya = array_values(array_unique($subTaskIdsSaya));
        $pjMemberNames  = array_values(array_unique($pjMemberNames));

        // Daftar tim/grup yang diampu PJ (untuk hak akses PJ melihat jadwal anggota timnya)
        $pjTeams = [];
        if ($agendaRole === 'pj' && !empty($nip)) {
            $pjTeams = DB::table('groups')->where('niplama', $nip)->pluck('grup')
                ->filter()
                ->map(fn($g) => strtolower(trim((string)$g)))
                ->unique()
                ->values()
                ->all();
        }

        $kegiatansSaya = $userTaskQuery()
            ->where(function($q) use ($hasJadwalPimpinanCol, $canViewKepalaBpsTab) {
                if (!$canViewKepalaBpsTab) {
                    $q->whereNull('jenis')->orWhere('jenis', '!=', 'Jadwal Pimpinan');
                    if ($hasJadwalPimpinanCol) {
                        $q->where(function($sub) {
                            $sub->whereNull('is_jadwal_pimpinan')->orWhere('is_jadwal_pimpinan', 0);
                        });
                    }
                }
            })
            ->orderBy('start_date', 'desc')->get();

        $myDirectTaskIds = $kegiatansSaya->pluck('id')->map(fn($id) => (int)$id)->merge($subTaskIdsSaya)->unique()->all();

        // Helper aman mengonversi field yang bisa berupa string atau array (mis. Task->owners) menjadi teks
        $asFlatText = function ($val): string {
            if (is_array($val)) {
                return implode(' ', array_map(function ($item) {
                    return is_scalar($item) ? (string) $item : (string) json_encode($item);
                }, $val));
            }
            if (is_object($val)) {
                return (string) json_encode($val);
            }
            return (string) ($val ?? '');
        };

        // Helper: deteksi apakah sebuah agenda termasuk Agenda Kepala BPS (baik Rapat maupun Kegiatan)
        $isKepalaBpsTask = function ($task) use ($hasJadwalPimpinanCol, $asFlatText) {
            if (strtolower(trim($asFlatText($task->jenis ?? ''))) === 'jadwal pimpinan') {
                return true;
            }
            if ($hasJadwalPimpinanCol && !empty($task->is_jadwal_pimpinan)) {
                return true;
            }
            $haystack = strtolower(
                $asFlatText($task->tim ?? '') . ' ' .
                $asFlatText($task->penanggung_jawab ?? '') . ' ' .
                $asFlatText($task->pemimpin ?? '') . ' ' .
                $asFlatText($task->owners ?? '') . ' ' .
                $asFlatText($task->text ?? '') . ' ' .
                $asFlatText($task->agenda ?? '')
            );
            return str_contains($haystack, 'kepala bps')
                || str_contains($haystack, '340013332')
                || str_contains($haystack, '340012043')
                || str_contains($haystack, 'hadi susanto')
                || str_contains($haystack, 'pak hadi')
                || str_contains($haystack, 'pimpinan');
        };

        $isSekretarisUser = \App\Support\SimpatiRoles::isSekretaris($user);

        // Filter Agenda BPS sesuai Hak Akses Role (Ketat):
        // - Super Admin / Kepala BPS / Pegawai Madya / Sekretaris: melihat seluruh agenda BPS (termasuk Agenda Kepala BPS)
        // - PJ & Anggota biasa: HANYA melihat agenda/rapat yang menugaskan dirinya (langsung, sub-kegiatan, atau yang dibuat/dipimpinnya)
        $canMonitorAllTasks = $user && method_exists($user, 'canMonitorAllTasks') && $user->canMonitorAllTasks();
        $allTasks = $rawAllTasks->filter(function ($task) use ($canMonitorAllTasks, $myDirectTaskIds, $user, $nama, $asFlatText) {
            if ($canMonitorAllTasks) {
                return true;
            }
            if (in_array((int)$task->id, $myDirectTaskIds, true)) {
                return true;
            }
            if (!empty($task->id_user) && (int)$task->id_user === (int)$user->id) {
                return true;
            }
            if (!empty($task->created_by) && (int)$task->created_by === (int)$user->id) {
                return true;
            }
            if (!empty($task->dibuat_oleh) && $nama !== '' && stripos($asFlatText($task->dibuat_oleh), $nama) !== false) {
                return true;
            }
            return false;
        })->values();

        // Kegiatan Belum & Selesai
        // Sinkronisasi logika status selesai agar angka konsisten antara Dashboard dan Kelola Kegiatan
        $todayStr = Carbon::now('Asia/Makassar')->format('Y-m-d');

        // Sinkronisasi otomatis (anti-duplikat) notifikasi pergantian/berhalangan PST aktif
        try {
            if (class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::syncReplacementNotificationsForActiveSchedules();
            }
        } catch (\Throwable $e) {}

        if ($canMonitorAllTasks) {
            $kegiatan_selesai = Task::where(function($q) use ($todayStr) {
                    $q->whereRaw('LOWER(status) = ?', ['selesai'])
                      ->orWhere('notulen_selesai', 1)
                      ->orWhere('progress', '>=', 100)
                      ->orWhere(function($sub) use ($todayStr) {
                          $sub->whereNotNull('date_akhir')->where('date_akhir', '<', $todayStr);
                      })
                      ->orWhere(function($sub) use ($todayStr) {
                          $sub->whereNull('date_akhir')->whereNotNull('start_date')->where('start_date', '<', $todayStr);
                      });
                })
                ->orderBy('start_date', 'ASC')
                ->limit(30)
                ->get();

            $kegiatan_belum = Task::where(function($q) use ($todayStr) {
                    $q->where(function($sub) {
                        $sub->whereNull('status')->orWhereRaw('LOWER(status) != ?', ['selesai']);
                    })
                    ->where(function($sub) {
                        $sub->whereNull('notulen_selesai')->orWhere('notulen_selesai', '!=', 1);
                    })
                    ->where(function($sub) {
                        $sub->whereNull('progress')->orWhere('progress', '<', 100);
                    })
                    ->where(function($sub) use ($todayStr) {
                        $sub->whereNull('date_akhir')->orWhere('date_akhir', '>=', $todayStr);
                    })
                    ->where(function($sub) use ($todayStr) {
                        $sub->whereNull('start_date')->orWhere('start_date', '>=', $todayStr);
                    });
                })
                ->orderBy('start_date', 'ASC')
                ->limit(30)
                ->get();
        } else {
            $kegiatan_selesai = $kegiatansSaya->filter(function($t) use ($todayStr) {
                return strtolower($t->status ?? '') === 'selesai'
                    || $t->notulen_selesai == 1
                    || ($t->progress ?? 0) >= 100
                    || (!empty($t->date_akhir) && $t->date_akhir < $todayStr)
                    || (empty($t->date_akhir) && !empty($t->start_date) && $t->start_date < $todayStr);
            })->values();

            $kegiatan_belum = $kegiatansSaya->reject(function($t) use ($todayStr) {
                return strtolower($t->status ?? '') === 'selesai'
                    || $t->notulen_selesai == 1
                    || ($t->progress ?? 0) >= 100
                    || (!empty($t->date_akhir) && $t->date_akhir < $todayStr)
                    || (empty($t->date_akhir) && !empty($t->start_date) && $t->start_date < $todayStr);
            })->values();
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

        $jumlah_kegiatan         = Task::count();
        $jumlah_kegiatan_tim     = Task::where('jenis', 'Kegiatan')->count();
        $jumlah_rapat            = Task::where('jenis', 'Rapat')->count();
        $jumlah_kegiatan_saya    = count($kegiatansSaya);
        $jumlah_kegiatan_belum   = count($kegiatan_belum);
        $jumlah_kegiatan_selesai = count($kegiatan_selesai);
        $jumlah_sub_kegiatan     = SubKegiatan::count();

        // Monthly chart data (hanya tahun berjalan agar cepat)
        $users = Task::select('id', 'start_date')
            ->whereYear('start_date', $currentYear)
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
            $sDate = $task->start_date ? Carbon::parse($task->start_date)->format('Y-m-d') : $today;
            $rawEndDate = $task->date_akhir ? Carbon::parse($task->date_akhir)->format('Y-m-d') : $sDate;
            if ($rawEndDate < $sDate) {
                $rawEndDate = $sDate;
            }
            $isRapat = ($task->jenis === 'Rapat');

            $sCarbon   = Carbon::parse($sDate);
            $eCarbon   = Carbon::parse($rawEndDate);
            $startYm   = $sCarbon->format('Y-m');
            $endYm     = $eCarbon->format('Y-m');

            $diffDays = 1;
            try {
                $diffDays = $sCarbon->diffInDays($eCarbon) + 1;
            } catch (\Exception $e) {}
            $isTahunan = (!$isRapat && ($diffDays > 25 || $startYm !== $endYm));

            // Perbaikan rentang tanggal FullCalendar:
            // Jika event 1 hari (misal tgl 1 s.d. tgl 1) dengan jam, JANGAN tambah +1 hari ke tgl 2!
            $hasTime = !empty($task->start_jam);
            $startJamStr = $hasTime ? substr((string)$task->start_jam, 0, 5) : null;
            $endJamStr   = !empty($task->end_jam) ? substr((string)$task->end_jam, 0, 5) : ($hasTime ? '16:00' : null);

            if ($hasTime && $diffDays === 1) {
                $fcStart  = $sDate . 'T' . $startJamStr . ':00';
                $fcEnd    = $rawEndDate . 'T' . $endJamStr . ':00';
                $fcAllDay = false;
            } else {
                // Multi-hari atau tanpa jam spesifik: gunakan allDay dengan end eksklusif (+1 hari)
                $fcStart  = $sDate;
                $fcEnd    = Carbon::parse($rawEndDate)->addDay()->format('Y-m-d');
                $fcAllDay = true;
            }

            $dibuatOleh = !empty($task->dibuat_oleh)
                ? $task->dibuat_oleh
                : ($task->creator ? $task->creator->nama_lengkap : ($task->penanggung_jawab ?? $task->pemimpin ?? '-'));

            $isKepalaAgenda = $isKepalaBpsTask($task);
            $ditunjukOleh = $subPjByTaskId[(int)$task->id]
                ?? (!empty($task->penanggung_jawab) ? $task->penanggung_jawab : (!empty($task->pemimpin) ? $task->pemimpin : $dibuatOleh));

            $calendarEvents[] = [
                'id'     => 'task_' . $task->id,
                'title'  => ($isKepalaAgenda ? '[Kepala BPS] ' : ($isRapat ? '[Rapat] ' : '[Kegiatan] ')) . $task->text,
                'start'  => $fcStart,
                'end'    => $fcEnd,
                'allDay' => $fcAllDay,
                'url'    => url('/daftarkegiatan/' . $task->id),
                'backgroundColor' => $isKepalaAgenda ? '#b45309' : ($isRapat ? '#6366f1' : ($isTahunan ? '#38bdf8' : '#0284c7')),
                'borderColor'     => $isKepalaAgenda ? '#92400e' : ($isRapat ? '#4f46e5' : ($isTahunan ? '#0284c7' : '#0369a1')),
                'textColor'       => '#ffffff',
                'extendedProps'   => [
                    'raw_title'       => $task->text,
                    'jenis'           => $isRapat ? 'Rapat' : ($task->jenis === 'Jadwal Pimpinan' ? 'Agenda Kepala BPS' : 'Kegiatan'),
                    'is_tahunan'      => $isTahunan,
                    'is_kepala_bps'   => $isKepalaAgenda,
                    'start_ym'        => $startYm,
                    'end_ym'          => $endYm,
                    'agenda'          => $task->agenda ?? $task->perihal ?? $task->text,
                    'start_formatted' => Carbon::parse($sDate)->translatedFormat('d M Y'),
                    'end_formatted'   => Carbon::parse($rawEndDate)->translatedFormat('d M Y'),
                    'jam'             => ($startJamStr ?: '08:00') . ' - ' . ($endJamStr ?: 'Selesai'),
                    'tim'             => $task->tim ?? '-',
                    'pj'              => $task->penanggung_jawab ?? $task->pemimpin ?? '-',
                    'ditunjuk_oleh'   => $ditunjukOleh ?: '-',
                    'dibuat_oleh'     => $dibuatOleh,
                    'tempat'          => $task->tempat ?? '-',
                    'status'          => $task->status ?? 'Terjadwal'
                ]
            ];
        }

        // Tambahkan seluruh jadwal Booking Ruangan & Akun Zoom ke Kalender Schedule Dashboard
        $dashboardRoomBookingsAll = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('room_bookings')) {
            $rangeStart = Carbon::now('Asia/Makassar')->copy()->subMonths(3)->startOfMonth()->toDateString();
            $rangeEnd   = Carbon::now('Asia/Makassar')->copy()->addMonths(6)->endOfMonth()->toDateString();
            $dashboardRoomBookingsAll = RoomBooking::with(['venue', 'creator'])
                ->whereBetween('booking_date', [$rangeStart, $rangeEnd])
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereNotIn('status', ['Dibatalkan', 'Ditolak']);
                })
                ->orderBy('booking_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();

            $zoomMap = RoomBooking::$zoomAccounts ?? [];
            foreach ($dashboardRoomBookingsAll as $rb) {
                $bDate = $rb->booking_date ? Carbon::parse($rb->booking_date)->format('Y-m-d') : $today;
                $bStart = $rb->start_time ? substr((string) $rb->start_time, 0, 5) : '08:00';
                $bEnd   = $rb->end_time ? substr((string) $rb->end_time, 0, 5) : '16:00';
                $bYm    = substr($bDate, 0, 7);

                $ruangNama = trim((string) ($rb->nama_ruangan ?: ($rb->venue->name ?? '')));
                $zoomKey   = (string) ($rb->zoom_account ?? 'none');
                $zoomLabel = '';
                if ($zoomKey !== '' && $zoomKey !== 'none') {
                    $zoomLabel = $zoomKey === 'eksternal'
                        ? 'Zoom Eksternal'
                        : ($zoomMap[$zoomKey]['name'] ?? strtoupper($zoomKey));
                }

                $lokasiParts = array_values(array_filter([$ruangNama, $zoomLabel]));
                $lokasiLengkap = !empty($lokasiParts) ? implode(' + ', $lokasiParts) : 'Ruang Pertemuan BPS';
                $prefixTag = $ruangNama !== '' ? '[Booking ' . $ruangNama . ']' : '[Booking ' . ($zoomLabel ?: 'Ruangan') . ']';
                $creatorName = $rb->creator->nama_lengkap ?? ($rb->penyelenggara ?: '-');

                $calendarEvents[] = [
                    'id'              => 'booking_' . $rb->id,
                    'title'           => $prefixTag . ' ' . $rb->nama_acara,
                    'start'           => $bDate . 'T' . $bStart . ':00',
                    'end'             => $bDate . 'T' . $bEnd . ':00',
                    'allDay'          => false,
                    'url'             => route('booking-ruangan.index', ['date' => $bDate]),
                    'backgroundColor' => '#0d9488',
                    'borderColor'     => '#0f766e',
                    'textColor'       => '#ffffff',
                    'extendedProps'   => [
                        'raw_title'       => $rb->nama_acara,
                        'jenis'           => 'Booking Ruangan',
                        'is_booking'      => true,
                        'is_tahunan'      => false,
                        'is_kepala_bps'   => false,
                        'start_ym'        => $bYm,
                        'end_ym'          => $bYm,
                        'agenda'          => 'Booking ' . $lokasiLengkap . ' — ' . $rb->nama_acara . (!empty($rb->keterangan) ? ' (' . $rb->keterangan . ')' : ''),
                        'start_formatted' => Carbon::parse($bDate)->translatedFormat('d M Y'),
                        'end_formatted'   => Carbon::parse($bDate)->translatedFormat('d M Y'),
                        'jam'             => $bStart . ' - ' . $bEnd . ' WITA',
                        'tim'             => strtoupper((string) ($rb->tipe_pertemuan ?: 'OFFLINE')) . (!empty($rb->jumlah_peserta) ? ' • ' . $rb->jumlah_peserta . ' Peserta' : ''),
                        'pj'              => $rb->penyelenggara ?: '-',
                        'ditunjuk_oleh'   => $rb->penyelenggara ?: '-',
                        'dibuat_oleh'     => $creatorName,
                        'tempat'          => $lokasiLengkap,
                        'status'          => 'Booking ' . ($rb->status ?: 'Disetujui'),
                    ],
                ];
            }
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
                    'id'          => $t->id,
                    'text'        => $t->text,
                    'jenis'       => $t->jenis,
                    'is_rapat'    => $isRapat,
                    'start_jam'   => $t->start_jam ? substr($t->start_jam, 0, 5) : '08:30',
                    'end_jam'     => $t->end_jam ? substr($t->end_jam, 0, 5) : 'Selesai',
                    'tim'         => $t->tim ?? '-',
                    'pj'          => $t->penanggung_jawab ?? $t->pemimpin ?? '-',
                    'dibuat_oleh' => !empty($t->dibuat_oleh) ? $t->dibuat_oleh : ($t->creator ? $t->creator->nama_lengkap : ($t->penanggung_jawab ?? '-')),
                    'tempat'      => $t->tempat ?? '-',
                    'status'      => $t->status ?? 'Terjadwal',
                    'url'         => url('/daftarkegiatan/' . $t->id)
                ];

                if ($isRapat) {
                    $rapatList[] = $item;
                } elseif ($isTahunan) {
                    $proyekTahunanList[] = $item;
                } else {
                    $kegiatanList[] = $item;
                }
            }

            // Sertakan juga Booking Ruangan pada tanggal ini ke dalam timeline Gantt harian Dashboard
            $bookingsOnDay = $dashboardRoomBookingsAll->filter(function ($rb) use ($dayStr) {
                return $rb->booking_date && Carbon::parse($rb->booking_date)->format('Y-m-d') === $dayStr;
            });
            foreach ($bookingsOnDay as $rb) {
                $ruangTxt = trim((string) ($rb->nama_ruangan ?: ($rb->venue->name ?? '')));
                $zKey = (string) ($rb->zoom_account ?? 'none');
                $zTxt = ($zKey !== '' && $zKey !== 'none')
                    ? ($zKey === 'eksternal' ? 'Zoom Eksternal' : (RoomBooking::$zoomAccounts[$zKey]['name'] ?? strtoupper($zKey)))
                    : '';
                $tempatTxt = implode(' + ', array_values(array_filter([$ruangTxt, $zTxt]))) ?: 'Ruang Pertemuan BPS';

                $rapatList[] = [
                    'id'          => 'booking_' . $rb->id,
                    'text'        => '[Booking ' . ($ruangTxt ?: ($zTxt ?: 'Ruangan')) . '] ' . $rb->nama_acara,
                    'jenis'       => 'Booking Ruangan',
                    'is_rapat'    => true,
                    'start_jam'   => $rb->start_time ? substr((string) $rb->start_time, 0, 5) : '08:30',
                    'end_jam'     => $rb->end_time ? substr((string) $rb->end_time, 0, 5) : 'Selesai',
                    'tim'         => strtoupper((string) ($rb->tipe_pertemuan ?: 'OFFLINE')),
                    'pj'          => $rb->penyelenggara ?: '-',
                    'dibuat_oleh' => $rb->creator->nama_lengkap ?? ($rb->penyelenggara ?: '-'),
                    'tempat'      => $tempatTxt,
                    'status'      => 'Booking ' . ($rb->status ?: 'Disetujui'),
                    'url'         => route('booking-ruangan.index', ['date' => $dayStr]),
                ];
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

        $notifications = \App\Support\SsoAuth::user()->notifications()
            ->orderByRaw('read_at IS NULL DESC')
            ->latest()
            ->take(15)
            ->get()
            ->map(function ($notif) {
                $notif->time_ago = Carbon::parse($notif->created_at)->diffForHumans();
                return $notif;
            });

        $jumlah_notif = \App\Support\SsoAuth::user()->unreadNotifications()->count();
        // Optimasi: Variable $pegawais tidak dipakai di dashboard view sehingga tidak perlu query berat ke users
        $pegawais = collect();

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
            'pst'               => collect(),
            'ppid'              => collect(),
            'satpam'            => collect(),
            'satpam_kemarin_s2' => collect(),
            'cs'                => collect(),
            'satpam_cs'         => collect(),
            'penjaga_kantor'    => collect(),
        ];
        $satpamPrevDateLabel = '';

        // Sumber 1: jadwal_layanans (SIMPATI Layanan)
        if (\Illuminate\Support\Facades\Schema::hasTable('jadwal_layanans')) {
            // Otomatis sinkronkan 8 Petugas PST yang bertugas hari ini (Rotasi Otomatis Harian Sesi 1 & 2 dari 53 Petugas)
            if (class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::syncDate($today);
            }
            $jlRows = \App\JadwalLayanan::with(['user', 'pengganti'])->where('tanggal', $today)->get();

            // Pastikan PPID, Satpam (2 Shift x 12 Jam), dan CS (5 Area: Lantai 1-4 & Halaman) tersedia pada hari ini
            if (class_exists(\App\PetugasLayanan::class) && class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::ensureDatabaseSeeded();
                $todayCarbon = Carbon::parse($today);
                $hasAreaCol = \Illuminate\Support\Facades\Schema::hasColumn('jadwal_layanans', 'area_tugas');

                // 1. Petugas PPID (2 Sesi: 1 Orang Sesi 1 Pagi, 1 Orang Sesi 2 Siang sesuai jadwal resmi)
                \App\Support\PstRotationHelper::syncPpidDate($today);

                // 2. Petugas Satpam: 2 Shift x 12 Jam (2 Petugas per Shift bergiliran, pergantian hari pukul 08:00 WITA)
                //    + Sinkronkan juga Shift 2 Kemarin agar Dashboard menampilkan 3 blok shift (Shift 2 Kemarin, Shift 1, Shift 2)
                $satpamOpCarbon = \App\Support\PstRotationHelper::getSatpamOperationalDate();
                $satpamOpDateStr = $satpamOpCarbon->toDateString();
                $satpamPrevCarbon = $satpamOpCarbon->copy()->subDay();
                $satpamPrevDateStr = $satpamPrevCarbon->toDateString();
                $satpamPrevDateLabel = $satpamPrevCarbon->copy()->locale('id')->translatedFormat('d M Y');
                \App\Support\PstRotationHelper::syncSatpamDate($satpamPrevDateStr);
                \App\Support\PstRotationHelper::syncSatpamDate($satpamOpDateStr);
                $satpamRosterInfo = \App\Support\PstRotationHelper::getSatpamShiftRosterForDate($satpamOpCarbon);
                $satpamOffList = collect($satpamRosterInfo['off'] ?? []);
                $satpamOpDateLabel = $satpamOpCarbon->locale('id')->translatedFormat('l, d F Y');
                $satpamIsPreCutoff = ($satpamOpDateStr !== $today);

                // 3. Petugas Cleaning Service (CS): 6 Area Penempatan Tetap (Lantai 1, 2, 3, 2 & 3, 4, & Halaman & Taman)
                $existingCsToday = $jlRows->where('grup', 'cs');
                $fixedCsMap = \App\Support\PstRotationHelper::CS_FIXED_ASSIGNMENTS;
                $expectedCsCount = count($fixedCsMap);
                $csHasMismatchedSystemRow = $existingCsToday->contains(function ($r) use ($fixedCsMap, $hasAreaCol) {
                    if ($r->sumber !== 'sistem' || !empty($r->pengganti_nama) || !in_array($r->status, ['Bertugas', 'Terjadwal'], true)) {
                        return false;
                    }
                    $area = $hasAreaCol ? trim((string)($r->area_tugas ?? '')) : '';
                    if ($area === '' || !isset($fixedCsMap[$area])) {
                        return true;
                    }
                    return strcasecmp(trim((string)$r->nama), trim($fixedCsMap[$area])) !== 0;
                });
                $csNeedsSync = ($existingCsToday->count() < $expectedCsCount)
                    || ($hasAreaCol && $existingCsToday->filter(fn($r) => !empty($r->area_tugas))->count() < $expectedCsCount)
                    || $csHasMismatchedSystemRow;

                if ($csNeedsSync) {
                    \App\JadwalLayanan::where('tanggal', $today)
                        ->where('grup', 'cs')
                        ->where('sumber', 'sistem')
                        ->whereIn('status', ['Bertugas', 'Terjadwal'])
                        ->where(function ($q) {
                            $q->whereNull('pengganti_nama')->orWhere('pengganti_nama', '');
                        })
                        ->delete();

                    $csRoster = \App\Support\PstRotationHelper::getCsFloorRosterForDate($todayCarbon);
                    $existingCsNow = \App\JadwalLayanan::where('tanggal', $today)->where('grup', 'cs')->get();

                    foreach ($csRoster['assignments'] as $asgn) {
                        $area = $asgn->area;
                        $csOff = $asgn->officer;
                        $existsForArea = $hasAreaCol
                            ? $existingCsNow->where('area_tugas', $area)->isNotEmpty()
                            : $existingCsNow->where('nama', $csOff->nama)->isNotEmpty();

                        if (!$existsForArea) {
                            $rowPayload = [
                                'grup'        => 'cs',
                                'tanggal'     => $today,
                                'sesi'        => 1,
                                'jam_mulai'   => '06:30:00',
                                'jam_selesai' => '16:30:00',
                                'user_id'     => $csOff->user_id ?? null,
                                'niplama'     => $csOff->niplama ?? null,
                                'nama'        => $csOff->nama,
                                'status'      => 'Bertugas',
                                'sumber'      => 'sistem',
                                'keterangan'  => 'Standby ' . $area,
                            ];
                            if ($hasAreaCol) {
                                $rowPayload['area_tugas'] = $area;
                            }
                            $created = \App\JadwalLayanan::create($rowPayload);
                            $existingCsNow->push($created);
                        }
                    }
                }

                $jlRowsNonSatpam = \App\JadwalLayanan::with(['user', 'pengganti'])
                    ->where('tanggal', $today)
                    ->where('grup', '!=', 'satpam')
                    ->get();
                $jlRowsSatpam = \App\JadwalLayanan::with(['user', 'pengganti'])
                    ->where('tanggal', $satpamOpDateStr ?? $today)
                    ->where('grup', 'satpam')
                    ->orderBy('sesi')
                    ->orderBy('id')
                    ->get();
                $jlRowsSatpamPrevS2 = \App\JadwalLayanan::with(['user', 'pengganti'])
                    ->where('tanggal', $satpamPrevDateStr ?? Carbon::parse($today)->subDay()->toDateString())
                    ->where('grup', 'satpam')
                    ->where('sesi', 2)
                    ->orderBy('id')
                    ->get();
                $jlRows = $jlRowsNonSatpam->concat($jlRowsSatpam);
            }

            // Ambil master petugas layanan untuk info WhatsApp & kontak (lookup by grup+nama)
            $petugasMaster = class_exists(\App\PetugasLayanan::class)
                ? \App\PetugasLayanan::all()->keyBy(function($p) { return strtolower(trim($p->nama)); })
                : collect();

            $csAreaIndex = 0;
            $csAreasList = class_exists(\App\Support\PstRotationHelper::class)
                ? \App\Support\PstRotationHelper::CS_AREAS
                : ['Lantai 1', 'Lantai 2', 'Lantai 3', 'Lantai 2 & 3', 'Lantai 4', 'Halaman & Taman'];

            foreach ($jlRows as $jl) {
                $code = $jl->grup;
                $userJl = $jl->user;

                // Cari data kontak WhatsApp petugas (utama & pengganti) dari master
                $m = $petugasMaster->get(strtolower(trim($jl->nama)));
                $rawWa = $m ? ($m->no_wa ?? null) : null;
                $waLink = class_exists(\App\Support\PstRotationHelper::class)
                    ? \App\Support\PstRotationHelper::buildWaLink($rawWa, $jl->nama, strtoupper($jl->grup))
                    : null;

                $penggantiNama = $jl->pengganti_nama ?? ($jl->pengganti->nama_lengkap ?? null);
                if (empty($penggantiNama) && !empty($jl->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $jl->keterangan, $mPeng)) {
                    $penggantiNama = trim($mPeng[1]);
                }
                $penggantiObj = $jl->pengganti ?: ($penggantiNama ? (object)['nama_lengkap' => $penggantiNama] : null);
                $penggantiWa = null;
                $penggantiWaLink = null;
                if ($penggantiNama) {
                    $mPengRow = $petugasMaster->get(strtolower(trim($penggantiNama)));
                    $penggantiWa = $mPengRow ? ($mPengRow->no_wa ?? null) : null;
                    $penggantiWaLink = class_exists(\App\Support\PstRotationHelper::class)
                        ? \App\Support\PstRotationHelper::buildWaLink($penggantiWa, $penggantiNama, strtoupper($jl->grup))
                        : null;
                }

                $areaTugas = $jl->area_tugas ?? null;
                if ($code === 'cs' && empty($areaTugas)) {
                    if (!empty($jl->keterangan) && preg_match('/Standby\s+(.+)/i', $jl->keterangan, $am)) {
                        $areaTugas = trim($am[1]);
                    } else {
                        $areaTugas = $csAreasList[$csAreaIndex % count($csAreasList)];
                        $csAreaIndex++;
                    }
                }

                $obj = (object) [
                    'id'                  => $jl->id,
                    'user'                => $userJl,
                    'user_id'             => $jl->user_id,
                    'nama'                => $jl->nama,
                    'niplama'             => $jl->niplama,
                    'grup'                => $jl->grup,
                    'petugas_bertugas'    => $userJl ?: (object)['nama_lengkap' => $jl->nama, 'role_label' => class_exists(\App\Support\SimpatiRoles::class) ? \App\Support\SimpatiRoles::grupLabel($jl->grup) : ucfirst($jl->grup)],
                    'sesi'                => $jl->sesi ?: 1,
                    'sesi_label'          => $code === 'satpam'
                        ? (($jl->sesi == 2) ? 'Shift 2 (20:00 - 08:00 WITA)' : 'Shift 1 (08:00 - 20:00 WITA)')
                        : ($jl->sesi ? 'Sesi ' . $jl->sesi . ' (' . ($jl->sesi === 1 ? '08:00 - 11:30 WITA' : '13:00 - 15:30 WITA') . ')' : 'Jadwal Harian'),
                    'jam_mulai'           => $jl->jam_mulai,
                    'jam_selesai'         => $jl->jam_selesai,
                    'area_tugas'          => $areaTugas,
                    'absen_masuk_at'      => $jl->absen_masuk_at ?? null,
                    'absen_pulang_at'     => $jl->absen_pulang_at ?? null,
                    'absen_catatan'       => $jl->absen_catatan ?? null,
                    'klaim_dibuka'        => (bool)($jl->klaim_dibuka ?? false),
                    'tipe_tugas'          => ($jl->status === 'Standby' ? 'standby' : 'bertugas'),
                    'status_ketersediaan' => $jl->status,
                    'status'              => $jl->status,
                    'status_color'        => 'emerald',
                    'pengganti'           => $penggantiObj,
                    'pengganti_user_id'   => $jl->pengganti_user_id ?? null,
                    'pengganti_nama'      => $penggantiNama,
                    'pengganti_wa'        => $penggantiWa,
                    'pengganti_wa_link'   => $penggantiWaLink,
                    'keterangan'          => $jl->keterangan ?? null,
                    'no_wa'               => $rawWa ?: '-',
                    'wa_link'             => $waLink,
                ];

                if (isset($petugasHariIni[$code])) {
                    $petugasHariIni[$code]->push($obj);
                }

                if ($code === 'satpam' || $code === 'cs') {
                    $petugasHariIni['satpam_cs']->push($obj);
                }
            }

            // Mapping Shift 2 Kemarin Satpam (2 orang) untuk blok 1 di widget Jadwal Satpam
            if (isset($jlRowsSatpamPrevS2) && $jlRowsSatpamPrevS2->isNotEmpty()) {
                foreach ($jlRowsSatpamPrevS2 as $jlPrev) {
                    $mPrev = $petugasMaster->get(strtolower(trim($jlPrev->nama)));
                    $rawWaPrev = $mPrev ? ($mPrev->no_wa ?? null) : null;
                    $waLinkPrev = class_exists(\App\Support\PstRotationHelper::class)
                        ? \App\Support\PstRotationHelper::buildWaLink($rawWaPrev, $jlPrev->nama, 'SATPAM')
                        : null;
                    $petugasHariIni['satpam_kemarin_s2']->push((object) [
                        'id'                  => $jlPrev->id,
                        'user'                => $jlPrev->user,
                        'user_id'             => $jlPrev->user_id,
                        'nama'                => $jlPrev->nama,
                        'niplama'             => $jlPrev->niplama,
                        'grup'                => 'satpam',
                        'sesi'                => 2,
                        'sesi_label'          => 'Shift 2 Kemarin (20:00 - 08:00 WITA)',
                        'jam_mulai'           => $jlPrev->jam_mulai,
                        'jam_selesai'         => $jlPrev->jam_selesai,
                        'absen_masuk_at'      => $jlPrev->absen_masuk_at ?? null,
                        'absen_pulang_at'     => $jlPrev->absen_pulang_at ?? null,
                        'absen_catatan'       => $jlPrev->absen_catatan ?? null,
                        'status_ketersediaan' => $jlPrev->status,
                        'status'              => $jlPrev->status,
                        'keterangan'          => $jlPrev->keterangan ?? null,
                        'no_wa'               => $rawWaPrev ?: '-',
                        'wa_link'             => $waLinkPrev,
                    ]);
                }
            }

            // Urutkan PPID per sesi (maksimal 1 petugas Sesi 1 + 1 petugas Sesi 2)
            if ($petugasHariIni['ppid']->isNotEmpty()) {
                $petugasHariIni['ppid'] = $petugasHariIni['ppid']
                    ->sortBy(fn($item) => (int)($item->sesi ?? 1))
                    ->unique(fn($item) => (int)($item->sesi ?? 1))
                    ->values();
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

        $csPoolList = class_exists(\App\PetugasLayanan::class) && \Illuminate\Support\Facades\Schema::hasTable('petugas_layanans')
            ? \App\PetugasLayanan::where('grup', 'cs')->where('is_aktif', 1)->orderBy('urutan')->orderBy('nama')->get(['id', 'nama', 'no_wa'])
            : collect(\App\Support\PstRotationHelper::OFFICIAL_CS)->map(fn($x) => (object)$x);

        $canManageSatpam = $user && ($user->isAdmin() || (class_exists(\App\Support\SimpatiRoles::class) && \App\Support\SimpatiRoles::canManageGrup($user, 'satpam')));
        $canManageCs     = $user && ($user->isAdmin() || (class_exists(\App\Support\SimpatiRoles::class) && \App\Support\SimpatiRoles::canManageGrup($user, 'cs')));
        $canAbsenSatpam  = $user && (class_exists(\App\Support\SimpatiRoles::class)
            ? \App\Support\SimpatiRoles::canAbsenSatpam($user)
            : ($canManageSatpam || $canManageCs));
        $canManagePst    = $user && ($user->isAdmin() || (class_exists(\App\Support\SimpatiRoles::class) && \App\Support\SimpatiRoles::canManageGrup($user, 'pst')));

        // 11. Penugasan Pengganti PST Langsung (untuk tampil langsung di Dashboard orang yang dipilih & petugas asal)
        $myPstReplacementAssignments = collect();
        $myPstReplacedSchedules      = collect();
        if ($user && \Illuminate\Support\Facades\Schema::hasTable('jadwal_layanans')) {
            $normalizeOfficerName = function (?string $raw): string {
                $s = trim((string) $raw);
                $s = trim(explode(',', $s)[0]);
                $s = (string) preg_replace('/\b(S\.?Tr\.?Stat\.?|S\.?Stat\.?|S\.?ST\.?|SST|S\.?Si\.?|M\.?Si\.?|S\.?E\.?|M\.?E\.?|M\.?A\.?|S\.?Kom\.?|S\.?P\.?|A\.?Md\.?|M\.?M\.?|S\.?Sos\.?|S\.?H\.?|Ph\.?D\.?)\b\.?/i', '', $s);
                $s = (string) preg_replace('/[^a-z0-9\s]/i', ' ', $s);
                return strtolower(trim((string) preg_replace('/\s+/', ' ', $s)));
            };

            $authUid = (int) ($user->id ?? 0);
            $authNip = trim((string) ($user->niplama ?? session('sso_user.nip', '')));
            $authNormName = $normalizeOfficerName($user->nama_lengkap ?? session('sso_user.nama', ''));

            $matchesLoggedInUser = function ($candUid, ?string $candNip, ?string $candNama) use ($authUid, $authNip, $authNormName, $normalizeOfficerName): bool {
                if ($authUid > 0 && !empty($candUid) && (int)$candUid === $authUid) {
                    return true;
                }
                $cNip = trim((string) ($candNip ?? ''));
                if ($authNip !== '' && $cNip !== '' && $authNip === $cNip) {
                    return true;
                }
                $cNorm = $normalizeOfficerName($candNama);
                if ($authNormName !== '' && $cNorm !== '') {
                    if ($authNormName === $cNorm || str_contains($authNormName, $cNorm) || str_contains($cNorm, $authNormName)) {
                        return true;
                    }
                }
                if ($authNip !== '' && $cNorm !== '' && class_exists(\App\Support\PstRotationHelper::class)) {
                    $masterCheck = array_merge(\App\Support\PstRotationHelper::PST_MASTER, \App\Support\PstRotationHelper::OFFICIAL_PPID);
                    foreach ($masterCheck as $m) {
                        if (trim((string)($m['niplama'] ?? '')) !== $authNip) {
                            continue;
                        }
                        $mNorm = $normalizeOfficerName($m['nama'] ?? '');
                        $mCall = strtolower(trim((string)($m['panggilan'] ?? '')));
                        if (($mNorm !== '' && ($mNorm === $cNorm || str_contains($cNorm, $mNorm) || str_contains($mNorm, $cNorm)))
                            || ($mCall !== '' && strlen($mCall) >= 4 && ($cNorm === $mCall || str_contains($cNorm, $mCall)))) {
                            return true;
                        }
                    }
                }
                return false;
            };

            $replacedRows = \App\JadwalLayanan::with(['user', 'pengganti'])
                ->whereIn('grup', ['pst', 'ppid'])
                ->where('tanggal', '>=', $today)
                ->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNotNull('pengganti_nama')->where('pengganti_nama', '!=', '');
                    })->orWhereIn('status', ['Diganti', 'Digantikan']);
                })
                ->orderBy('tanggal', 'asc')
                ->orderBy('sesi', 'asc')
                ->get();

            foreach ($replacedRows as $rr) {
                $pName = trim((string)($rr->pengganti_nama ?? ($rr->pengganti->nama_lengkap ?? '')));
                if ($pName === '' && !empty($rr->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $rr->keterangan, $mPeng)) {
                    $pName = trim($mPeng[1]);
                }
                if ($pName === '') {
                    continue;
                }

                $pNip = $rr->pengganti ? trim((string)($rr->pengganti->niplama ?? '')) : '';
                $tglStr = $rr->tanggal instanceof \Carbon\Carbon ? $rr->tanggal->format('Y-m-d') : Carbon::parse($rr->tanggal)->format('Y-m-d');
                $tglLabel = Carbon::parse($tglStr)->locale('id')->translatedFormat('l, d F Y');
                $isPpidRow = ($rr->grup === 'ppid');
                $isFlRow = (!$isPpidRow && class_exists(\App\Support\PstRotationHelper::class))
                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($rr->niplama, $rr->nama)
                    : false;
                $jamLabel = ($rr->sesi == 2)
                    ? '13:00 - 15:30 WITA'
                    : (Carbon::parse($tglStr)->isFriday() ? '08:00 - 11:30 WITA' : '08:00 - 12:00 WITA');

                $entry = (object) [
                    'id'              => $rr->id,
                    'grup'            => $rr->grup,
                    'tanggal'         => $tglStr,
                    'tanggal_label'   => $tglLabel,
                    'is_today'        => ($tglStr === $today),
                    'sesi'            => (int)($rr->sesi ?: 1),
                    'jam_label'       => $jamLabel,
                    'kategori'        => $isPpidRow ? 'Petugas PPID' : ($isFlRow ? 'Frontliner PST' : 'Petugas Layanan PST'),
                    'is_frontliner'   => $isFlRow,
                    'nama_asal'       => $rr->nama,
                    'pengganti_nama'  => $pName,
                    'keterangan'      => $rr->keterangan,
                ];

                if ($matchesLoggedInUser($rr->pengganti_user_id, $pNip, $pName)) {
                    $myPstReplacementAssignments->push($entry);
                } elseif ($matchesLoggedInUser($rr->user_id, $rr->niplama, $rr->nama)) {
                    $myPstReplacedSchedules->push($entry);
                }
            }
        }

        $satpamOpDateLabel = $satpamOpDateLabel ?? Carbon::parse($today)->locale('id')->translatedFormat('l, d F Y');
        $satpamOffList = $satpamOffList ?? collect();
        $satpamIsPreCutoff = $satpamIsPreCutoff ?? false;

        $papanNarasi = class_exists(\App\Support\PapanNarasiHelper::class)
            ? \App\Support\PapanNarasiHelper::get()
            : [];
        $canEditPapanNarasi = $user && class_exists(\App\Support\PapanNarasiHelper::class)
            ? \App\Support\PapanNarasiHelper::canEdit($user)
            : false;
        $papanNarasiEditorLabel = $canEditPapanNarasi && class_exists(\App\Support\PapanNarasiHelper::class)
            ? \App\Support\PapanNarasiHelper::editRoleLabel($user)
            : '';

        return view('dashboard', compact(
            'userArr',
            'allTasks',
            'kegiatansSaya',
            'subKegiatansSaya',
            'jumlah_kegiatan',
            'jumlah_kegiatan_tim',
            'jumlah_rapat',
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
            'dressCode',
            'papanNarasi',
            'canEditPapanNarasi',
            'papanNarasiEditorLabel',
            'csPoolList',
            'satpamOpDateLabel',
            'satpamPrevDateLabel',
            'satpamOffList',
            'satpamIsPreCutoff',
            'canManageSatpam',
            'canManageCs',
            'canAbsenSatpam',
            'canManagePst',
            'myPstReplacementAssignments',
            'myPstReplacedSchedules',
            'agendaRole',
            'agendaRoleLabel',
            'canViewKepalaBpsTab'
        ));
    }

    /**
     * Simpan pembaruan Papan Narasi & Maklumat Pelayanan.
     * Hanya dapat diakses oleh Super Admin, Kepala BPS, Pegawai Madya, Tim Bagian Umum, & Sekretaris.
     */
    public function updatePapanNarasi(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        if (!\App\Support\PapanNarasiHelper::canEdit($user)) {
            $msg = 'Akses ditolak. Hanya Super Admin, Kepala BPS, Pegawai Madya, atau Pegawai Tim Bagian Umum yang dapat mengedit Papan Narasi.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'judul_papan'     => 'nullable|string|max:120',
            'subjudul_papan'  => 'nullable|string|max:120',
            'visi_badge'      => 'nullable|string|max:40',
            'visi_judul'      => 'nullable|string|max:240',
            'visi_teks'       => 'nullable|string|max:1500',
            'kartu_1_label'   => 'nullable|string|max:60',
            'kartu_1_judul'   => 'nullable|string|max:80',
            'kartu_1_teks'    => 'nullable|string|max:400',
            'kartu_2_label'   => 'nullable|string|max:60',
            'kartu_2_judul'   => 'nullable|string|max:80',
            'kartu_2_teks'    => 'nullable|string|max:400',
            'kartu_3_label'   => 'nullable|string|max:60',
            'kartu_3_judul'   => 'nullable|string|max:80',
            'kartu_3_teks'    => 'nullable|string|max:400',
            'maklumat_judul'  => 'nullable|string|max:150',
            'maklumat_teks'   => 'nullable|string|max:1500',
            'maklumat_lokasi' => 'nullable|string|max:200',
            'nilai_badge'     => 'nullable|string|max:40',
            'nilai_teks'      => 'nullable|string|max:800',
            'berakhlak_items' => 'nullable',
        ]);

        $saved = \App\Support\PapanNarasiHelper::save($validated, $user);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Papan Narasi & Maklumat Pelayanan berhasil diperbarui.',
                'data'    => $saved,
            ]);
        }

        return back()->with('success', 'Papan Narasi & Maklumat Pelayanan berhasil diperbarui.');
    }

    /**
     * Kembalikan isi Papan Narasi & Maklumat Pelayanan ke teks bawaan default.
     */
    public function resetPapanNarasi(Request $request)
    {
        $user = \App\Support\SsoAuth::user();
        if (!\App\Support\PapanNarasiHelper::canEdit($user)) {
            $msg = 'Akses ditolak. Anda tidak memiliki izin untuk mereset Papan Narasi.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return back()->with('error', $msg);
        }

        $defaults = \App\Support\PapanNarasiHelper::reset();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Papan Narasi berhasil dikembalikan ke konten bawaan.',
                'data'    => $defaults,
            ]);
        }

        return back()->with('success', 'Papan Narasi berhasil dikembalikan ke konten bawaan.');
    }
}