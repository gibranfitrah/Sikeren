<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Task;
use App\SubKegiatan;
use App\User;
use App\master_group;
use App\group;
use Carbon\Carbon;

class KetuaTimController extends Controller
{
    /**
     * Menampilkan daftar kegiatan (Kelola Kegiatan)
     */
    public function index(Request $request)
    {
        Task::updateExpiredKegiatanStatus();

        $currentUser = \App\Support\SsoAuth::user();
        $canMonitorAll = $currentUser && method_exists($currentUser, 'canMonitorAllTasks') && $currentUser->canMonitorAllTasks();
        $timFilter = $request->query('tim', '');

        $query = Task::with(['subKegiatans', 'penugasans'])
            ->where('tasks.jenis', 'Kegiatan');

        if ($canMonitorAll && $timFilter !== '' && $timFilter !== 'semua') {
            $query->where('tasks.tim', $timFilter);
        }

        $rawKegiatans = $query->orderBy('tasks.id', 'desc')->get();
        $allKegiatans = $canMonitorAll
            ? $rawKegiatans
            : $rawKegiatans->filter(fn ($t) => $currentUser && $currentUser->canAccessDetailKegiatan($t))->values();

        $pstTasks = $allKegiatans->filter(function($k) {
            return $k->is_pst;
        })->values();

        $nonPstTasks = $allKegiatans->reject(function($k) {
            return $k->is_pst;
        })->values();

        $totalKegiatan = $allKegiatans->count();
        $berjalan = 0;
        $selesai = 0;
        $menungguApprove = 0;

        foreach ($allKegiatans as $item) {
            $st = strtolower(trim($item->status ?? ''));
            if ($st === 'selesai' || (!empty($item->notulen) && ($item->notulen_selesai ?? 0) == 1)) {
                $selesai++;
            } elseif ($st === 'sedang berjalan' || $st === 'disetujui' || $item->setuju_rapat == 1) {
                $berjalan++;
            } else {
                $menungguApprove++;
            }
        }

        $currentUser = \App\Support\SsoAuth::user();
        $notifications = \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get();
        $jumlah_notif  = \App\Support\SsoAuth::user()->unreadNotifications()->count();

        // Ambil data resmi jadwal & petugas PST (SIMPATI / Rotasi Harian 8 Petugas)
        $pstData = class_exists(\App\Support\PstRotationHelper::class)
            ? \App\Support\PstRotationHelper::getPstDutyDataForKegiatan()
            : [
                'pstHariIni'       => collect(),
                'pstSesi1'         => collect(),
                'pstSesi2'         => collect(),
                'pstJadwalHistory' => collect(),
                'totalPetugas'     => 0
            ];

        $pstHariIni       = $pstData['pstHariIni'];
        $pstSesi1         = $pstData['pstSesi1'];
        $pstSesi2         = $pstData['pstSesi2'];
        $pstJadwalHistory = $pstData['pstJadwalHistory'];

        // Kompatibilitas dengan variabel view
        $kegiatans2 = $nonPstTasks;
        $kegiatans = $allKegiatans;
        $totalAgenda = $totalKegiatan;
        $agendaTerjadwal = $berjalan + $menungguApprove;
        $agendaSelesai = $selesai;

        return view('ketua_tim.index', compact(
            'totalKegiatan',
            'berjalan',
            'menungguApprove',
            'selesai',
            'totalAgenda',
            'agendaTerjadwal',
            'agendaSelesai',
            'pstTasks',
            'pstHariIni',
            'pstSesi1',
            'pstSesi2',
            'pstJadwalHistory',
            'nonPstTasks',
            'kegiatans2',
            'kegiatans',
            'currentUser',
            'notifications',
            'jumlah_notif'
        ));
    }

    /**
     * Menampilkan form buat kegiatan baru (3 Tahap)
     */
    public function create()
    {
        $masterGroups = master_group::all();
        $allUsers = User::getPegawaiBps();
        $eligiblePJs = User::getEligiblePJs();
        
        // Group employees by master group (exclude admin)
        $usersByGroup = group::join('users', 'users.niplama', '=', 'groups.niplama')
            ->where('users.username', '!=', 'admin')
            ->where('users.nama_lengkap', '!=', 'Administrator')
            ->select('groups.grup', 'users.id', 'users.niplama', 'users.nama_lengkap', 'users.username')
            ->get()
            ->groupBy('grup');

        $notifications = \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get();
        $jumlah_notif  = \App\Support\SsoAuth::user()->unreadNotifications()->count();

        // Master Proyek SIMPATI (80 Proyek & Penugasan SDM)
        // Defensif: fallback kosong agar form tetap bisa dibuka walau tabel belum ada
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

        return view('ketua_tim.create', compact(
            'masterGroups',
            'allUsers',
            'eligiblePJs',
            'usersByGroup',
            'masterProyeks',
            'masterProyeksByTim',
            'notifications',
            'jumlah_notif'
        ));
    }

