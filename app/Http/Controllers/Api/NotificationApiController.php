<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Notification;
use App\User;
use App\Task;
use App\SubKegiatan;
use App\penugasan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class NotificationApiController extends Controller
{
    private function getAuthenticatedUser(Request $request)
    {
        $token = $request->bearerToken() ?: $request->header('X-Token') ?: $request->input('token');
        if ($token) {
            $user = User::where('token_id', $token)->first();
            if ($user) return $user;
        }

        if ($request->has('niplama')) {
            $user = User::where('niplama', $request->niplama)->first();
            if ($user) return $user;
        }

        return User::first();
    }

    public function index(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 401);
        }

        // 0. Sinkronkan notifikasi pergantian PST/Frontliner aktif (anti-duplikat)
        try {
            if (class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::syncReplacementNotificationsForActiveSchedules();
            }
        } catch (\Throwable $e) {}

        // Cek struktur kolom tabel notifications (mendukung Laravel standard notifications & legacy niplama)
        $hasNotifiableCol = \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'notifiable_id');
        $hasNiplamaCol    = \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'niplama');

        // 1. Sinkronkan Notifikasi Tugas Kegiatan, Sub-Kegiatan & Pelepasan Ruangan jika kolom niplama tersedia
        if ($hasNiplamaCol) {
            $this->syncTaskAndSubKegiatanNotifications($user);
            $this->syncRoomReleaseNotifications($user);
        }

        $mergedNotifs = collect();

        // A. Baca Laravel Standard Database Notifications (sumber resmi Website: PST/Frontliner claim, Kegiatan Tim/Kepala BPS, dll)
        if ($hasNotifiableCol) {
            $laravelNotifs = DB::table('notifications')
                ->where('notifiable_id', $user->id)
                ->orderByRaw('read_at IS NULL DESC')
                ->orderBy('created_at', 'desc')
                ->take(30)
                ->get();

            foreach ($laravelNotifs as $ln) {
                $payload = is_string($ln->data ?? null) ? (json_decode($ln->data, true) ?: []) : [];
                $actionType = $payload['action_type'] ?? null;
                $jadwalId = isset($payload['jadwal_id']) ? (int)$payload['jadwal_id'] : null;
                $alreadyFilled = false;
                $filledBy = $payload['pengganti_nama'] ?? null;

                // Cek status real-time apakah slot pengganti PST/Frontliner sudah terisi ("siapa cepat dia dapat")
                if ($actionType === 'claim_pst_pengganti' && $jadwalId && \Illuminate\Support\Facades\Schema::hasTable('jadwal_layanans')) {
                    $jlRow = DB::table('jadwal_layanans')->where('id', $jadwalId)->first();
                    if ($jlRow) {
                        $pName = trim((string)($jlRow->pengganti_nama ?? ''));
                        $alreadyFilled = ($pName !== '') || in_array($jlRow->status, ['Digantikan', 'Diganti'], true) || empty($jlRow->klaim_dibuka);
                        if ($pName !== '') {
                            $filledBy = $pName;
                        }
                    } else {
                        $alreadyFilled = true;
                    }
                }

                $judul = $payload['judul'] ?? $payload['title'] ?? ($ln->judul ?? 'Notifikasi SIKEREN');
                $pesan = $payload['pesan'] ?? $payload['message'] ?? ($ln->pesan ?? '');
                $urlVal = $payload['url'] ?? ($ln->link ?? null);
                $notifClass = (string)($ln->type ?? '');

                // Deteksi notifikasi Permohonan Persetujuan Rapat terbaru dari RapatController
                $taskIdForApproval = isset($payload['task_id']) ? (int)$payload['task_id'] : null;
                if (!$actionType && (str_contains($notifClass, 'ApprovalRapatNotification') || stripos($judul, 'Persetujuan Rapat') !== false)) {
                    $actionType = 'approve_rapat';
                    if (!$taskIdForApproval && is_string($urlVal) && preg_match('/(?:daftarkegiatan|lihat_kegiatan|detail_kegiatan|rapat\/tiket-qr)\/(\d+)/i', $urlVal, $tm)) {
                        $taskIdForApproval = (int)$tm[1];
                    }
                }

                $tipe = $actionType ?: ($payload['tipe'] ?? ($ln->tipe ?? 'general'));

                $mergedNotifs->push([
                    'id'            => (string)$ln->id,
                    'numeric_id'    => is_numeric($ln->id) ? (int)$ln->id : abs(crc32((string)$ln->id)) % 100000000,
                    'judul'         => $judul,
                    'pesan'         => $pesan,
                    'link'          => $urlVal,
                    'tipe'          => $tipe,
                    'action_type'   => $actionType,
                    'jadwal_id'     => $jadwalId ?: $taskIdForApproval,
                    'is_frontliner' => (bool)($payload['is_frontliner'] ?? false),
                    'kategori'      => $payload['kategori'] ?? null,
                    'nama_asal'     => $payload['nama_asal'] ?? null,
                    'tanggal_shift' => $payload['tanggal'] ?? null,
                    'sesi_shift'    => $payload['sesi'] ?? null,
                    'alasan_shift'  => $payload['alasan'] ?? null,
                    'already_filled'=> $alreadyFilled,
                    'filled_by'     => $filledBy,
                    'is_read'       => !empty($ln->read_at),
                    'waktu'         => Carbon::parse($ln->created_at)->diffForHumans(),
                    'created_at'    => (string)$ln->created_at,
                ]);
            }
        }

        // B. Baca notifikasi legacy berbasis niplama (hindari duplikasi ID)
        if ($hasNiplamaCol && !empty($user->niplama)) {
            $existingIds = $mergedNotifs->pluck('id')->all();
            $legacyNotifs = Notification::where('niplama', $user->niplama)
                ->orderBy('created_at', 'desc')
                ->take(30)
                ->get();

            foreach ($legacyNotifs as $n) {
                if (in_array((string)$n->id, $existingIds, true)) {
                    continue;
                }
                $mergedNotifs->push([
                    'id'            => (string)$n->id,
                    'numeric_id'    => is_numeric($n->id) ? (int)$n->id : abs(crc32((string)$n->id)) % 100000000,
                    'judul'         => $n->judul,
                    'pesan'         => $n->pesan,
                    'link'          => $n->link,
                    'tipe'          => $n->tipe ?: 'general',
                    'action_type'   => ($n->tipe === 'pst_replacement' || $n->tipe === 'pst_claim') ? 'claim_pst_pengganti' : null,
                    'jadwal_id'     => null,
                    'is_frontliner' => stripos(($n->judul ?? '') . ' ' . ($n->pesan ?? ''), 'frontliner') !== false,
                    'kategori'      => null,
                    'nama_asal'     => null,
                    'tanggal_shift' => null,
                    'sesi_shift'    => null,
                    'alasan_shift'  => null,
                    'already_filled'=> false,
                    'filled_by'     => null,
                    'is_read'       => (bool) $n->is_read,
                    'waktu'         => Carbon::parse($n->created_at)->diffForHumans(),
                    'created_at'    => (string)$n->created_at,
                ]);
            }
        }

        $sorted = $mergedNotifs
            ->sortByDesc('created_at')
            ->take(35)
            ->values();

        $unreadCount = $sorted->where('is_read', false)->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => $sorted
        ]);
    }

    public function markAsRead(Request $request, $id)
    {
        $user = $this->getAuthenticatedUser($request);
        if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'notifiable_id')) {
            DB::table('notifications')
                ->where('id', $id)
                ->where('notifiable_id', $user->id)
                ->update(['read_at' => now(), 'updated_at' => now()]);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'niplama') && !empty($user->niplama)) {
            Notification::where('id', $id)
                ->where('niplama', $user->niplama)
                ->update(['is_read' => 1]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca'
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'notifiable_id')) {
            DB::table('notifications')
                ->where('notifiable_id', $user->id)
                ->whereNull('read_at')
                ->update(['read_at' => now(), 'updated_at' => now()]);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'niplama') && !empty($user->niplama)) {
            Notification::where('niplama', $user->niplama)
                ->update(['is_read' => 1]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca'
        ]);
    }

    /**
     * POST /api/v1/ruangan/lepas
     * Konfirmasi pelepasan ruangan rapat
     */
    public function lepasRuangan(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 401);
        }

        $taskId = $request->input('task_id');
        $namaRuangan = $request->input('nama_ruangan');

        $task = null;
        if ($taskId) {
            $task = Task::find($taskId);
        } elseif ($namaRuangan) {
            $task = Task::where('tempat', 'like', "%{$namaRuangan}%")
                ->where('start_date', Carbon::today()->format('Y-m-d'))
                ->first();
        }

        if ($task) {
            $task->status_ruangan = 'Selesai';
            $task->save();

            // Tandai booking selesai jika ada
            if (DB::getSchemaBuilder()->hasTable('room_bookings')) {
                DB::table('room_bookings')
                    ->where('task_id', $task->id)
                    ->update(['status' => 'Dilepas', 'updated_at' => now()]);
            }

            // Tandai notifikasi terkait sebagai read
            Notification::where('niplama', $user->niplama)
                ->where('link', 'like', "%action:lepas_ruangan:{$task->id}%")
                ->update(['is_read' => 1]);

            $roomName = $task->tempat ?: 'Ruangan Rapat';
            return response()->json([
                'success' => true,
                'message' => "Ruangan '{$roomName}' berhasil dilepaskan. Sekarang ruangan siap digunakan oleh tim lain."
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Data agenda atau ruangan tidak ditemukan.'
        ], 404);
    }

    /**
     * Sinkronkan notifikasi tugas kegiatan dan sub-kegiatan
     */
    private function syncTaskAndSubKegiatanNotifications($user)
    {
        $today = Carbon::today()->format('Y-m-d');

        // A. Cek Kegiatan / Rapat Hari Ini & Besok yang melibatkan user
        $myTasks = Task::where(function ($q) use ($user) {
                $q->where('pemimpin', 'like', "%{$user->nama_lengkap}%")
                  ->orWhere('notulis', 'like', "%{$user->nama_lengkap}%")
                  ->orWhere('penanggung_jawab', 'like', "%{$user->nama_lengkap}%")
                  ->orWhereHas('penugasans', function ($sq) use ($user) {
                      $sq->where('niplama', $user->niplama)
                         ->orWhere('peserta', 'like', "%{$user->nama_lengkap}%");
                  });
            })
            ->where('start_date', '>=', $today)
            ->where(function ($q) use ($today) {
                $q->where(function ($nonPst) {
                    $nonPst->where(function ($jq) {
                        $jq->whereNull('jenis_kegiatan')
                           ->orWhere('jenis_kegiatan', 'not like', '%Pelayanan Statistik Terpadu%');
                    })
                    ->where('text', 'not like', '%Pelayanan Statistik Terpadu%')
                    ->where('text', 'not like', '%Petugas PST%');
                })
                ->orWhere('start_date', $today);
            })
            ->take(5)
            ->get();

        foreach ($myTasks as $t) {
            $identifier = "task:{$t->id}:{$user->niplama}";
            $exists = Notification::where('niplama', $user->niplama)
                ->where('link', $identifier)
                ->exists();

            if (!$exists) {
                $tgl = Carbon::parse($t->start_date)->translatedFormat('d F Y');
                $jam = $t->start_jam ? substr($t->start_jam, 0, 5) : '08:00';
                Notification::create([
                    'niplama'    => $user->niplama,
                    'judul'      => "Tugas Kegiatan: {$t->text}",
                    'pesan'      => "Anda memiliki agenda '{$t->text}' pada tanggal {$tgl} pukul {$jam} WITA di {$t->tempat}.",
                    'link'       => $identifier,
                    'tipe'       => 'tugas_kegiatan',
                    'is_read'    => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // B. Cek Sub-Kegiatan yang melibatkan user
        if (DB::getSchemaBuilder()->hasTable('sub_kegiatans')) {
            $mySubs = SubKegiatan::where(function ($q) use ($user) {
                    $q->where('pj', 'like', "%{$user->nama_lengkap}%")
                      ->orWhere('anggota', 'like', "%{$user->nama_lengkap}%")
                      ->orWhere('anggota', 'like', "%{$user->niplama}%");
                })
                ->where('status', '!=', 'Selesai')
                ->take(5)
                ->get();

            foreach ($mySubs as $sub) {
                $identifier = "sub_kegiatan:{$sub->id}:{$user->niplama}";
                $exists = Notification::where('niplama', $user->niplama)
                    ->where('link', $identifier)
                    ->exists();

                if (!$exists) {
                    $deadline = $sub->end_date ? Carbon::parse($sub->end_date)->translatedFormat('d F Y') : 'sesuai jadwal';
                    Notification::create([
                        'niplama'    => $user->niplama,
                        'judul'      => "Sub-Kegiatan: {$sub->nama_sub}",
                        'pesan'      => "Anda ditugaskan pada sub-kegiatan '{$sub->nama_sub}' (Tim: {$sub->tim}). Batas waktu penyelesaian: {$deadline}.",
                        'link'       => $identifier,
                        'tipe'       => 'sub_kegiatan',
                        'is_read'    => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Sinkronkan notifikasi pelepasan ruangan rapat
     */
    private function syncRoomReleaseNotifications($user)
    {
        $today = Carbon::today()->format('Y-m-d');

        // Cari rapat yang menggunakan ruangan hari ini
        $activeMeetings = Task::where('start_date', $today)
            ->whereNotNull('tempat')
            ->where('tempat', '!=', '')
            ->where('tempat', '!=', '-')
            ->where('status_ruangan', '!=', 'Selesai')
            ->where(function ($q) use ($user) {
                $q->where('pemimpin', 'like', "%{$user->nama_lengkap}%")
                  ->orWhere('notulis', 'like', "%{$user->nama_lengkap}%")
                  ->orWhere('penanggung_jawab', 'like', "%{$user->nama_lengkap}%")
                  ->orWhereHas('penugasans', function ($sq) use ($user) {
                      $sq->where('niplama', $user->niplama);
                  });
            })
            ->get();

        foreach ($activeMeetings as $m) {
            $identifier = "action:lepas_ruangan:{$m->id}";
            $exists = Notification::where('niplama', $user->niplama)
                ->where('link', $identifier)
                ->exists();

            if (!$exists) {
                Notification::create([
                    'niplama'    => $user->niplama,
                    'judul'      => "Lepas Ruangan: {$m->tempat}",
                    'pesan'      => "Rapat '{$m->text}' di {$m->tempat} selesai pada pukul " . substr($m->end_jam ?: '16:00', 0, 5) . " WITA. Mohon lepaskan ruangan jika selesai digunakan.",
                    'link'       => $identifier,
                    'tipe'       => 'ruangan_release',
                    'is_read'    => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // C. Cek Penugasan untuk Ketua Tim (Konfirmasi & Penerimaan Penugasan)
        if (method_exists($user, 'isKetuaTimOrPj') && $user->isKetuaTimOrPj()) {
            $assignedAsLeader = Task::where(function ($q) use ($user) {
                    $q->where('pemimpin', 'like', "%{$user->nama_lengkap}%")
                      ->orWhere('penanggung_jawab', 'like', "%{$user->nama_lengkap}%");
                })
                ->where('start_date', '>=', $today)
                ->where('setuju_rapat', '!=', 1)
                ->take(5)
                ->get();

            foreach ($assignedAsLeader as $leaderTask) {
                $identifier = "action:terima_penugasan:{$leaderTask->id}";
                $exists = Notification::where('niplama', $user->niplama)
                    ->where('link', $identifier)
                    ->exists();

                if (!$exists) {
                    $tgl = Carbon::parse($leaderTask->start_date)->translatedFormat('d F Y');
                    $jam = $leaderTask->start_jam ? substr($leaderTask->start_jam, 0, 5) : '08:30';
                    Notification::create([
                        'niplama'    => $user->niplama,
                        'judul'      => "Penugasan Ketua Tim: {$leaderTask->text}",
                        'pesan'      => "Anda ditugaskan memimpin agenda '{$leaderTask->text}' pada {$tgl} pukul {$jam} WITA di {$leaderTask->tempat}. Silakan klik untuk menerima penugasan.",
                        'link'       => $identifier,
                        'tipe'       => 'penugasan_ketua_tim',
                        'is_read'    => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * POST /api/v1/penugasan/terima
     * Menerima penugasan untuk Ketua Tim
     */
    public function terimaPenugasan(Request $request)
    {
        $user = $this->getAuthenticatedUser($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User tidak ditemukan.'], 401);
        }

        $taskId = $request->input('task_id');
        $notifId = $request->input('notification_id');
        $rawNotifId = $request->input('raw_notification_id') ?: $notifId;
        $decision = strtolower(trim((string)$request->input('decision', 'approve')));

        if (!$taskId && $rawNotifId) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'notifiable_id')) {
                $ln = DB::table('notifications')->where('id', $rawNotifId)->first();
                if ($ln && is_string($ln->data ?? null)) {
                    $p = json_decode($ln->data, true) ?: [];
                    if (!empty($p['task_id'])) {
                        $taskId = (int)$p['task_id'];
                    } elseif (!empty($p['url']) && preg_match('/(\d+)/', (string)$p['url'], $m)) {
                        $taskId = (int)$m[1];
                    }
                }
            }
            if (!$taskId && \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'niplama')) {
                $notif = Notification::find($notifId);
                if ($notif && preg_match('/(?:action:terima_penugasan:)(\d+)/', $notif->link, $matches)) {
                    $taskId = (int)$matches[1];
                }
            }
        }

        if (!$taskId) {
            return response()->json(['success' => false, 'message' => 'ID Agenda / Tugas diperlukan.'], 422);
        }

        $task = Task::find($taskId);
        if (!$task) {
            return response()->json(['success' => false, 'message' => 'Data agenda tidak ditemukan.'], 404);
        }

        if (method_exists($user, 'canApproveTask') && !$user->canApproveTask($task) && !$user->isKetuaTimOrPj()) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki hak persetujuan untuk agenda ini.'], 403);
        }

        $isReject = ($decision === 'reject' || $decision === 'tolak');
        $task->setuju_rapat = $isReject ? 2 : 1;
        $task->status = $isReject ? 'Ditolak' : 'Disetujui';
        $task->save();

        // Tandai notifikasi terkait sebagai dibaca (baik Laravel standard maupun legacy)
        if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'notifiable_id') && $rawNotifId) {
            DB::table('notifications')
                ->where('id', $rawNotifId)
                ->where('notifiable_id', $user->id)
                ->update(['read_at' => now(), 'updated_at' => now()]);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('notifications', 'niplama') && !empty($user->niplama)) {
            Notification::where('niplama', $user->niplama)
                ->where(function ($q) use ($task, $notifId) {
                    $q->where('link', "action:terima_penugasan:{$task->id}");
                    if ($notifId) {
                        $q->orWhere('id', $notifId);
                    }
                })
                ->update(['is_read' => 1]);
        }

        return response()->json([
            'success' => true,
            'message' => $isReject
                ? "Agenda '{$task->text}' telah ditolak."
                : "Agenda '{$task->text}' berhasil disetujui oleh {$user->nama_lengkap}.",
            'data'    => [
                'task_id' => $task->id,
                'judul'   => $task->text,
                'status'  => $task->status
            ]
        ]);
    }
}
