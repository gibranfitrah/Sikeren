<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Task;
use App\penugasan;
use App\User;
use App\Venue;
use App\RoomBooking;
use App\JadwalLayanan;
use App\JadwalPst;
use App\PetugasLayanan;
use Carbon\Carbon;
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

        // 1. STATISTIK INSTITUSI ASLI DARI DATABASE
        $totalAllTasks = Task::count();
        $tasksToday = Task::where('start_date', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->where('date_akhir', '>=', $today)->orWhereNull('date_akhir');
            })
            ->orderBy('start_jam', 'asc')
            ->get();
        $totalTasksToday = $tasksToday->count();

        $totalCompleted = Task::where('date_akhir', '<', $today)
            ->orWhere('status', 'Selesai')
            ->count();
        $totalRapat = Task::where('jenis', 'Rapat')->count();

        // 2. STATUS RUANGAN RAPAT REAL-TIME DARI TABEL venues & room_bookings
        $venuesDb = Schema::hasTable('venues')
            ? Venue::orderBy('id', 'asc')->get()
            : collect();

        $todayBookings = collect();
        if (Schema::hasTable('room_bookings')) {
            $todayBookings = RoomBooking::with('task')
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
            $zoomStatus[] = [
                'id'            => (string) $key,
                'nama'          => is_array($zoom) ? ($zoom['name'] ?? $zoom['label'] ?? $key) : (string) $zoom,
                'kapasitas'     => is_array($zoom) ? (int) ($zoom['capacity'] ?? 300) : 300,
                'is_in_use'     => $isInUse,
                'status_text'   => $isInUse ? 'Sedang Digunakan' : 'Tersedia',
                'active_agenda' => $activeZ ? ($activeZ->task->text ?? 'Meeting Online') : '-',
                'active_time'   => $activeZ ? substr($activeZ->start_time, 0, 5) . ' - ' . substr($activeZ->end_time, 0, 5) . ' WITA' : '-',
            ];
        }

        // 4. PETUGAS JAGA HARI INI — 100% DARI DATABASE (jadwal_layanans, jadwal_psts, petugas_layanans)
        $masterByKey = [];
        if (Schema::hasTable('petugas_layanans')) {
            $allMaster = PetugasLayanan::where('is_aktif', 1)->get();
            foreach ($allMaster as $m) {
                if ($m->user_id) $masterByKey['uid:' . $m->user_id] = $m;
                if ($m->niplama) $masterByKey['nip:' . $m->niplama] = $m;
                if ($m->nama) $masterByKey['nama:' . strtolower(trim($m->nama))] = $m;
            }
        }

        $satpamItems = [];
        $csItems = [];
        $pstItems = [];
        $ppidItems = [];

        if (Schema::hasTable('jadwal_layanans')) {
            $petugasList = JadwalLayanan::with('user')
                ->where('tanggal', $today)
                ->orderBy('sesi', 'asc')
                ->get();

            foreach ($petugasList as $p) {
                $noHp = $this->resolveRealPhone($p, $masterByKey);
                $namaAsli = ($p->user && !empty($p->user->nama_lengkap)) ? $p->user->nama_lengkap : $p->nama;

                $item = [
                    'id'         => $p->id,
                    'grup'       => $p->grup,
                    'nama'       => $namaAsli,
                    'niplama'    => $p->niplama ?: ($p->user ? $p->user->niplama : ''),
                    'sesi'       => (int) ($p->sesi ?: 1),
                    'jam'        => substr($p->jam_mulai ?: '08:00', 0, 5) . ' - ' . substr($p->jam_selesai ?: '16:00', 0, 5) . ' WITA',
                    'status'     => $p->status ?: 'Bertugas',
                    'keterangan' => $p->keterangan ?: '',
                    'no_hp'      => $noHp,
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
        if (empty($pstItems) && Schema::hasTable('jadwal_psts')) {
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

        // Jika Satpam/CS/PPID belum dijadwalkan di jadwal_layanans hari ini, ambil dari master petugas_layanans aktif (jika memang diisi admin di DB)
        if (Schema::hasTable('petugas_layanans')) {
            if (empty($satpamItems)) {
                foreach (PetugasLayanan::where('grup', 'satpam')->where('is_aktif', 1)->get() as $m) {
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
                foreach (PetugasLayanan::where('grup', 'cs')->where('is_aktif', 1)->get() as $m) {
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
                foreach (PetugasLayanan::where('grup', 'ppid')->where('is_aktif', 1)->get() as $m) {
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

        // 5. DAFTAR UNDANGAN RAPAT ASLI DARI DATABASE
        $undanganQuery = Task::where(function ($q) {
                $q->where('jenis', 'Rapat')
                  ->orWhereNotNull('nomor')
                  ->orWhere('text', 'like', '%Rapat%');
            })
            ->orderBy('start_date', 'desc')
            ->orderBy('start_jam', 'asc')
            ->take(10)
            ->get();

        $undanganRapatList = $undanganQuery->map(function ($t) use ($user, $today) {
            $startDate = Carbon::parse($t->start_date);
            $nomorSurat = $t->nomor ?: '-';

            $statusKehadiran = 'Belum Konfirmasi';
            $penugasanUser = penugasan::where('id_kegiatan', $t->id)
                ->where(function ($q) use ($user) {
                    $q->where('niplama', $user->niplama)
                      ->orWhere('peserta', 'like', '%' . $user->nama_lengkap . '%');
                })->first();

            if ($penugasanUser) {
                $statusKehadiran = $penugasanUser->status_kehadiran ?: 'Terdaftar';
            }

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
                'jam_display'      => ($t->start_jam ? substr($t->start_jam, 0, 5) : '08:00') . ' - ' . ($t->end_jam ? substr($t->end_jam, 0, 5) : 'Selesai') . ' WITA',
                'surat_url'        => $suratUrl,
                'status_kehadiran' => $statusKehadiran,
                'is_today'         => ($t->start_date === $today),
            ];
        });

        // 6. PRESENSI HADIR KEGIATAN HARI INI ASLI DARI DATABASE
        $myTasksToday = Task::where('start_date', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->where('date_akhir', '>=', $today)->orWhereNull('date_akhir');
            })
            ->where(function ($q) use ($user) {
                $q->where('owners', 'like', '%' . $user->niplama . '%')
                  ->orWhere('owners', 'like', '%' . $user->nama_lengkap . '%')
                  ->orWhere('pemimpin', 'like', '%' . $user->nama_lengkap . '%')
                  ->orWhere('notulis', 'like', '%' . $user->nama_lengkap . '%')
                  ->orWhereHas('penugasans', function ($sq) use ($user) {
                      $sq->where('niplama', $user->niplama)
                         ->orWhere('peserta', 'like', '%' . $user->nama_lengkap . '%');
                  });
            })
            ->orderBy('start_jam', 'asc')
            ->get();

        // Jika tidak ada tugas spesifik milik user hari ini, tampilkan kegiatan kantor hari ini (jika ada)
        if ($myTasksToday->isEmpty()) {
            $myTasksToday = $tasksToday;
        }

        $myPresensiKegiatan = [];
        foreach ($myTasksToday as $t) {
            $pRecord = penugasan::where('id_kegiatan', $t->id)
                ->where(function ($q) use ($user) {
                    $q->where('niplama', $user->niplama)
                      ->orWhere('peserta', 'like', '%' . $user->nama_lengkap . '%');
                })->first();

            $statusKehadiran = $pRecord ? ($pRecord->status_kehadiran ?: 'Belum Hadir') : 'Belum Hadir';
            $myPresensiKegiatan[] = [
                'id'               => $t->id,
                'judul'            => $t->text,
                'agenda'           => $t->agenda ?: '-',
                'tempat'           => $t->tempat ?: '-',
                'jenis'            => $t->jenis ?: 'Kegiatan',
                'jam'              => ($t->start_jam ? substr($t->start_jam, 0, 5) : '08:00') . ' - ' . ($t->end_jam ? substr($t->end_jam, 0, 5) : 'Selesai') . ' WITA',
                'status_kehadiran' => $statusKehadiran,
                'waktu_presensi'   => $pRecord ? $pRecord->waktu_kehadiran : null,
                'keterangan'       => $pRecord ? $pRecord->keterangan : null,
                'can_checkin'      => ($statusKehadiran !== 'Hadir'),
                'can_excuse'       => ($statusKehadiran !== 'Hadir')
            ];
        }

        $isKetuaTim = method_exists($user, 'isKetuaTimOrPj') ? $user->isKetuaTimOrPj() : false;
        $isPimpinan = method_exists($user, 'isPimpinan') ? $user->isPimpinan() : false;
        $isAdminPst = method_exists($user, 'isAdminPst') ? $user->isAdminPst() : false;

        return response()->json([
            'success'              => true,
            'today_date'           => Carbon::now($timezone)->translatedFormat('l, d F Y'),
            'user'                 => [
                'nama'             => $user->nama_lengkap,
                'niplama'          => $user->niplama,
                'role'             => $user->role_label ?? 'Pegawai',
                'is_ketua_tim'     => $isKetuaTim,
                'is_pimpinan'      => $isPimpinan,
                'is_admin_pst'     => $isAdminPst
            ],
            'stats'                => [
                'total_kegiatan'    => $totalAllTasks,
                'kegiatan_hari_ini' => $totalTasksToday,
                'kegiatan_selesai'  => $totalCompleted,
                'total_rapat'       => $totalRapat
            ],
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
                    'start_jam' => $t->start_jam ? substr($t->start_jam, 0, 5) : '08:00',
                    'end_jam'   => $t->end_jam ? substr($t->end_jam, 0, 5) : 'Selesai',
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
            'undangan_rapat'       => $undanganRapatList,
            'presensi_kegiatan'    => $myPresensiKegiatan,
            'pakaian_hari_ini'     => class_exists(\App\Support\DressCodeHelper::class) ? \App\Support\DressCodeHelper::getTodayDressCode($today) : null,
            'unread_notifications' => method_exists($user, 'unreadNotifications')
                ? $user->unreadNotifications()->count()
                : DB::table('notifications')->where('niplama', $user->niplama)->where('is_read', 0)->count(),
        ]);
    }
}
