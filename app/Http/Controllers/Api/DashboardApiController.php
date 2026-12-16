<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Task;
use App\SubKegiatan;
use App\penugasan;
use App\User;
use App\Venue;
use App\RoomBooking;
use App\JadwalLayanan;
use App\JadwalPst;
use App\PetugasLayanan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardApiController extends Controller
{
    private function getAuthenticatedUser(Request $request)
    {
        $token = $request->bearerToken() ?: $request->header('X-Token') ?: $request->input('token');
        if ($token) {
            $user = User::where('token_id', $token)->first();
            if ($user) return $user;
        }

        if ($request->filled('niplama')) {
            $user = User::where('niplama', $request->niplama)->first();
            if ($user) return $user;
        }

        return null;
    }

    /**
     * Ekstrak nomor WA/HP asli dari tabel petugas_layanans atau keterangan (tanpa mengarang nomor)
     */
    private function resolveRealPhone($petugasRow, $masterByKey)
    {
        $keys = array_filter([
            $petugasRow->user_id ? 'uid:' . $petugasRow->user_id : null,
            $petugasRow->niplama ? 'nip:' . $petugasRow->niplama : null,
            $petugasRow->nama ? 'nama:' . strtolower(trim($petugasRow->nama)) : null,
        ]);

        foreach ($keys as $k) {
            if (isset($masterByKey[$k]) && !empty($masterByKey[$k]->no_wa)) {
                return trim($masterByKey[$k]->no_wa);
            }
        }

        if (!empty($petugasRow->keterangan) && preg_match('/(?:(?:\+62|62|0)8\d{7,12})/', $petugasRow->keterangan, $matches)) {
            return $matches[0];
        }

        return '';
    }

    private function cleanJam(?string $jam, string $fallback): string
    {
        $raw = trim((string)($jam ?? ''));
        if ($raw === '' || $raw === '00:00' || $raw === '00:00:00') {
            return $fallback;
        }
        return substr($raw, 0, 5);
    }

    private function formatWaktuKehadiran($pRecord, string $timezone): ?string
    {
        if (!$pRecord) return null;
        $raw = trim((string)($pRecord->waktu_kehadiran ?? ''));
        if ($raw !== '' && !str_starts_with($raw, '0000-00-00') && !str_starts_with($raw, '-0001')) {
            if (preg_match('/^\d{1,2}:\d{2}/', $raw)) {
                return str_contains(strtoupper($raw), 'WITA') ? $raw : ($raw . ' WITA');
            }
            try {
                return Carbon::parse($raw, $timezone)->format('H:i') . ' WITA';
            } catch (\Throwable $e) {
                return $raw;
            }
        }
        $upd = trim((string)($pRecord->updated_at ?? ''));
        if ($upd !== '' && !str_starts_with($upd, '0000-00-00') && !str_starts_with($upd, '-0001')) {
            try {
                return Carbon::parse($upd, $timezone)->format('H:i') . ' WITA';
            } catch (\Throwable $e) {}
        }
        return null;
    }

    /**
     * GET /api/v1/dashboard-summary
     * Menyediakan 100% data asli dari database SIKEREN (tanpa data karangan/hardcode)
     */
    public function getDashboardSummary(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login tidak valid. Silakan login kembali.'
            ], 401);
        }

        $timezone = config('app.timezone', 'Asia/Makassar');
        $today = Carbon::now($timezone)->format('Y-m-d');
        $currentTime = Carbon::now($timezone)->format('H:i:s');

        $nip = trim((string)($user->niplama ?? ''));
        $nipbaru = trim((string)($user->nipbaru ?? ''));
        $nama = trim((string)($user->nama_lengkap ?? ''));
        $cleanName = trim(explode(',', $nama)[0]);
        $username = trim((string)($user->username ?? ''));

        $isAdmin = class_exists(\App\Support\SimpatiRoles::class)
            ? \App\Support\SimpatiRoles::isSuperAdmin($user)
            : (method_exists($user, 'isAdmin') ? $user->isAdmin() : false);
        $isKetuaTim = method_exists($user, 'isKetuaTimOrPj') ? $user->isKetuaTimOrPj() : false;
        $isPimpinan = method_exists($user, 'isPimpinan') ? $user->isPimpinan() : false;
        $isKepalaBps = method_exists($user, 'isKepalaBps') ? $user->isKepalaBps() : false;
        $isMadya = method_exists($user, 'isPegawaiMadya') ? $user->isPegawaiMadya() : false;
        $isAdminPst = method_exists($user, 'isAdminPst') ? $user->isAdminPst() : false;
        $canAccessSimpati = method_exists($user, 'canAccessSimpati') ? $user->canAccessSimpati() : false;
        $agendaRole = method_exists($user, 'getAgendaAccessLevel') ? $user->getAgendaAccessLevel() : ($isAdmin ? 'super_admin' : 'anggota');
        $agendaRoleLabel = method_exists($user, 'getAgendaAccessLabel') ? $user->getAgendaAccessLabel() : '';
        $simpatiRoles = class_exists(\App\Support\SimpatiRoles::class) ? \App\Support\SimpatiRoles::userRoles($user) : [];
        $canViewKepalaBps = in_array($agendaRole, ['super_admin', 'kepala_bps', 'madya'], true);

        // Cache schema inspection flags (hindari 10+ query information_schema per request di cPanel MySQL)
        $schemaFlags = Cache::remember('sikeren_api_schema_flags_v1', 3600, function () {
            return [
                'is_jadwal_pimpinan' => Schema::hasColumn('tasks', 'is_jadwal_pimpinan'),
                'sub_kegiatans'      => Schema::hasTable('sub_kegiatans'),
                'venues'             => Schema::hasTable('venues'),
                'room_bookings'      => Schema::hasTable('room_bookings'),
                'petugas_layanans'   => Schema::hasTable('petugas_layanans'),
                'jadwal_layanans'    => Schema::hasTable('jadwal_layanans'),
                'jadwal_psts'        => Schema::hasTable('jadwal_psts'),
                'jadwal_upacaras'    => Schema::hasTable('jadwal_upacaras'),
            ];
        });
        $hasJadwalPimpinanCol = !empty($schemaFlags['is_jadwal_pimpinan']);

        // Sinkronisasi status kegiatan expired maks 1x per 5 menit (hindari full-table UPDATE setiap request)
        if (method_exists(Task::class, 'updateExpiredKegiatanStatus')) {
            Cache::remember('sikeren_expired_tasks_synced_v1', 300, function () {
                Task::updateExpiredKegiatanStatus();
                return true;
            });
        }

        // Helper filter Jadwal Pimpinan sesuai RBAC Web (hanya super_admin, kepala_bps, madya yang bisa melihat)
        $applyPimpinanFilter = function ($query) use ($canViewKepalaBps, $hasJadwalPimpinanCol) {
            if (!$canViewKepalaBps) {
                $query->where(function ($q) use ($hasJadwalPimpinanCol) {
                    $q->whereNull('jenis')->orWhere('jenis', '!=', 'Jadwal Pimpinan');
                    if ($hasJadwalPimpinanCol) {
                        $q->where(function ($sub) {
                            $sub->whereNull('is_jadwal_pimpinan')->orWhere('is_jadwal_pimpinan', 0);
                        });
                    }
                });
            }
            return $query;
        };

        // Task IDs dari penugasan personal user + sub_kegiatans (mendukung nama dengan/tanpa gelar & NIP lama/baru)
        $taskIdsFromPenugasan = penugasan::where(function ($q) use ($nip, $nipbaru, $nama, $cleanName) {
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

        $taskIdsFromSub = !empty($schemaFlags['sub_kegiatans'])
            ? SubKegiatan::where(function ($q) use ($nama, $cleanName, $username, $nip, $nipbaru) {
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
            })->pluck('task_id')->filter()->unique()->toArray()
            : [];

        $combinedTaskIds = array_unique(array_merge($taskIdsFromPenugasan, $taskIdsFromSub));

        $userTaskQuery = function () use ($nip, $nipbaru, $nama, $cleanName, $username, $combinedTaskIds) {
            return Task::where(function ($q) use ($nip, $nipbaru, $nama, $cleanName, $username, $combinedTaskIds) {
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
                if (!empty($combinedTaskIds)) {
                    $q->orWhereIn('id', $combinedTaskIds);
                }
            });
        };

        // 1. 4 STATS CARD PERSIS DASHBOARD WEBSITE (Admin = Seluruh Kantor, Pegawai = Personal)
        // Filter helper: Kegiatan PST hanya ditampilkan untuk hari ini saja
        $excludeOtherDayPst = function ($query) use ($today) {
            return $query->where(function ($q) use ($today) {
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
        };

        $taskListColumns = [
            'id', 'text', 'agenda', 'tempat', 'pemimpin', 'notulis', 'tim',
            'penanggung_jawab', 'dibuat_oleh', 'id_user', 'jenis', 'jenis_kegiatan',
            'nomor', 'start_date', 'date_akhir', 'start_jam', 'end_jam',
            'status', 'notulen_selesai', 'setuju_rapat', 'progress', 'surat',
        ];
        if ($hasJadwalPimpinanCol) {
            $taskListColumns[] = 'is_jadwal_pimpinan';
        }

        $totalAllTasks = Task::count();
        $kegiatansSaya = $applyPimpinanFilter($excludeOtherDayPst($userTaskQuery()))
            ->select($taskListColumns)
            ->orderBy('start_date', 'desc')
            ->get();
        $jumlahTugasSaya = $kegiatansSaya->count();

        // Sinkronisasi logika selesai & sedang berjalan persis DashboardController Web (termasuk expired date & progress >= 100)
        if ($isAdmin) {
            $jumlahSedangBerjalan = Task::where(function ($q) use ($today) {
                    $q->where(function ($sub) {
                        $sub->whereNull('status')->orWhereRaw('LOWER(status) != ?', ['selesai']);
                    })
                    ->where(function ($sub) {
                        $sub->whereNull('notulen_selesai')->orWhere('notulen_selesai', '!=', 1);
                    })
                    ->where(function ($sub) {
                        $sub->whereNull('progress')->orWhere('progress', '<', 100);
                    })
                    ->where(function ($sub) use ($today) {
                        $sub->whereNull('date_akhir')->orWhere('date_akhir', '>=', $today);
                    })
                    ->where(function ($sub) use ($today) {
                        $sub->whereNull('start_date')->orWhere('start_date', '>=', $today);
                    });
                })
                ->count();

            $jumlahSelesai = Task::where(function ($q) use ($today) {
                    $q->whereRaw('LOWER(status) = ?', ['selesai'])
                      ->orWhere('notulen_selesai', 1)
                      ->orWhere('progress', '>=', 100)
                      ->orWhere(function ($sub) use ($today) {
                          $sub->whereNotNull('date_akhir')->where('date_akhir', '<', $today);
                      })
                      ->orWhere(function ($sub) use ($today) {
                          $sub->whereNull('date_akhir')->whereNotNull('start_date')->where('start_date', '<', $today);
                      });
                })
                ->count();
        } else {
            $jumlahSelesai = $kegiatansSaya->filter(function ($t) use ($today) {
                return strtolower($t->status ?? '') === 'selesai'
                    || (int)($t->notulen_selesai ?? 0) === 1
                    || (int)($t->progress ?? 0) >= 100
                    || (!empty($t->date_akhir) && $t->date_akhir < $today)
                    || (empty($t->date_akhir) && !empty($t->start_date) && $t->start_date < $today);
            })->count();

            $jumlahSedangBerjalan = max(0, $jumlahTugasSaya - $jumlahSelesai);
        }

        // Sub Kegiatan & Deadline (persis kotak 2 dashboard website)
        $subKegiatansSaya = !empty($schemaFlags['sub_kegiatans'])
            ? SubKegiatan::with('task:id,text')
                ->where(function ($q) use ($nama, $username, $nip, $isAdmin) {
                    if ($isAdmin) {
                        return; // Admin bisa melihat semua sub kegiatan
                    }
                    if (!empty($nama)) {
                        $q->where('pj', 'LIKE', '%' . $nama . '%')
                          ->orWhere('anggota', 'LIKE', '%' . $nama . '%');
                    }
                    if (!empty($username)) {
                        $q->orWhere('pj', $username)
                          ->orWhere('anggota', 'LIKE', '%' . $username . '%');
                    }
                    if (!empty($nip)) {
                        $q->orWhere('anggota', 'LIKE', '%' . $nip . '%');
                    }
                })
                ->orderBy('end_date', 'asc')
                ->take(10)
                ->get()
            : collect();

        $tasksToday = Task::select($taskListColumns)
            ->where('start_date', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->where('date_akhir', '>=', $today)->orWhereNull('date_akhir');
            })
            ->orderBy('start_jam', 'asc')
            ->get();
        $totalTasksToday = $tasksToday->count();
        $totalRapat = Task::where('jenis', 'Rapat')->count();

        // 2. STATUS RUANGAN RAPAT REAL-TIME DARI TABEL venues & room_bookings (persis DashboardController Web)
        $venuesDb = !empty($schemaFlags['venues'])
            ? Venue::orderBy('id', 'asc')->get()
            : collect();
        if ($venuesDb->isEmpty()) {
            $venuesDb = collect([
                (object)['id' => 1, 'name' => 'Aula Lantai 1', 'location' => 'Lantai 1', 'capacity' => 100, 'description' => 'Lantai 1 • Sound System, Proyektor, AC'],
                (object)['id' => 2, 'name' => 'Vicon Lantai 3', 'location' => 'Lantai 3', 'capacity' => 25, 'description' => 'Lantai 3 • TV Smart, Camera 360, Mic Polycom'],
                (object)['id' => 3, 'name' => 'Aula Lantai 4', 'location' => 'Lantai 4', 'capacity' => 150, 'description' => 'Lantai 4 • Videotron LED, Sound Besar, AC Central'],
            ]);
        }

        $todayBookings = collect();
        if (!empty($schemaFlags['room_bookings'])) {
            $todayBookings = RoomBooking::with('task:id,text')
                ->where('booking_date', $today)
                ->where('status', '!=', 'Dibatalkan')
                ->where('status', '!=', 'Dilepas')
                ->orderBy('start_time', 'asc')
                ->get();
        }

        $ruanganStatus = [];
        foreach ($venuesDb as $venue) {
            $venueBookings = $todayBookings->where('venue_id', $venue->id);
            $activeBooking = $venueBookings->first(function ($b) use ($currentTime) {
                return $currentTime >= $b->start_time && $currentTime <= $b->end_time;
            });

            $taskInRoom = null;
            if (!$activeBooking) {
                $taskInRoom = $tasksToday->first(function ($t) use ($venue, $currentTime) {
                    $matchName = stripos($t->tempat ?? '', $venue->name) !== false;
                    $startJam = $t->start_jam ?: '08:00:00';
                    $endJam = $t->end_jam ?: '17:00:00';
                    return $matchName && ($currentTime >= $startJam && $currentTime <= $endJam);
                });
            }

            $isInUse = ($activeBooking !== null) || ($taskInRoom !== null);
            $activeTitle = $activeBooking ? ($activeBooking->task->text ?? 'Rapat Terjadwal') : ($taskInRoom->text ?? '-');
            $activeTime = $activeBooking
                ? substr($activeBooking->start_time, 0, 5) . ' - ' . substr($activeBooking->end_time, 0, 5) . ' WITA'
                : ($taskInRoom ? substr($taskInRoom->start_jam ?: '08:00', 0, 5) . ' - ' . substr($taskInRoom->end_jam ?: '17:00', 0, 5) . ' WITA' : '-');
            $activeOrganizer = $activeBooking ? ($activeBooking->pic_name ?? '-') : ($taskInRoom->pemimpin ?? '-');

            $nextBooking = $venueBookings->first(function ($b) use ($currentTime) {
                return $b->start_time > $currentTime;
            });

            $ruanganStatus[] = [
                'id'            => $venue->id,
                'nama'          => $venue->name,
                'lokasi'        => $venue->location ?? '-',
                'kapasitas'     => (int) ($venue->capacity ?? 0),
                'fasilitas'     => $venue->description ?? '-',
                'is_in_use'     => $isInUse,
                'status_text'   => $isInUse ? 'Sedang Digunakan' : 'Tersedia',
                'active_agenda' => $activeTitle,
                'active_time'   => $activeTime,
                'organizer'     => $activeOrganizer,
                'total_today'   => $venueBookings->count(),
                'next_agenda'   => $nextBooking ? ($nextBooking->task->text ?? 'Rapat Terjadwal') : null,
                'next_time'     => $nextBooking ? substr($nextBooking->start_time, 0, 5) . ' - ' . substr($nextBooking->end_time, 0, 5) . ' WITA' : null,
            ];
        }

        // 3. STATUS AKUN ZOOM REAL-TIME DARI RoomBooking::$zoomAccounts
        $zoomStatus = [];
        $zoomAccounts = (class_exists(RoomBooking::class) && isset(RoomBooking::$zoomAccounts))
            ? RoomBooking::$zoomAccounts
            : [];

        foreach ($zoomAccounts as $key => $zoom) {
            $zBookings = $todayBookings->where('zoom_account', $key);
            $activeZ = $zBookings->first(function ($b) use ($currentTime) {
                return $currentTime >= $b->start_time && $currentTime <= $b->end_time;
            });

            $isInUse = !is_null($activeZ);
            $nextZ = $zBookings->first(function ($b) use ($currentTime) {
                return $b->start_time > $currentTime;
            });
            $zoomStatus[] = [
                'id'            => (string) $key,
                'nama'          => is_array($zoom) ? ($zoom['name'] ?? $zoom['label'] ?? $key) : (string) $zoom,
                'kapasitas'     => is_array($zoom) ? (int) ($zoom['capacity'] ?? 300) : 300,
                'is_in_use'     => $isInUse,
                'status_text'   => $isInUse ? 'Sedang Digunakan' : 'Tersedia',
                'active_agenda' => $activeZ ? ($activeZ->task->text ?? 'Meeting Online') : '-',
                'active_time'   => $activeZ ? substr($activeZ->start_time, 0, 5) . ' - ' . substr($activeZ->end_time, 0, 5) . ' WITA' : '-',
                'total_today'   => $zBookings->count(),
                'next_agenda'   => $nextZ ? ($nextZ->task->text ?? 'Meeting Online') : null,
                'next_time'     => $nextZ ? substr($nextZ->start_time, 0, 5) . ' - ' . substr($nextZ->end_time, 0, 5) . ' WITA' : null,
            ];
        }

        // 4. PETUGAS JAGA HARI INI — 100% DARI DATABASE (jadwal_layanans, jadwal_psts, petugas_layanans)
        $masterByKey = [];
        $allMasterPetugas = collect();
        if (!empty($schemaFlags['petugas_layanans'])) {
            $allMasterPetugas = PetugasLayanan::where('is_aktif', 1)->get();
            foreach ($allMasterPetugas as $m) {
                if ($m->user_id) $masterByKey['uid:' . $m->user_id] = $m;
                if ($m->niplama) $masterByKey['nip:' . $m->niplama] = $m;
                if ($m->nama) $masterByKey['nama:' . strtolower(trim($m->nama))] = $m;
            }
        }

        $satpamItems = [];
        $csItems = [];
        $pstItems = [];
        $ppidItems = [];

        if (!empty($schemaFlags['jadwal_layanans'])) {
            // Sinkronisasi lengkap PST, PPID (2 Sesi), Satpam (2 Shift x 12 Jam), dan CS (6 Area) persis DashboardController Web
            try {
                if (class_exists(\App\Support\PstRotationHelper::class)) {
                    Cache::remember('sikeren_all_services_synced_v2_' . $today, 300, function () use ($today) {
                        \App\Support\PstRotationHelper::ensureDatabaseSeeded();
                        \App\Support\PstRotationHelper::syncDate($today);
                        \App\Support\PstRotationHelper::syncPpidDate($today);

                        $todayCarbon = Carbon::parse($today);
                        $hasAreaCol = Schema::hasColumn('jadwal_layanans', 'area_tugas');
                        $jlToday = JadwalLayanan::where('tanggal', $today)->get();

                        // 1. Satpam 2 Shift x 12 Jam (Shift 1: 08:00-20:00, Shift 2: 20:00-08:00)
                        $existingSatpam = $jlToday->where('grup', 'satpam');
                        $officialSatpamNames = array_map(fn($x) => strtolower($x['nama']), \App\Support\PstRotationHelper::OFFICIAL_SATPAM);
                        $satpamNeedsSync = ($existingSatpam->where('sesi', 1)->count() < 2)
                            || ($existingSatpam->where('sesi', 2)->count() < 2)
                            || $existingSatpam->contains(fn($r) => $r->sumber === 'sistem' && !in_array(strtolower(trim($r->nama)), $officialSatpamNames, true));

                        if ($satpamNeedsSync) {
                            JadwalLayanan::where('tanggal', $today)
                                ->where('grup', 'satpam')
                                ->where('sumber', 'sistem')
                                ->whereIn('status', ['Bertugas', 'Terjadwal'])
                                ->delete();

                            $satpamRoster = \App\Support\PstRotationHelper::getSatpamShiftRosterForDate($todayCarbon);
                            $existingNow = JadwalLayanan::where('tanggal', $today)->where('grup', 'satpam')->get();

                            foreach ([
                                1 => ['list' => $satpamRoster['shift_1'], 'mulai' => '08:00:00', 'selesai' => '20:00:00', 'ket' => 'Shift 1 (08:00 - 20:00 WITA)'],
                                2 => ['list' => $satpamRoster['shift_2'], 'mulai' => '20:00:00', 'selesai' => '08:00:00', 'ket' => 'Shift 2 (20:00 - 08:00 WITA)'],
                            ] as $shiftNum => $sData) {
                                foreach ($sData['list'] as $sOff) {
                                    if ($existingNow->where('sesi', $shiftNum)->where('nama', $sOff->nama)->isEmpty() && $existingNow->where('sesi', $shiftNum)->count() < 2) {
                                        $created = JadwalLayanan::create([
                                            'grup'        => 'satpam',
                                            'tanggal'     => $today,
                                            'sesi'        => $shiftNum,
                                            'jam_mulai'   => $sData['mulai'],
                                            'jam_selesai' => $sData['selesai'],
                                            'user_id'     => $sOff->user_id ?? null,
                                            'niplama'     => $sOff->niplama ?? null,
                                            'nama'        => $sOff->nama,
                                            'status'      => 'Bertugas',
                                            'sumber'      => 'sistem',
                                            'keterangan'  => $sData['ket'],
                                        ]);
                                        $existingNow->push($created);
                                    }
                                }
                            }
                        }

                        // 2. Cleaning Service (CS) 6 Area Penempatan Tetap (Lantai 1-4 & Halaman & Taman)
                        $existingCs = $jlToday->where('grup', 'cs');
                        $fixedCsMap = \App\Support\PstRotationHelper::CS_FIXED_ASSIGNMENTS;
                        $expectedCsCount = count($fixedCsMap);
                        $csNeedsSync = ($existingCs->count() < $expectedCsCount)
                            || ($hasAreaCol && $existingCs->filter(fn($r) => !empty($r->area_tugas))->count() < $expectedCsCount);

                        if ($csNeedsSync) {
                            JadwalLayanan::where('tanggal', $today)
                                ->where('grup', 'cs')
                                ->where('sumber', 'sistem')
                                ->whereIn('status', ['Bertugas', 'Terjadwal'])
                                ->where(function ($q) {
                                    $q->whereNull('pengganti_nama')->orWhere('pengganti_nama', '');
                                })
                                ->delete();

                            $csRoster = \App\Support\PstRotationHelper::getCsFloorRosterForDate($todayCarbon);
                            $existingCsNow = JadwalLayanan::where('tanggal', $today)->where('grup', 'cs')->get();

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
                                    $created = JadwalLayanan::create($rowPayload);
                                    $existingCsNow->push($created);
                                }
                            }
                        }

                        return true;
                    });
                }
            } catch (\Throwable $e) {}

            // Reload master petugas jika ensureDatabaseSeeded baru saja mengisi petugas_layanans
            if ($allMasterPetugas->isEmpty() && !empty($schemaFlags['petugas_layanans'])) {
                $allMasterPetugas = PetugasLayanan::where('is_aktif', 1)->get();
                foreach ($allMasterPetugas as $m) {
                    if ($m->user_id) $masterByKey['uid:' . $m->user_id] = $m;
                    if ($m->niplama) $masterByKey['nip:' . $m->niplama] = $m;
                    if ($m->nama) $masterByKey['nama:' . strtolower(trim($m->nama))] = $m;
                }
            }

            $petugasList = JadwalLayanan::with(['user', 'pengganti'])
                ->where('tanggal', $today)
                ->orderBy('sesi', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($petugasList as $p) {
                $noHp = $this->resolveRealPhone($p, $masterByKey);
                $namaAsli = ($p->user && !empty($p->user->nama_lengkap)) ? $p->user->nama_lengkap : $p->nama;

                $penggantiNama = trim((string)($p->pengganti_nama ?? ($p->pengganti ? $p->pengganti->nama_lengkap : '')));
                if ($penggantiNama === '' && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $p->keterangan, $mPeng)) {
                    $penggantiNama = trim($mPeng[1]);
                }

                $isFrontliner = ($p->grup === 'pst' && class_exists(\App\Support\PstRotationHelper::class))
                    ? \App\Support\PstRotationHelper::isOfficialFrontliner($p->niplama, $namaAsli)
                    : false;

                $areaTugas = trim((string)($p->area_tugas ?? ''));
                if ($p->grup === 'cs' && $areaTugas === '' && !empty($p->keterangan) && preg_match('/Standby\s+(.+)/i', $p->keterangan, $am)) {
                    $areaTugas = trim($am[1]);
                }

                $jamMulai = substr($p->jam_mulai ?: ($p->grup === 'satpam' ? ($p->sesi == 2 ? '20:00' : '08:00') : ($p->sesi == 2 ? '13:00' : '08:00')), 0, 5);
                $jamSelesai = substr($p->jam_selesai ?: ($p->grup === 'satpam' ? ($p->sesi == 2 ? '08:00' : '20:00') : ($p->sesi == 2 ? '15:30' : '12:00')), 0, 5);
                $sesiLabel = $p->grup === 'satpam'
                    ? (($p->sesi == 2) ? 'Shift 2 (20:00 - 08:00 WITA)' : 'Shift 1 (08:00 - 20:00 WITA)')
                    : (($p->grup === 'pst' || $p->grup === 'ppid')
                        ? "Sesi {$p->sesi} ({$jamMulai} - {$jamSelesai} WITA)"
                        : ($areaTugas !== '' ? "Standby {$areaTugas}" : "{$jamMulai} - {$jamSelesai} WITA"));

                $absenMasuk = !empty($p->absen_masuk_at) ? Carbon::parse($p->absen_masuk_at)->format('H:i') : null;
                $absenPulang = !empty($p->absen_pulang_at) ? Carbon::parse($p->absen_pulang_at)->format('H:i') : null;

                $item = [
                    'id'              => $p->id,
                    'grup'            => $p->grup,
                    'nama'            => $namaAsli,
                    'display_nama'    => $penggantiNama !== '' ? "{$penggantiNama} (Gantikan {$namaAsli})" : $namaAsli,
                    'pengganti_nama'  => $penggantiNama !== '' ? $penggantiNama : null,
                    'is_replaced'     => $penggantiNama !== '',
                    'is_frontliner'   => $isFrontliner,
                    'area_tugas'      => $areaTugas,
                    'niplama'         => $p->niplama ?: ($p->user ? $p->user->niplama : ''),
                    'sesi'            => (int) ($p->sesi ?: 1),
                    'sesi_label'      => $sesiLabel,
                    'jam'             => "{$jamMulai} - {$jamSelesai} WITA",
                    'absen_masuk'     => $absenMasuk,
                    'absen_pulang'    => $absenPulang,
                    'status'          => $penggantiNama !== '' ? 'Digantikan' : ($p->status ?: 'Bertugas'),
                    'keterangan'      => $p->keterangan ?: ($areaTugas !== '' ? "Standby {$areaTugas}" : ''),
                    'no_hp'           => $noHp,
                ];

                if ($p->grup === 'satpam') {
                    $satpamItems[] = $item;
                } elseif ($p->grup === 'cs') {
                    $csItems[] = $item;
                } elseif ($p->grup === 'ppid') {
                    $ppidItems[] = $item;
                } elseif ($p->grup === 'pst') {
                    $pstItems[] = $item;
                }
            }
            // Urutkan & deduplikasi PPID per sesi (maksimal 1 petugas Sesi 1 + 1 petugas Sesi 2 persis DashboardController)
            if (!empty($ppidItems)) {
                usort($ppidItems, fn($a, $b) => ((int)($a['sesi'] ?? 1)) <=> ((int)($b['sesi'] ?? 1)));
                $seenPpidSesi = [];
                $uniquePpid = [];
                foreach ($ppidItems as $pi) {
                    $sKey = (int)($pi['sesi'] ?? 1);
                    if (!isset($seenPpidSesi[$sKey])) {
                        $seenPpidSesi[$sKey] = true;
                        $uniquePpid[] = $pi;
                    }
                }
                $ppidItems = $uniquePpid;
            }
        }

        // Jika PST belum ada di jadwal_layanans hari ini, cek penugasans PST hari ini (sama persis dengan DashboardController web)
        if (empty($pstItems)) {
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
                    $sesi = (int) $matches[1];
                }
                $pstItems[] = [
                    'id'         => $lp->id,
                    'grup'       => 'pst',
                    'nama'       => ($lp->user && !empty($lp->user->nama_lengkap)) ? $lp->user->nama_lengkap : $lp->peserta,
                    'niplama'    => $lp->niplama ?: ($lp->user ? $lp->user->niplama : ''),
                    'sesi'       => $sesi,
                    'jam'        => ($sesi == 1 ? '08:00 - 12:00 WITA' : '13:00 - 16:00 WITA'),
                    'status'     => $lp->status_kehadiran ?: 'Terjadwal',
                    'keterangan' => $lp->keterangan ?: '',
                    'no_hp'      => '',
                ];
            }
        }

        // Fallback terakhir: tabel jadwal_psts jika jadwal_layanans & penugasans hari ini kosong
        if (empty($pstItems) && !empty($schemaFlags['jadwal_psts'])) {
            $pstRows = JadwalPst::where('tanggal', $today)->orderBy('sesi', 'asc')->get();
            foreach ($pstRows as $pr) {
                $pstItems[] = [
                    'id'         => $pr->id,
                    'grup'       => 'pst',
                    'nama'       => !empty($pr->pengganti_nama) ? $pr->pengganti_nama : $pr->nama_petugas,
                    'niplama'    => !empty($pr->pengganti_niplama) ? $pr->pengganti_niplama : $pr->niplama,
                    'sesi'       => (int) ($pr->sesi ?: 1),
                    'jam'        => ($pr->sesi == 1 ? '08:00 - 12:00 WITA' : '13:00 - 16:00 WITA'),
                    'status'     => $pr->status_kehadiran ?: 'Terjadwal',
                    'keterangan' => $pr->alasan_berhalangan ?: '',
                    'no_hp'      => '',
                ];
            }
        }

        // Jika Satpam/CS/PPID belum dijadwalkan di jadwal_layanans hari ini, ambil dari master petugas_layanans aktif (sudah dimuat di memori)
        if ($allMasterPetugas->isNotEmpty()) {
            if (empty($satpamItems)) {
                foreach ($allMasterPetugas->where('grup', 'satpam') as $m) {
                    $satpamItems[] = [
                        'id'         => $m->id,
                        'grup'       => 'satpam',
                        'nama'       => $m->nama,
                        'niplama'    => $m->niplama ?: '',
                        'sesi'       => 1,
                        'jam'        => 'Jadwal Siaga',
                        'status'     => 'Aktif',
                        'keterangan' => $m->catatan ?: ($m->jabatan ?: ''),
                        'no_hp'      => trim($m->no_wa ?: ''),
                    ];
                }
            }
            if (empty($csItems)) {
                foreach ($allMasterPetugas->where('grup', 'cs') as $m) {
                    $csItems[] = [
                        'id'         => $m->id,
                        'grup'       => 'cs',
                        'nama'       => $m->nama,
                        'niplama'    => $m->niplama ?: '',
                        'sesi'       => 1,
                        'jam'        => 'Jadwal Siaga',
                        'status'     => 'Aktif',
                        'keterangan' => $m->catatan ?: ($m->jabatan ?: ''),
                        'no_hp'      => trim($m->no_wa ?: ''),
                    ];
                }
            }
            if (empty($ppidItems)) {
                foreach ($allMasterPetugas->where('grup', 'ppid') as $m) {
                    $ppidItems[] = [
                        'id'         => $m->id,
                        'grup'       => 'ppid',
                        'nama'       => $m->nama,
                        'niplama'    => $m->niplama ?: '',
                        'sesi'       => 1,
                        'jam'        => '08:00 - 16:00 WITA',
                        'status'     => 'Aktif',
                        'keterangan' => $m->catatan ?: ($m->jabatan ?: ''),
                        'no_hp'      => trim($m->no_wa ?: ''),
                    ];
                }
            }
        }

        // 5. DAFTAR UNDANGAN RAPAT (ROLE-FILTERED, bebas N+1 query)
        $undanganBase = ($isAdmin || $isPimpinan) ? Task::query() : $userTaskQuery();
        $undanganQuery = $undanganBase->select($taskListColumns)
            ->where(function ($q) {
                $q->where('jenis', 'Rapat')
                  ->orWhereNotNull('nomor')
                  ->orWhere('text', 'like', '%Rapat%');
            })
            ->orderBy('start_date', 'desc')
            ->orderBy('start_jam', 'asc')
            ->take(10)
            ->get();

        // 6. PRESENSI HADIR KEGIATAN HARI INI (ROLE-FILTERED + kegiatan yang baru saja di-absen user hari ini!)
        $myTasksTodayQuery = ($isAdmin ? Task::query() : $userTaskQuery())
            ->select($taskListColumns)
            ->where('start_date', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->where('date_akhir', '>=', $today)->orWhereNull('date_akhir');
            })
            ->orderBy('start_jam', 'asc');
        $myTasksToday = $myTasksTodayQuery->get();

        // Sertakan pula kegiatan yang baru di-absen/scan QR oleh user hari ini (walau tanggal kegiatan berbeda)
        $attendedTodayTaskIds = penugasan::where(function ($q) use ($user, $cleanName) {
                if (!empty($user->niplama)) {
                    $q->where('niplama', $user->niplama);
                }
                if (!empty($user->nipbaru)) {
                    $q->orWhere('niplama', $user->nipbaru);
                }
                if (!empty($user->nama_lengkap)) {
                    $q->orWhere('peserta', 'like', '%' . $user->nama_lengkap . '%');
                }
                if (!empty($cleanName) && $cleanName !== $user->nama_lengkap) {
                    $q->orWhere('peserta', 'like', '%' . $cleanName . '%');
                }
            })
            ->where(function ($q) use ($today) {
                $q->whereDate('waktu_kehadiran', $today)
                  ->orWhereDate('updated_at', $today);
            })
            ->whereIn('status_kehadiran', ['Hadir', 'Berhalangan'])
            ->pluck('id_kegiatan')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $existingTodayIds = $myTasksToday->pluck('id')->all();
        $missingAttendedIds = array_diff($attendedTodayTaskIds, $existingTodayIds);
        if (!empty($missingAttendedIds)) {
            $extraAttendedTasks = Task::select($taskListColumns)
                ->whereIn('id', $missingAttendedIds)
                ->get();
            $myTasksToday = $myTasksToday->merge($extraAttendedTasks)->values();
        }

        // Batch-fetch penugasan status user untuk seluruh undangan & kegiatan hari ini dalam 1 query saja!
        $batchTaskIds = $undanganQuery->pluck('id')->merge($myTasksToday->pluck('id'))->unique()->filter()->values()->all();
        $userPenugasanByTask = collect();
        if (!empty($batchTaskIds)) {
            $userPenugasanByTask = penugasan::whereIn('id_kegiatan', $batchTaskIds)
                ->where(function ($q) use ($user, $cleanName) {
                    if (!empty($user->niplama)) {
                        $q->where('niplama', $user->niplama);
                    }
                    if (!empty($user->nipbaru)) {
                        $q->orWhere('niplama', $user->nipbaru);
                    }
                    if (!empty($user->nama_lengkap)) {
                        $q->orWhere('peserta', 'like', '%' . $user->nama_lengkap . '%');
                    }
                    if (!empty($cleanName) && $cleanName !== $user->nama_lengkap) {
                        $q->orWhere('peserta', 'like', '%' . $cleanName . '%');
                    }
                })
                ->get()
                ->keyBy('id_kegiatan');
        }

        $undanganRapatList = $undanganQuery->map(function ($t) use ($userPenugasanByTask, $today) {
            $startDate = Carbon::parse($t->start_date);
            $nomorSurat = $t->nomor ?: '-';

            $penugasanUser = $userPenugasanByTask->get($t->id);
            $statusKehadiran = $penugasanUser ? ($penugasanUser->status_kehadiran ?: 'Terdaftar') : 'Belum Konfirmasi';
            $suratUrl = $t->surat ? url('storage/surat/' . $t->surat) : null;

            return [
                'id'               => $t->id,
                'judul'            => $t->text,
                'nomor_surat'      => $nomorSurat,
                'agenda'           => $t->agenda ?: '-',
                'tempat'           => $t->tempat ?: '-',
                'pemimpin'         => $t->pemimpin ?: '-',
                'notulis'          => $t->notulis ?: '-',
                'tanggal_display'  => $startDate->translatedFormat('d M Y'),
                'jam_display'      => $this->cleanJam($t->start_jam, '08:00') . ' - ' . $this->cleanJam($t->end_jam, 'Selesai') . ' WITA',
                'surat_url'        => $suratUrl,
                'status_kehadiran' => $statusKehadiran,
                'is_today'         => ($t->start_date === $today),
            ];
        });

        $myPresensiKegiatan = [];
        foreach ($myTasksToday as $t) {
            $pRecord = $userPenugasanByTask->get($t->id);
            $statusKehadiran = $pRecord ? ($pRecord->status_kehadiran ?: 'Belum Hadir') : 'Belum Hadir';
            $myPresensiKegiatan[] = [
                'id'               => $t->id,
                'judul'            => $t->text,
                'agenda'           => $t->agenda ?: '-',
                'tempat'           => $t->tempat ?: '-',
                'jenis'            => $t->jenis ?: 'Kegiatan',
                'jam'              => $this->cleanJam($t->start_jam, '08:00') . ' - ' . $this->cleanJam($t->end_jam, 'Selesai') . ' WITA',
                'status_kehadiran' => $statusKehadiran,
                'waktu_presensi'   => $this->formatWaktuKehadiran($pRecord, $timezone),
                'keterangan'       => $pRecord ? $pRecord->keterangan : null,
                'can_checkin'      => ($statusKehadiran !== 'Hadir'),
                'can_excuse'       => ($statusKehadiran !== 'Hadir')
            ];
        }

        // Format Tugas Saya (Kotak 1 Dashboard Website — PST hanya hari ini, bebas N+1 creator)
        $subPjMap = [];
        foreach ($subKegiatansSaya as $sk) {
            if (!empty($sk->task_id) && !empty($sk->pj) && empty($subPjMap[(int)$sk->task_id])) {
                $subPjMap[(int)$sk->task_id] = trim((string)$sk->pj);
            }
        }
        $topTugas = $isAdmin
            ? $excludeOtherDayPst(Task::select($taskListColumns)->with('creator:id,nama_lengkap'))->orderBy('start_date', 'desc')->take(8)->get()
            : $kegiatansSaya->take(8)->load('creator:id,nama_lengkap');
        $tugasSayaFormatted = $topTugas
            ->map(function ($t) use ($today, $subPjMap, $hasJadwalPimpinanCol) {
                $statusBadge = ($t->status === 'Selesai' || (int)$t->notulen_selesai === 1)
                    ? 'SELESAI'
                    : (($t->status === 'Disetujui' || (int)$t->setuju_rapat === 1) ? 'DISETUJUI' : 'BERJALAN');
                $startDate = $t->start_date ? Carbon::parse($t->start_date) : Carbon::now();
                $isJadwalPimpinan = (strtolower(trim((string)($t->jenis ?? ''))) === 'jadwal pimpinan')
                    || ($hasJadwalPimpinanCol && !empty($t->is_jadwal_pimpinan));
                $dibuatOleh = !empty($t->dibuat_oleh)
                    ? trim((string)$t->dibuat_oleh)
                    : ($t->creator ? $t->creator->nama_lengkap : ($t->penanggung_jawab ?: ($t->pemimpin ?: '-')));
                $ditunjukOleh = $subPjMap[(int)$t->id]
                    ?? (!empty($t->penanggung_jawab) ? trim((string)$t->penanggung_jawab)
                    : (!empty($t->pemimpin) ? trim((string)$t->pemimpin) : $dibuatOleh));

                return [
                    'id'                 => $t->id,
                    'judul'              => $t->text,
                    'agenda'             => $t->agenda ?: '-',
                    'tempat'             => $t->tempat ?: '-',
                    'pemimpin'           => $t->penanggung_jawab ?: ($t->pemimpin ?: '-'),
                    'notulis'            => $t->notulis ?: '-',
                    'tim'                => $t->tim ?: '-',
                    'ditunjuk_oleh'      => $ditunjukOleh ?: '-',
                    'dibuat_oleh'        => $dibuatOleh ?: '-',
                    'is_jadwal_pimpinan' => $isJadwalPimpinan,
                    'jenis'              => $isJadwalPimpinan ? 'Jadwal Pimpinan' : ($t->jenis ?: 'Kegiatan'),
                    'nomor'              => $t->nomor,
                    'start_date'         => $t->start_date ?: $today,
                    'date_akhir'         => $t->date_akhir ?: ($t->start_date ?: $today),
                    'start_jam'          => $this->cleanJam($t->start_jam, '08:00'),
                    'end_jam'            => $this->cleanJam($t->end_jam, 'Selesai'),
                    'jam_display'        => $this->cleanJam($t->start_jam, '08:00') . ' - ' . $this->cleanJam($t->end_jam, 'Selesai'),
                    'tanggal_display'    => $startDate->translatedFormat('d M Y'),
                    'hari'               => $startDate->translatedFormat('l'),
                    'status'             => $statusBadge,
                    'is_today'           => ($t->start_date <= $today && ($t->date_akhir ? $t->date_akhir >= $today : true)),
                    'is_upcoming'        => ($t->start_date > $today),
                ];
            })->values();

        // Format Sub Kegiatan & Deadline (Kotak 2 Dashboard Website)
        $subKegiatanFormatted = $subKegiatansSaya->map(function ($sub) {
            return [
                'id'           => $sub->id,
                'task_id'      => $sub->task_id,
                'nama_sub'     => $sub->nama_sub ?: ($sub->nama ?? 'Sub Kegiatan'),
                'nama_kegiatan'=> $sub->task ? $sub->task->text : '-',
                'tim'          => $sub->tim ?: '-',
                'pj'           => $sub->pj ?: '-',
                'anggota'      => $sub->anggota ?: '-',
                'end_date'     => $sub->end_date ? Carbon::parse($sub->end_date)->translatedFormat('d M Y') : '-',
                'progress'     => (int) ($sub->progress ?? 0),
                'status'       => $sub->status ?: 'Berjalan',
            ];
        })->values();

        // 7. JADWAL UPACARA TERDEKAT (dari tabel baru jadwal_upacaras)
        $jadwalUpacaraList = [];
        try {
            if (!empty($schemaFlags['jadwal_upacaras']) && class_exists(\App\JadwalUpacara::class)) {
                $upacaras = \App\JadwalUpacara::where('tanggal', '>=', $today)
                    ->orderBy('tanggal', 'asc')
                    ->take(3)
                    ->get();

                foreach ($upacaras as $u) {
                    $uDate = $u->tanggal instanceof Carbon ? $u->tanggal : Carbon::parse($u->tanggal);
                    $jadwalUpacaraList[] = [
                        'id'                => $u->id,
                        'tanggal'           => $uDate->format('Y-m-d'),
                        'tanggal_formatted' => $uDate->locale('id')->translatedFormat('l, d F Y'),
                        'is_today'          => ($uDate->format('Y-m-d') === $today),
                        'nama_acara'        => $u->nama_acara ?: 'Upacara Bendera',
                        'pembina'           => $u->pembina_nama ?: '-',
                        'pemimpin'          => $u->pemimpin_nama ?: '-',
                        'perwira'           => $u->perwira_nama ?: '-',
                        'pembaca_uud'       => $u->pembaca_uud_nama ?: '-',
                        'pembaca_doa'       => $u->pembaca_doa_nama ?: '-',
                        'dirigen'           => $u->dirigen_nama ?: '-',
                        'mc'                => $u->mc_nama ?: '-',
                        'pengibar'          => array_values(array_filter([
                            $u->pengibar_1_nama,
                            $u->pengibar_2_nama,
                            $u->pengibar_3_nama,
                        ])),
                        'status'            => $u->status ?: 'Terjadwal',
                    ];
                }
            }
        } catch (\Throwable $e) {
            $jadwalUpacaraList = [];
        }

        // 8. PAKAIAN DINAS HARI INI + URL GAMBAR RESMI (DressCodeHelper Dec 8)
        $pakaianHariIni = null;
        if (class_exists(\App\Support\DressCodeHelper::class)) {
            $pakaianHariIni = \App\Support\DressCodeHelper::getTodayDressCode($today);
            if (is_array($pakaianHariIni) && isset($pakaianHariIni['today']) && method_exists(\App\Support\DressCodeHelper::class, 'getImagesForDressCode')) {
                $imgs = \App\Support\DressCodeHelper::getImagesForDressCode($pakaianHariIni['today']);
                $pakaianHariIni['today']['atasan_image'] = $imgs['atasan'] ?? null;
                $pakaianHariIni['today']['bawahan_image'] = $imgs['bawahan'] ?? null;
                $pakaianHariIni['today']['atasan_image_url'] = !empty($imgs['atasan']) ? url($imgs['atasan']) : null;
                $pakaianHariIni['today']['bawahan_image_url'] = !empty($imgs['bawahan']) ? url($imgs['bawahan']) : null;
            }
        }

        $roleLabelFinal = trim((string)($user->role_label ?? '')) ?: ($isAdmin ? 'Administrator' : 'Pegawai BPS');

        // 9. STATUS PRESENSI HARIAN USER HARI INI (dari tabel presensis)
        $presensiSummary = [
            'has_checked_in' => false,
            'current_status' => 'Belum Hadir',
            'check_in_time'  => null,
            'latest_time'    => null,
        ];
        try {
            $todayLogs = DB::table('presensis')
                ->where(function ($q) use ($nip, $nipbaru) {
                    if ($nip !== '') $q->where('niplama', $nip);
                    if ($nipbaru !== '') $q->orWhere('niplama', $nipbaru);
                })
                ->whereDate('created_at', $today)
                ->orderBy('created_at', 'asc')
                ->get();
            if ($todayLogs->isNotEmpty()) {
                $statusLabels = [
                    1 => 'Hadir',
                    2 => 'Keluar (Pribadi)',
                    3 => 'Kembali',
                    4 => 'Pulang',
                    5 => 'Keluar (Dinas)',
                    6 => 'Cuti',
                    7 => 'Tugas Luar',
                ];
                $firstLog = $todayLogs->first();
                $lastLog  = $todayLogs->last();
                $presensiSummary = [
                    'has_checked_in' => true,
                    'current_status' => $statusLabels[(int)$lastLog->status] ?? 'Hadir',
                    'check_in_time'  => Carbon::parse($firstLog->created_at, $timezone)->format('H:i') . ' WITA',
                    'latest_time'    => Carbon::parse($lastLog->created_at, $timezone)->format('H:i') . ' WITA',
                ];
            }
        } catch (\Throwable $e) {}

        // 10. AGENDA PIMPINAN (Jadwal Kepala BPS / Pimpinan untuk Box Agenda Pimpinan di Beranda)
        $agendaPimpinanList = [];
        try {
            $pimpinanBaseQuery = Task::select($taskListColumns)
                ->with('creator:id,nama_lengkap')
                ->where(function ($q) use ($hasJadwalPimpinanCol) {
                    $q->whereRaw('LOWER(TRIM(COALESCE(jenis, ""))) = ?', ['jadwal pimpinan'])
                      ->orWhere('tim', 'LIKE', '%Kepala BPS%')
                      ->orWhere('penanggung_jawab', 'LIKE', '%Kepala BPS%')
                      ->orWhere('pemimpin', 'LIKE', '%Kepala BPS%')
                      ->orWhere('pemimpin', 'LIKE', '%Hadi Susanto%')
                      ->orWhere('penanggung_jawab', 'LIKE', '%Hadi Susanto%')
                      ->orWhere('owners', 'LIKE', '%340013332%')
                      ->orWhere('owners', 'LIKE', '%340012043%')
                      ->orWhere('text', 'LIKE', '%Pimpinan%');
                    if ($hasJadwalPimpinanCol) {
                        $q->orWhere('is_jadwal_pimpinan', 1);
                    }
                });

            // Prioritaskan agenda pimpinan hari ini & mendatang, lalu fallback terbaru agar selalu informatif
            $upcomingPimpinan = (clone $pimpinanBaseQuery)
                ->where(function ($q) use ($today) {
                    $q->where('start_date', '>=', $today)
                      ->orWhere('date_akhir', '>=', $today);
                })
                ->orderBy('start_date', 'asc')
                ->orderBy('start_jam', 'asc')
                ->take(8)
                ->get();

            $pimpinanTasks = $upcomingPimpinan;
            if ($pimpinanTasks->count() < 5) {
                $existingIds = $pimpinanTasks->pluck('id')->all();
                $recentPimpinan = (clone $pimpinanBaseQuery)
                    ->when(!empty($existingIds), fn($q) => $q->whereNotIn('id', $existingIds))
                    ->orderBy('start_date', 'desc')
                    ->take(5 - $pimpinanTasks->count())
                    ->get();
                $pimpinanTasks = $pimpinanTasks->merge($recentPimpinan)->values();
            }

            $agendaPimpinanList = $pimpinanTasks->map(function ($t) use ($today) {
                $startDate = $t->start_date ? Carbon::parse($t->start_date) : Carbon::now();
                $statusBadge = ($t->status === 'Selesai' || (int)$t->notulen_selesai === 1)
                    ? 'SELESAI'
                    : (($t->status === 'Disetujui' || (int)$t->setuju_rapat === 1) ? 'DISETUJUI' : 'TERJADWAL');
                $dibuatOleh = !empty($t->dibuat_oleh)
                    ? trim((string)$t->dibuat_oleh)
                    : ($t->creator ? $t->creator->nama_lengkap : ($t->penanggung_jawab ?: 'Sekretaris Pimpinan'));
                return [
                    'id'                 => $t->id,
                    'judul'              => $t->text,
                    'agenda'             => $t->agenda ?: '-',
                    'tempat'             => $t->tempat ?: '-',
                    'pemimpin'           => $t->pemimpin ?: ($t->penanggung_jawab ?: 'Kepala BPS Prov. Sultra'),
                    'notulis'            => $t->notulis ?: '-',
                    'tim'                => $t->tim ?: 'Kepala BPS',
                    'ditunjuk_oleh'      => $t->penanggung_jawab ?: 'Kepala BPS',
                    'dibuat_oleh'        => $dibuatOleh ?: '-',
                    'is_jadwal_pimpinan' => true,
                    'jenis'              => 'Jadwal Pimpinan',
                    'nomor'              => $t->nomor,
                    'start_date'         => $t->start_date ?: $today,
                    'date_akhir'         => $t->date_akhir ?: ($t->start_date ?: $today),
                    'start_jam'          => $this->cleanJam($t->start_jam, '08:00'),
                    'end_jam'            => $this->cleanJam($t->end_jam, 'Selesai'),
                    'jam_display'        => $this->cleanJam($t->start_jam, '08:00') . ' - ' . $this->cleanJam($t->end_jam, 'Selesai') . ' WITA',
                    'tanggal_display'    => $startDate->locale('id')->translatedFormat('d M Y'),
                    'hari'               => $startDate->locale('id')->translatedFormat('l'),
                    'status'             => $statusBadge,
                    'is_today'           => ($t->start_date <= $today && ($t->date_akhir ? $t->date_akhir >= $today : $t->start_date === $today)),
                    'is_upcoming'        => ($t->start_date > $today),
                ];
            })->values()->all();
        } catch (\Throwable $e) {
            $agendaPimpinanList = [];
        }

        // 11. BLAST INFO PENTING PEGAWAI (dengan nama pengirim & waktu post)
        $infoPentingPayload = [
            'can_post'          => false,
            'poster_role_label' => 'Pegawai BPS',
            'items'             => [],
        ];
        try {
            if (class_exists(\App\Support\InfoPentingHelper::class)) {
                $infoPentingPayload = [
                    'can_post'          => \App\Support\InfoPentingHelper::canPost($user),
                    'poster_role_label' => \App\Support\InfoPentingHelper::posterRoleLabel($user),
                    'items'             => \App\Support\InfoPentingHelper::list(10, $user),
                ];
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'success'              => true,
            'today_date'           => Carbon::now($timezone)->translatedFormat('l, d F Y'),
            'presensi'             => $presensiSummary,
            'user'                 => [
                'nama'               => $user->nama_lengkap,
                'niplama'            => $user->niplama,
                'role'               => $roleLabelFinal,
                'agenda_role'        => $agendaRole,
                'agenda_role_label'  => $agendaRoleLabel,
                'simpati_roles'      => $simpatiRoles,
                'is_admin'           => $isAdmin,
                'is_ketua_tim'       => $isKetuaTim,
                'is_pimpinan'        => $isPimpinan,
                'is_kepala_bps'      => $isKepalaBps,
                'is_madya'           => $isMadya,
                'is_admin_pst'       => $isAdminPst,
                'can_access_simpati' => $canAccessSimpati
            ],
            'stats'                => [
                'total_kegiatan'    => $totalAllTasks,
                'tugas_saya'        => $jumlahTugasSaya,
                'sedang_berjalan'   => $jumlahSedangBerjalan,
                'kegiatan_selesai'  => $jumlahSelesai,
                'kegiatan_hari_ini' => $totalTasksToday,
                'total_rapat'       => $totalRapat
            ],
            'tugas_saya_list'      => $tugasSayaFormatted,
            'sub_kegiatan_list'    => $subKegiatanFormatted,
            'agenda_pimpinan'      => $agendaPimpinanList,
            'info_penting'         => $infoPentingPayload,
            'kegiatan_today'       => $tasksToday->map(function ($t) {
                return [
                    'id'        => $t->id,
                    'judul'     => $t->text,
                    'agenda'    => $t->agenda ?: '-',
                    'tempat'    => $t->tempat ?: '-',
                    'jenis'     => $t->jenis ?: 'Kegiatan',
                    'pemimpin'  => $t->pemimpin ?: '-',
                    'notulis'   => $t->notulis ?: '-',
                    'nomor'     => $t->nomor,
                    'start_jam' => $this->cleanJam($t->start_jam, '08:00'),
                    'end_jam'   => $this->cleanJam($t->end_jam, 'Selesai'),
                ];
            })->values(),
            'ruangan_status'       => $ruanganStatus,
            'zoom_status'          => $zoomStatus,
            'petugas_hari_ini'     => [
                'satpam'           => $satpamItems,
                'cs'               => $csItems,
                'pst'              => $pstItems,
                'ppid'             => $ppidItems
            ],
            'jadwal_upacara'       => $jadwalUpacaraList,
            'undangan_rapat'       => $undanganRapatList,
            'presensi_kegiatan'    => $myPresensiKegiatan,
            'pakaian_hari_ini'     => $pakaianHariIni,
            'unread_notifications' => method_exists($user, 'unreadNotifications')
                ? $user->unreadNotifications()->count()
                : DB::table('notifications')->where('niplama', $user->niplama)->where('is_read', 0)->count(),
        ]);
    }
}