    /**
     * Menyimpan kegiatan baru
     */
    public function store(Request $request)
    {
        $request->validate([
            'agenda'       => 'required|string|max:255',
            'tempat'       => 'nullable|string|max:255',
            'start_date'   => 'required|date',
            'date_akhir'   => 'nullable|date|after_or_equal:start_date',
            'start_jam'    => 'nullable|string',
            'end_jam'      => 'nullable|string',
            'tim'          => 'required|string',
            'pj'           => 'required|string',
            'wilayah'      => 'nullable|array',
            'anggota'      => 'nullable|array',
        ]);

        $startDate = $request->start_date;
        $endDate   = $request->date_akhir ?: $startDate;
        $startJam  = $request->start_jam ?: '08:00';
        $endJam    = $request->end_jam ?: '16:00';

        // Calculate duration in days
        $startCarbon = Carbon::parse($startDate);
        $endCarbon   = Carbon::parse($endDate);
        $duration    = $startCarbon->diffInDays($endCarbon) + 1;

        $wilayahJson = $request->has('wilayah') && is_array($request->wilayah)
            ? json_encode($request->wilayah)
            : ($request->wilayah ? json_encode([$request->wilayah]) : null);

        $anggotaList = $request->has('anggota') && is_array($request->anggota)
            ? $request->anggota
            : [];

        $tim = $request->tim;
        if (($tim === 'Lainnya' || $tim === 'lainnya') && $request->filled('tim_lainnya')) {
            $tim = trim($request->tim_lainnya);
        }

        $creatorUser = \App\Support\SsoAuth::user();
        $creatorName = $creatorUser ? ($creatorUser->nama_lengkap ?: ($creatorUser->username ?: 'Pegawai BPS')) : 'Sistem';
        $tempatVal   = trim((string)$request->input('tempat', '')) ?: '-';

        // 1. Simpan ke tabel tasks
        $taskData = [
            'text'             => $request->agenda,
            'agenda'           => $request->perihal ?: $request->agenda,
            'tempat'           => $tempatVal,
            'tim'              => $tim,
            'wilayah'          => $wilayahJson,
            'start_date'       => $startDate,
            'date_akhir'       => $endDate,
            'start_jam'        => $startJam,
            'end_jam'          => $endJam,
            'duration'         => $duration,
            'penanggung_jawab' => $request->pj,
            'pemimpin'         => $request->pj,
            'owners'           => $anggotaList,
            'jenis'            => 'Kegiatan',
            'status'           => 'Menunggu Persetujuan',
            'status_pemimpin'  => 'Menunggu',
            'setuju_rapat'     => 0,
            'surat'            => $request->dasar,
        ];
        if (Schema::hasColumn('tasks', 'created_by')) {
            $taskData['created_by'] = \App\Support\SsoAuth::id();
        }
        if (Schema::hasColumn('tasks', 'dibuat_oleh')) {
            $taskData['dibuat_oleh'] = $creatorName;
        }
        $task = Task::create($taskData);

        // 2. Simpan juga ke penugasans jika ada anggota (pakai pencarian nama fleksibel & insertNotificationRow)
        $allUsers = User::all();
        $recordedUsers = [];
        $notifiedUserIds = [];
        foreach ($anggotaList as $namaOrNip) {
            $user = User::findByIdentifier((string)$namaOrNip, $allUsers);

            \App\penugasan::create([
                'id_kegiatan' => $task->id,
                'niplama'     => $user ? $user->niplama : $namaOrNip,
                'peserta'     => $user ? $user->nama_lengkap : $namaOrNip,
            ]);

            if ($user) {
                $recordedUsers[] = (int)$user->id;
                $notifiedUserIds[] = (int)$user->id;
                $payload = [
                    'judul' => 'Kegiatan Baru (' . $tim . '): ' . $request->agenda,
                    'pesan' => 'Dibuat oleh ' . $creatorName . ' (PJ: ' . $request->pj . ') pada ' . date('d M Y', strtotime($startDate)) . ' di ' . $tempatVal . '.',
                    'url'   => '/daftarkegiatan/' . $task->id,
                ];
                if (class_exists(\App\Support\PstRotationHelper::class)) {
                    \App\Support\PstRotationHelper::insertNotificationRow($user, (int)$user->id, 'App\Notifications\PenugasanKegiatanNotification', $payload, 'kegiatan');
                }
            }
        }

        // 2b. Broadcast Notifikasi Berdasarkan Tim / Fungsi Pengampu:
        // - Jika Tim = Kepala BPS -> SEMUA pegawai BPS menerima notifikasi
        // - Jika Tim tertentu (misal Bagian Umum) -> SEMUA pegawai di tim tersebut menerima notifikasi
        $isKepalaBps = stripos($tim, 'kepala bps') !== false || strtolower(trim($tim)) === 'pimpinan';
        $timRecipientIds = [];
        if ($isKepalaBps) {
            $timRecipientIds = User::bpsStaff()->pluck('id')->map(fn($id) => (int)$id)->all();
        } elseif (!empty($tim) && Schema::hasTable('groups')) {
            $timNips = DB::table('groups')
                ->whereRaw('LOWER(TRIM(grup)) = ?', [strtolower(trim($tim))])
                ->orWhere('grup', 'LIKE', '%' . trim($tim) . '%')
                ->pluck('niplama')
                ->filter()
                ->unique()
                ->all();
            if (!empty($timNips)) {
                $timRecipientIds = User::whereIn('niplama', $timNips)->pluck('id')->map(fn($id) => (int)$id)->all();
            }
        }

        $nowNotif = now();
        foreach (array_unique($timRecipientIds) as $rid) {
            if ($rid === (int)\App\Support\SsoAuth::id() || in_array($rid, $notifiedUserIds, true)) {
                continue;
            }
            $notifiedUserIds[] = $rid;
            DB::table('notifications')->insert([
                'id'              => (string) \Illuminate\Support\Str::uuid(),
                'type'            => 'App\Notifications\TimKegiatanNotification',
                'notifiable_type' => 'App\User',
                'notifiable_id'   => $rid,
                'data'            => json_encode([
                    'judul' => ($isKepalaBps ? '[Kepala BPS] ' : '[' . $tim . '] ') . $request->agenda,
                    'pesan' => 'Kegiatan baru oleh ' . $creatorName . ' pada ' . date('d M Y', strtotime($startDate)) . ' (' . $startJam . '–' . $endJam . ' WITA) di ' . $tempatVal . '.',
                    'url'   => '/daftarkegiatan/' . $task->id,
                ]),
                'read_at'         => null,
                'created_at'      => $nowNotif,
                'updated_at'      => $nowNotif,
            ]);
        }

        // Pastikan Penanggung Jawab (PJ) selalu tersimpan di penugasan & menerima notifikasi persetujuan
        if (!empty($request->pj)) {
            $userPj = User::findByIdentifier((string)$request->pj, $allUsers);
            
            $pjAlreadyRecorded = false;
            if ($userPj && in_array((int)$userPj->id, $recordedUsers, true)) {
                $pjAlreadyRecorded = true;
            }

            if (!$pjAlreadyRecorded) {
                \App\penugasan::create([
                    'id_kegiatan' => $task->id,
                    'niplama'     => $userPj ? $userPj->niplama : 'PJ',
                    'peserta'     => $userPj ? $userPj->nama_lengkap : $request->pj,
                    'keterangan'  => 'Penanggung Jawab (PJ)',
                ]);
            }

            if ($userPj && class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::insertNotificationRow(
                    $userPj,
                    (int)$userPj->id,
                    'App\Notifications\ApprovalRapatNotification',
                    [
                        'judul' => 'Permohonan Persetujuan PJ: ' . $request->agenda,
                        'pesan' => 'Anda ditunjuk sebagai Ketua Tim / PJ untuk "' . $request->agenda . '" (' . date('d M Y', strtotime($startDate)) . '). Silakan tinjau & setujui.',
                        'url'   => '/daftarkegiatan/' . $task->id,
                    ],
                    'kegiatan_pj'
                );
            }
        }

        // Simpan Petugas Upacara / Apel jika diisi
        if ($request->has('petugas_upacara') && is_array($request->petugas_upacara)) {
            $roleLabels = [
                'pembina'    => 'Pembina Upacara',
                'pemimpin'   => 'Pemimpin Upacara',
                'perwira'    => 'Pengatur Upacara / Perwira',
                'uud'        => 'Pembaca Teks UUD 1945',
                'doa'        => 'Pembaca Doa',
                'dirigen'    => 'Dirigen / Konduktor',
                'mc'         => 'Pembawa Acara (MC)',
                'pengibar_1' => 'Pengibar Bendera (1)',
                'pengibar_2' => 'Pengibar Bendera (2)',
                'pengibar_3' => 'Pengibar Bendera (3)',
            ];

            foreach ($request->petugas_upacara as $key => $namaPetugas) {
                $namaPetugas = trim($namaPetugas ?? '');
                if (empty($namaPetugas)) continue;

                $roleTitle = $roleLabels[$key] ?? 'Petugas Upacara';

                $pUser = User::where('nama_lengkap', $namaPetugas)
                    ->orWhere('niplama', $namaPetugas)
                    ->orWhere('username', $namaPetugas)
                    ->first();

                // Cek apakah sudah ada di penugasan
                $existing = \App\penugasan::where('id_kegiatan', $task->id)
                    ->where(function ($q) use ($namaPetugas, $pUser) {
                        $q->where('peserta', $namaPetugas);
                        if ($pUser) {
                            $q->orWhere('niplama', $pUser->niplama)
                              ->orWhere('peserta', $pUser->nama_lengkap);
                        }
                    })
                    ->first();

                if ($existing) {
                    $existing->keterangan = $existing->keterangan ? ($existing->keterangan . ' | ' . $roleTitle) : $roleTitle;
                    $existing->save();
                } else {
                    \App\penugasan::create([
                        'id_kegiatan' => $task->id,
                        'niplama'     => $pUser ? $pUser->niplama : 'UPACARA',
                        'peserta'     => $pUser ? $pUser->nama_lengkap : $namaPetugas,
                        'keterangan'  => $roleTitle,
                    ]);
                }

                // Kirim notifikasi peran upacara
                if ($pUser && $pUser->id !== \App\Support\SsoAuth::id()) {
                    DB::table('notifications')->insert([
                        'id'              => (string) \Illuminate\Support\Str::uuid(),
                        'type'            => 'App\Notifications\PetugasUpacaraNotification',
                        'notifiable_type' => 'App\User',
                        'notifiable_id'   => $pUser->id,
                        'data'            => json_encode([
                            'judul' => 'Penugasan ' . $roleTitle . ': ' . $request->agenda,
                            'pesan' => 'Anda ditugaskan sebagai "' . $roleTitle . '" untuk upacara/kegiatan "' . $request->agenda . '" pada ' . date('d M Y', strtotime($startDate)) . '.',
                            'url'   => '/daftarkegiatan/' . $task->id,
                        ]),
                        'read_at'         => null,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                }
            }
        }

        // Notifikasi khusus untuk PJ jika ditugaskan orang lain
        if (!empty($request->pj)) {
            $userPj = User::where('nama_lengkap', $request->pj)->orWhere('username', $request->pj)->first();
            if ($userPj && $userPj->id !== \App\Support\SsoAuth::id()) {
                DB::table('notifications')->insert([
                    'id'              => (string) \Illuminate\Support\Str::uuid(),
                    'type'            => 'App\Notifications\PenugasanKegiatanNotification',
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $userPj->id,
                    'data'            => json_encode([
                        'judul' => 'Penunjukan Penanggung Jawab (PJ): ' . $request->agenda,
                        'pesan' => 'Anda ditunjuk sebagai Penanggung Jawab (PJ) untuk kegiatan "' . $request->agenda . '" yang dimulai pada ' . date('d M Y', strtotime($startDate)) . '.',
                        'url'   => '/daftarkegiatan/' . $task->id,
                    ]),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        // 3. Simpan juga ke agenda_ketua_tim for backward compatibility
        DB::table('agenda_ketua_tim')->insert([
            'perihal'      => $request->perihal,
            'agenda'       => $request->agenda,
            'sub_kegiatan' => $request->sub_kegiatan,
            'dasar'        => $request->dasar,
            'tanggal'      => $startDate,
            'jam'          => (strlen($startJam) == 5 ? $startJam . ':00' : $startJam),
            'tempat'       => 'Wilayah Pelaksanaan',
            'pj'           => $request->pj,
            'tujuan'       => is_array($request->wilayah) ? implode(', ', $request->wilayah) : ($request->wilayah ?: '-'),
            'anggota'      => !empty($anggotaList) ? json_encode($anggotaList) : null,
            'status'       => 'terjadwal',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $countPeserta = count($anggotaList);
        if ($countPeserta > 0) {
            $previewPeserta = array_slice($anggotaList, 0, 5);
            $namaStr = implode(', ', $previewPeserta);
            if ($countPeserta > 5) {
                $namaStr .= ' dan ' . ($countPeserta - 5) . ' orang lainnya';
            }
            $pesanSuccess = "Kegiatan '{$request->agenda}' berhasil dibuat! Daftar peserta ({$countPeserta} orang): {$namaStr}. Notifikasi telah dikirimkan ke seluruh anggota tim.";
        } else {
            $pesanSuccess = "Kegiatan '{$request->agenda}' berhasil dibuat dan diterbitkan!";
        }

        return redirect()->route('kegiatan.daftar')->with('success', $pesanSuccess);
    }

    /**
     * Menampilkan detail kegiatan
     */
    public function show($id)
    {
        $task = Task::with(['subKegiatans', 'penugasans'])->find($id);

        if (!$task) {
            $agenda = DB::table('agenda_ketua_tim')->where('id', $id)->first();
            if (!$agenda) {
                abort(404, 'Kegiatan tidak ditemukan');
            }
            return redirect()->route('kegiatan.daftar');
        }

        $currentUser = \App\Support\SsoAuth::user();
        if ($currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            return redirect()->route('kegiatan.daftar')->with('error_access', 'Akses ditolak: Anda tidak ditugaskan pada kegiatan ini.');
        }

        return view('displayKegiatan', ['task' => $task]);
    }

    /**
     * Menghapus kegiatan
     */
    public function destroy($id)
    {
        $task = Task::find($id);
        $actor = \App\Support\SsoAuth::user();
        if ($task && $actor && method_exists($actor, 'canManageTask') && !$actor->canManageTask($task)) {
            return redirect()->back()->with('error', 'Akses ditolak: Hanya PJ/Ketua Tim, pembuat kegiatan, Pimpinan/Madya, Sekretaris, atau Super Admin yang dapat menghapus kegiatan ini.');
        }

        $notified = 0;
        if ($task) {
            $notified = \App\Support\PstRotationHelper::notifyTaskDeleted($task, $actor);
            SubKegiatan::where('task_id', $id)->delete();
            \App\penugasan::where('id_kegiatan', $id)->delete();
            \App\RoomBooking::where('task_id', $id)->delete();
            $task->delete();
        }

        DB::table('agenda_ketua_tim')->where('id', $id)->delete();

        $msg = 'Kegiatan berhasil dihapus!' . ($notified > 0 ? " Notifikasi penghapusan telah dikirim ke {$notified} orang." : '');
        $prev = (string) url()->previous();
        if (str_contains($prev, '/daftarkegiatan/') || str_contains($prev, '/detail_kegiatan/') || str_contains($prev, '/lihatkegiatan/')) {
            return redirect()->route('kegiatan.daftar')->with('success', $msg);
        }
        return redirect()->back()->with('success', $msg);
    }

    /**
     * Menampilkan form edit kegiatan
     */
    public function edit($id)
    {
        $task = Task::with(['penugasans', 'subKegiatans'])->find($id);

        if (!$task) {
            abort(404, 'Kegiatan tidak ditemukan');
        }

        $actor = \App\Support\SsoAuth::user();
        if ($actor && method_exists($actor, 'canManageTask') && !$actor->canManageTask($task)) {
            return redirect()->route('kegiatan.daftar')->with('error_access', 'Akses ditolak: Anda tidak memiliki izin untuk mengedit kegiatan ini.');
        }

        // Siapkan properti alias agar kompatibel dengan view ketua_tim/edit.blade.php
        $agenda = (object)[
            'id'           => $task->id,
            'perihal'      => $task->surat ?: $task->agenda,
            'agenda'       => $task->agenda ?: $task->text,
            'sub_kegiatan' => $task->subKegiatans->first() ? $task->subKegiatans->first()->nama_sub : '',
            'dasar'        => $task->materi_link ?: '',
            'tanggal'      => $task->start_date ? Carbon::parse($task->start_date)->format('Y-m-d') : date('Y-m-d'),
            'jam'          => $task->start_jam ? substr($task->start_jam, 0, 5) : '08:00',
            'tempat'       => $task->tempat ?: 'Ruang PST BPS Provinsi Sulawesi Tenggara',
            'status'       => strtolower($task->status) === 'selesai' ? 'selesai' : 'terjadwal',
            'pj'           => $task->penanggung_jawab ?: ($task->pemimpin ?: 'Ketua Tim PST'),
            'tujuan'       => $task->tujuan ?: '',
        ];

        // Anggota list dari tabel penugasans
        $anggotaList = $task->penugasans->pluck('peserta')->filter()->unique()->values()->all();
        if (empty($anggotaList) && !empty($task->petugas_list)) {
            $anggotaList = $task->petugas_list;
        }

        $notifications = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get() : collect();
        $jumlah_notif  = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->unreadNotifications()->count() : 0;

        return view('ketua_tim.edit', compact('agenda', 'anggotaList', 'notifications', 'jumlah_notif'));
    }

    /**
     * Menyimpan perubahan edit kegiatan
     */
    public function update(Request $request, $id)
    {
        $task = Task::find($id);
        if (!$task) {
            abort(404, 'Kegiatan tidak ditemukan');
        }

        $actor = \App\Support\SsoAuth::user();
        if ($actor && method_exists($actor, 'canManageTask') && !$actor->canManageTask($task)) {
            return redirect()->route('kegiatan.daftar')->with('error_access', 'Akses ditolak: Anda tidak memiliki izin untuk mengubah kegiatan ini.');
        }

        $request->validate([
            'agenda'       => 'required|string|max:255',
            'tanggal'      => 'required|date',
            'jam'          => 'required|string',
            'tempat'       => 'required|string',
            'status'       => 'required|string',
            'pj'           => 'required|string',
            'tujuan'       => 'nullable|string',
            'anggota'      => 'nullable|array',
        ]);

        $statusStr = (strtolower($request->status) === 'selesai') ? 'Selesai' : 'Sedang Berjalan';
        $progressVal = (strtolower($request->status) === 'selesai') ? 100 : 0;

        $task->update([
            'agenda'           => $request->agenda,
            'text'             => $request->agenda,
            'start_date'       => $request->tanggal,
            'date_akhir'       => $request->tanggal,
            'start_jam'        => strlen($request->jam) === 5 ? $request->jam . ':00' : $request->jam,
            'tempat'           => $request->tempat,
            'status'           => $statusStr,
            'progress'         => $progressVal,
            'penanggung_jawab' => $request->pj,
            'tujuan'           => $request->tujuan,
        ]);

        // Perbarui sub kegiatan jika ada
        if ($request->filled('sub_kegiatan')) {
            $sub = SubKegiatan::where('task_id', $task->id)->first();
            if ($sub) {
                $sub->update(['nama_sub' => $request->sub_kegiatan]);
            } else {
                SubKegiatan::create([
                    'task_id'  => $task->id,
                    'nama_sub' => $request->sub_kegiatan,
                    'tanggal'  => $request->tanggal,
                ]);
            }
        }

        // Perbarui anggota penugasan jika ada input anggota
        if ($request->has('anggota')) {
            $currentAnggota = (array)$request->anggota;

            // Hapus anggota lama yang sudah tidak ada di input baru
            \App\penugasan::where('id_kegiatan', $task->id)
                ->whereNotIn('peserta', $currentAnggota)
                ->delete();

            // Tambahkan anggota baru jika belum ada
            foreach ($currentAnggota as $namaPeserta) {
                $namaPeserta = trim($namaPeserta);
                if (empty($namaPeserta)) continue;

                $exist = \App\penugasan::where('id_kegiatan', $task->id)
                    ->where('peserta', $namaPeserta)
                    ->first();

                if (!$exist) {
                    $userObj = User::where('nama_lengkap', $namaPeserta)->first();
                    \App\penugasan::create([
                        'id_kegiatan'      => $task->id,
                        'peserta'          => $namaPeserta,
                        'niplama'          => $userObj ? $userObj->niplama : '-',
                        'keterangan'       => 'Anggota Tim Kegiatan',
                        'status_kehadiran' => 'Belum Konfirmasi',
                    ]);
                }
            }
        }

        return redirect()->route('kegiatan.daftar')->with('success', 'Kegiatan berhasil diperbarui!');
    }

    /**
     * Import Jadwal Petugas PST dari Template Starla (.xlsx)
     */
    public function uploadTemplatePst(Request $request)
    {
        $defaultPath = 'D:/MAGANG/yang mau dijadikan database/template-petugas-pst september_.xlsx';
        $filePath = null;

        if ($request->hasFile('file_pst') && $request->file('file_pst')->isValid()) {
            $filePath = $request->file('file_pst')->getRealPath();
        } elseif (file_exists($defaultPath)) {
            $filePath = $defaultPath;
        }

        if (!$filePath || !file_exists($filePath)) {
            return redirect()->back()->with('error', 'File template PST tidak ditemukan. Silakan unggah file template .xlsx.');
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);

            // 1. Baca master petugas dari sheet 'petugas'
            $sheetPetugas = $spreadsheet->getSheetByName('petugas');
            $petugasMap = [];
            if ($sheetPetugas) {
                $maxRowP = $sheetPetugas->getHighestRow();
                for ($r = 2; $r <= $maxRowP; $r++) {
                    $nip       = trim((string)$sheetPetugas->getCellByColumnAndRow(1, $r)->getValue());
                    $nama      = trim((string)$sheetPetugas->getCellByColumnAndRow(2, $r)->getValue());
                    $panggilan = strtolower(trim((string)$sheetPetugas->getCellByColumnAndRow(3, $r)->getValue()));

                    if ($panggilan && $nama) {
                        $petugasMap[$panggilan] = [
                            'nip'  => $nip,
                            'nama' => $nama
                        ];
                    }
                }
            }

            // 2. Baca jadwal harian dari sheet 'Entri Disini'
            $sheetEntri = $spreadsheet->getSheetByName('Entri Disini');
            if (!$sheetEntri) {
                return redirect()->back()->with('error', 'Sheet "Entri Disini" tidak ditemukan dalam file Excel.');
            }

            $maxRowE = $sheetEntri->getHighestRow();
            $groupedByDate = [];

            for ($r = 2; $r <= $maxRowE; $r++) {
                $rawTanggal = trim((string)$sheetEntri->getCellByColumnAndRow(1, $r)->getValue());
                $sesi       = trim((string)$sheetEntri->getCellByColumnAndRow(2, $r)->getValue());

                // Hanya proses Sesi 1 dan Sesi 2
                if (empty($rawTanggal) || ($sesi !== '1' && $sesi !== '2')) {
                    continue;
                }

                // Parse tanggal
                try {
                    if (is_numeric($rawTanggal)) {
                        $carbonTgl = \Carbon\Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($rawTanggal));
                    } else {
                        $carbonTgl = \Carbon\Carbon::parse($rawTanggal);
                    }
                } catch (\Exception $e) {
                    continue;
                }

                // Lewati hari Sabtu dan Minggu (hanya hari kerja)
                if ($carbonTgl->isWeekend()) {
                    continue;
                }

                $tglStr = $carbonTgl->format('Y-m-d');

                // Kumpulkan petugas (Kolom C, D, E, F)
                $petugasList = [];
                for ($c = 3; $c <= 6; $c++) {
                    $pCall = strtolower(trim((string)$sheetEntri->getCellByColumnAndRow($c, $r)->getValue()));
                    if ($pCall && isset($petugasMap[$pCall])) {
                        $petugasList[] = $petugasMap[$pCall];
                    } elseif ($pCall) {
                        $u = User::where('nama_lengkap', 'like', '%' . $pCall . '%')->first();
                        if ($u) {
                            $petugasList[] = [
                                'nip'  => $u->niplama,
                                'nama' => $u->nama_lengkap
                            ];
                        } else {
                            $petugasList[] = [
                                'nip'  => 'NIP' . rand(100000, 999999),
                                'nama' => ucfirst($pCall)
                            ];
                        }
                    }
                }

                if (!empty($petugasList)) {
                    $groupedByDate[$tglStr][$sesi] = [
                        'carbon'      => $carbonTgl,
                        'petugasList' => $petugasList,
                    ];
                }
            }

            $importedDays = 0;

            foreach ($groupedByDate as $tglStr => $sesiData) {
                $carbonTgl = null;
                $allOfficersForDay = [];

                foreach ($sesiData as $sesi => $sInfo) {
                    $carbonTgl = $sInfo['carbon'];
                    foreach ($sInfo['petugasList'] as $p) {
                        $allOfficersForDay[] = $p;
                    }
                }

                if (!$carbonTgl) {
                    continue;
                }

                $judulKegiatan = "Pelayanan Statistik Terpadu (PST) (" . $carbonTgl->translatedFormat('d M Y') . ")";
                $isPast = $carbonTgl->lt(\Carbon\Carbon::today());

                // Buat atau Update Task Utama (1 Kegiatan PST per hari)
                $task = Task::where('start_date', $tglStr)
                    ->where(function ($q) {
                        $q->where('jenis_kegiatan', 'Pelayanan Statistik Terpadu (PST)')
                          ->orWhere('text', 'like', '%Pelayanan Statistik Terpadu (PST)%');
                    })
                    ->first();

                if (!$task) {
                    $task = new Task();
                    $task->start_date       = $tglStr;
                    $task->date_akhir       = $tglStr;
                    $task->start_jam        = '08:00:00';
                    $task->end_jam          = '16:00:00';
                    $task->jenis            = 'Kegiatan';
                    $task->jenis_kegiatan   = 'Pelayanan Statistik Terpadu (PST)';
                    $task->tim              = 'Diseminasi dan Layanan Statistik';
                    $task->tempat           = 'Ruang PST BPS Provinsi Sulawesi Tenggara';
                    $task->setuju_rapat     = 1;
                }

                $task->text             = $judulKegiatan;
                $task->penanggung_jawab = 'Ketua Tim PST';
                $task->status           = $isPast ? 'Selesai' : 'Sedang Berjalan';
                $task->progress         = $isPast ? 100 : 0;
                $task->agenda           = "Pelayanan Statistik Terpadu (PST) BPS Provinsi Sulawesi Tenggara pada " . $carbonTgl->translatedFormat('d F Y') . " (Sesi 1: 08:00 - 12:00 WITA, Sesi 2: 13:00 - 16:00 WITA).";
                $task->save();

                // Buat Sub Kegiatan untuk Sesi 1 dan Sesi 2
                foreach ($sesiData as $sesi => $sInfo) {
                    $pList = $sInfo['petugasList'];
                    $namesOnly = array_column($pList, 'nama');
                    $sesiName = "PST Sesi " . $sesi . " (" . ($sesi == '1' ? 'Pagi 08:00 - 12:00' : 'Siang 13:00 - 16:00') . ")";

                    $sub = SubKegiatan::where('task_id', $task->id)
                        ->where(function ($q) use ($sesi) {
                            $q->where('nama_sub', 'like', '%Sesi ' . $sesi . '%')
                              ->orWhere('nama_sub', 'like', 'PST Sesi ' . $sesi . '%');
                        })
                        ->first();

                    if (!$sub) {
                        $sub = new SubKegiatan();
                        $sub->task_id    = $task->id;
                        $sub->start_date = $tglStr;
                        $sub->end_date   = $tglStr;
                        $sub->tim        = 'Diseminasi dan Layanan Statistik';
                    }

                    $sub->nama_sub   = $sesiName;
                    $sub->pj         = $namesOnly[0] ?? 'Petugas PST';
                    $sub->anggota    = json_encode($namesOnly);
                    $sub->status     = $isPast ? 'Selesai' : 'Sedang Berjalan';
                    $sub->progress   = $isPast ? 100 : 0;
                    $sub->keterangan = "Petugas PST Sesi " . $sesi . " (" . ($sesi == '1' ? '08:00 - 12:00' : '13:00 - 16:00') . " WITA): " . implode(', ', $namesOnly);
                    $sub->save();

                    // Simpan penugasan & kirim notifikasi ke masing-masing petugas
                    foreach ($pList as $p) {
                        $existingP = \App\penugasan::where('id_kegiatan', $task->id)
                            ->where(function ($q) use ($p) {
                                $q->where('niplama', $p['nip'])
                                  ->orWhere('peserta', $p['nama']);
                            })
                            ->where('keterangan', 'like', '%Sesi ' . $sesi . '%')
                            ->first();

                        if (!$existingP) {
                            $existingP = new \App\penugasan();
                            $existingP->id_kegiatan = $task->id;
                            $existingP->niplama     = $p['nip'];
                            $existingP->peserta     = $p['nama'];
                            $existingP->status_kehadiran = 'Belum Konfirmasi';
                        }

                        $existingP->keterangan = "Petugas PST Sesi " . $sesi;
                        if ($isPast && empty($existingP->status_kehadiran)) {
                            $existingP->status_kehadiran = 'Hadir';
                        }
                        $existingP->save();

                        // Kirim notifikasi ke akun petugas terkait
                        $userPetugas = User::where('niplama', $p['nip'])
                            ->orWhere('nama_lengkap', $p['nama'])
                            ->first();

                        if ($userPetugas) {
                            $notifExists = \DB::table('notifications')
                                ->where('notifiable_id', $userPetugas->id)
                                ->where('data', 'like', '%"task_id":' . $task->id . '%')
                                ->where('data', 'like', '%"sesi":' . $sesi . '%')
                                ->exists();

                            if (!$notifExists) {
                                \DB::table('notifications')->insert([
                                    'id'              => (string) \Illuminate\Support\Str::uuid(),
                                    'type'            => 'App\Notifications\PenugasanPstNotification',
                                    'notifiable_type' => 'App\User',
                                    'notifiable_id'   => $userPetugas->id,
                                    'data'            => json_encode([
                                        'judul'       => "Penugasan Petugas PST Sesi {$sesi}",
                                        'pesan'       => "Anda ditugaskan sebagai Petugas PST Sesi {$sesi} pada {$carbonTgl->translatedFormat('d F Y')}. Silakan konfirmasi kehadiran Anda.",
                                        'url'         => '/daftarkegiatan/' . $task->id,
                                        'task_id'     => $task->id,
                                        'sesi'        => (int)$sesi,
                                    ]),
                                    'read_at'         => null,
                                    'created_at'      => now(),
                                    'updated_at'      => now(),
                                ]);
                            }
                        }
                    }
                }

                $importedDays++;
            }

            return redirect()->route('kegiatan.daftar')->with('success', "Berhasil mengimpor {$importedDays} hari jadwal Petugas PST (Sesi 1 & 2 dimasukkan ke Sub Kegiatan) dari template Starla! Notifikasi telah dikirimkan ke seluruh petugas.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memproses template PST: ' . $e->getMessage());
        }
    }
}