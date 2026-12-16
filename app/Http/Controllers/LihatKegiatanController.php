<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\kegiatan;
use App\User;
use App\Task;
use Auth;
use DB;
use Session;
use App\penugasan;
class LihatKegiatanController extends Controller
{
    //


    public function lihatKegiatan(Request $request, $id) {
        Task::updateExpiredKegiatanStatus();

        $task = is_numeric($id) ? Task::find($id) : null;
        if (!$task) {
            $task = Task::where('id', $id)
                ->orWhere('text', $id)
                ->orWhere('title', $id)
                ->orWhere('text', urldecode($id))
                ->first();
        }

        // Cek Hak Akses: Hanya pegawai yang ditugaskan pada kegiatan/rapat ini, atau role pemantau (Super Admin, Kepala BPS, Madya, Sekretaris)
        $currentUser = \App\Support\SsoAuth::user();
        if ($currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            $msg = ($task && $task->is_pst)
                ? 'Akses ditolak: Detail kegiatan PST ini hanya dapat diakses oleh Petugas yang bertugas, Admin PST, Pimpinan/Madya, Sekretaris, atau Super Admin.'
                : 'Akses ditolak: Anda tidak ditugaskan pada kegiatan/rapat ini. Hanya pegawai yang terlibat langsung, Pimpinan/Madya, Sekretaris, atau Super Admin yang dapat membukanya.';
            return redirect()->route('kegiatan.kelola')->with('error_access', $msg);
        }

        $notifications = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get() : collect();
        $jumlah_notif  = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->unreadNotifications()->count() : 0;

        // Jika jenis bukan Rapat, tampilkan Halaman Detail Kegiatan khusus
        if ($task && $task->jenis !== 'Rapat') {
            $subKegiatans = \App\SubKegiatan::where('task_id', $task->id)->orderBy('id', 'asc')->get();
            $totalSub = $subKegiatans->count();
            $completedSub = $subKegiatans->where('status', 'Selesai')->count();
            $overallProgress = $totalSub > 0 ? round($subKegiatans->avg('progress')) : ($task->status === 'Selesai' ? 100 : 0);

            // Resolve assigned users (owners & penugasans)
            $rawOwners = $task->owners;
            $ownerList = [];
            if (is_array($rawOwners)) {
                $ownerList = $rawOwners;
            } elseif (is_string($rawOwners) && !empty($rawOwners)) {
                $decoded = json_decode($rawOwners, true);
                if (is_array($decoded)) {
                    $ownerList = $decoded;
                } else {
                    $ownerList = array_filter(array_map('trim', explode(',', $rawOwners)));
                }
            }

            $penugasanNips = \App\penugasan::where('id_kegiatan', $task->id)->pluck('niplama')->filter()->toArray();
            $penugasanPeserta = \App\penugasan::where('id_kegiatan', $task->id)->pluck('peserta')->filter()->toArray();
            $combinedList = array_unique(array_merge($ownerList, $penugasanNips, $penugasanPeserta));

            $assignedUsers = collect();
            if (!empty($combinedList)) {
                $assignedUsers = User::whereIn('niplama', $combinedList)
                    ->orWhereIn('nama_lengkap', $combinedList)
                    ->orWhereIn('username', $combinedList)
                    ->get();
            }

            // Resolve PJ User
            $pjName = $task->penanggung_jawab ?? ($task->pemimpin ?? '');
            $pjUser = null;
            if (!empty($pjName)) {
                $pjUser = User::where('nama_lengkap', $pjName)
                    ->orWhere('username', $pjName)
                    ->orWhere('niplama', $pjName)
                    ->first();
            }

            $masterGroups = \App\master_group::all();
            $allUsers = User::getPegawaiBps();
            $usersByGroup = \App\group::join('users', 'users.niplama', '=', 'groups.niplama')
                ->where('users.username', '!=', 'admin')
                ->where('users.nama_lengkap', '!=', 'Administrator')
                ->select('groups.grup', 'users.id', 'users.niplama', 'users.nama_lengkap', 'users.username')
                ->get()
                ->groupBy('grup');

            return view('detail_kegiatan', compact(
                'task',
                'subKegiatans',
                'totalSub',
                'completedSub',
                'overallProgress',
                'assignedUsers',
                'pjUser',
                'masterGroups',
                'allUsers',
                'usersByGroup',
                'notifications',
                'jumlah_notif'
            ));
        }

        $realId = $task ? $task->id : (is_numeric($id) ? (int) $id : 0);
        $attendance = self::buildRapatAttendance($task, $realId);
        $kegiatans = $attendance['peserta'];

        $a = 1;    
        $category = DB::table("master_organisasi")->pluck("nm_organisasi","id");

        $start = $request->input('start');
        $end = $request->input('end');

        Session::put('key', $start);
        Session::put('key2', $end); 

        $a = Session::get('key');
        $b = Session::get('key2');

        $notifications = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get() : collect();
        $jumlah_notif  = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->unreadNotifications()->count() : 0;
        $qrUrlHadir    = \App\Http\Controllers\KegiatanController::getQrUrl('scan-qr/' . ($task ? $task->id : $id));

        return view('lihatKegiatan', compact('kegiatans', 'task', 'a', 'id', 'start', 'end', 'category', 'notifications', 'jumlah_notif', 'qrUrlHadir'));
    }
        
    public function setuju_rapat(Request $request)
    {
        $statusRapat = (int)$request->input('setuju_rapat');
        $statusPemimpin = $statusRapat === 1 ? 'Disetujui' : ($statusRapat === 3 ? 'Ditolak' : 'Menunggu');
        $statusTeks = $statusRapat === 1 ? 'Disetujui' : ($statusRapat === 3 ? 'Ditolak' : 'Menunggu Persetujuan');
        $taskId = $request->input('id');

        $task = Task::find($taskId);
        if ($task) {
            $isSelesai = (!empty($task->notulen) || ($task->notulen_selesai ?? 0) == 1);
            $rapatEnd = $task->date_akhir ?: ($task->start_date ?: date('Y-m-d'));
            $jamAkhirClean = trim($task->end_jam ?: '23:59:59');
            if (strlen($jamAkhirClean) === 5) {
                $jamAkhirClean .= ':00';
            }
            $isLewatWaktu = false;
            try {
                $waktuAkhirRapat = \Carbon\Carbon::parse($rapatEnd . ' ' . $jamAkhirClean);
                $isLewatWaktu = \Carbon\Carbon::now()->greaterThan($waktuAkhirRapat) && !$isSelesai;
            } catch (\Exception $e) {
                $isLewatWaktu = false;
            }

            if ($isLewatWaktu) {
                return redirect()->back()->with(['error' => 'Aksi persetujuan ditolak: Jadwal rapat telah melewati batas waktu pelaksanaan (kedaluwarsa/batal).']);
            }

            // Pastikan hanya Pemimpin Rapat, Ketua Tim/PJ, atau Super Admin yang dapat menyetujui/menolak
            $actor = \App\Support\SsoAuth::user();
            if ($actor && !$actor->canApproveTask($task)) {
                return redirect()->back()->with(['error' => 'Aksi ditolak: Hanya Pemimpin Rapat, Ketua Tim/PJ, atau Super Admin yang dapat menyetujui atau menolak rapat ini.']);
            }

            $task->update([
                'setuju_rapat'    => $statusRapat,
                'status_pemimpin' => $statusPemimpin,
                'status'          => $statusTeks,
            ]);

            $pjNama = $actor ? $actor->nama_lengkap : ($task->penanggung_jawab ?: ($task->pemimpin ?: 'Ketua Tim / PJ'));
            $jenis = $task->jenis ?: 'Kegiatan';

            // Kirim notifikasi realtime ke seluruh peserta, anggota tim, notulis, dan dokumentasi
            $allUsers = User::all();
            $usersById = $allUsers->keyBy('id');
            $participantIds = [];

            // Dari penugasans
            $penugasanUsers = \App\penugasan::where('id_kegiatan', $task->id)->get();
            foreach ($penugasanUsers as $p) {
                $u = User::findByIdentifier($p->niplama, $allUsers) ?: User::findByIdentifier($p->peserta, $allUsers);
                if ($u) {
                    $participantIds[] = (int)$u->id;
                }
            }

            // Dari owners (bisa berupa array atau string dipisah koma)
            $owners = $task->owners;
            if (is_string($owners) && trim($owners) !== '') {
                $decoded = json_decode($owners, true);
                $owners = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $owners)));
            }
            if (is_array($owners)) {
                foreach ($owners as $own) {
                    $u = User::findByIdentifier((string)$own, $allUsers);
                    if ($u) {
                        $participantIds[] = (int)$u->id;
                    }
                }
            }

            // Dari sub kegiatan
            $subMembers = \App\SubKegiatan::where('task_id', $task->id)->get();
            foreach ($subMembers as $sub) {
                if (!empty($sub->anggota_list)) {
                    foreach ($sub->anggota_list as $ang) {
                        $u = User::findByIdentifier((string)$ang, $allUsers);
                        if ($u) {
                            $participantIds[] = (int)$u->id;
                        }
                    }
                }
            }

            $participantIds = array_unique(array_filter($participantIds));

            $judulNotif = $statusRapat === 1
                ? ($jenis . ' Disetujui: ' . $task->text)
                : ($jenis . ' Ditolak: ' . $task->text);

            $pesanNotif = $statusRapat === 1
                ? ($jenis . ' "' . $task->text . '" telah disetujui oleh ' . $pjNama . '. Agenda telah resmi aktif dan masuk ke Tugas Saya.')
                : ($jenis . ' "' . $task->text . '" ditolak oleh ' . $pjNama . '.');

            $pushSafeNotif = function (?User $u, string $type, string $judul, string $pesan, string $url, string $legacy = 'rapat') {
                if (!$u || empty($u->id)) {
                    return;
                }
                $payload = ['judul' => $judul, 'pesan' => $pesan, 'url' => $url];
                if (class_exists(\App\Support\PstRotationHelper::class)) {
                    \App\Support\PstRotationHelper::insertNotificationRow($u, (int)$u->id, $type, $payload, $legacy);
                } else {
                    DB::table('notifications')->insert([
                        'id'              => (string) Str::uuid(),
                        'type'            => $type,
                        'notifiable_type' => 'App\User',
                        'notifiable_id'   => $u->id,
                        'data'            => json_encode($payload),
                        'read_at'         => null,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                }
            };

            foreach ($participantIds as $userId) {
                if ($userId !== (int)\App\Support\SsoAuth::id()) {
                    $pushSafeNotif($usersById->get($userId), 'App\Notifications\KegiatanStatusNotification', $judulNotif, $pesanNotif, '/daftarkegiatan/' . $task->id, 'rapat_status');
                }
            }

            // Notifikasi khusus untuk Notulis ketika Rapat Disetujui
            if ($statusRapat === 1 && !empty($task->notulis)) {
                $userNotulis = User::findByIdentifier($task->notulis, $allUsers);
                if ($userNotulis) {
                    $pushSafeNotif(
                        $userNotulis,
                        'App\Notifications\NotulisRapatNotification',
                        'Rapat Disetujui - Silakan Isi Notulen',
                        'Rapat "' . $task->text . '" telah disetujui oleh ' . $pjNama . '. Silakan membuka detail rapat untuk mengisi Hasil Pembahasan Rapat, Tautan Bahan/Materi, dan Tautan Foto Dokumentasi.',
                        '/daftarkegiatan/' . $task->id,
                        'rapat_notulis'
                    );
                }
            }

            // Notifikasi khusus untuk Tim Dokumentasi ketika Rapat Disetujui
            if ($statusRapat === 1 && !empty($task->tim_dokumentasi)) {
                $userDok = User::findByIdentifier($task->tim_dokumentasi, $allUsers);
                if ($userDok) {
                    $pushSafeNotif(
                        $userDok,
                        'App\Notifications\PeranKhususNotification',
                        'Rapat Disetujui - Dokumentasi Rapat',
                        'Rapat "' . $task->text . '" telah disetujui oleh ' . $pjNama . '. Silakan menyiapkan dan menautkan foto dokumentasi pelaksanaan rapat.',
                        '/daftarkegiatan/' . $task->id,
                        'rapat_dokumentasi'
                    );
                }
            }
        }

        $msg = $statusRapat === 1 ? 'Berhasil menyetujui kegiatan/rapat.' : 'Berhasil menolak kegiatan/rapat.';
        return redirect()->back()->with(['success' => $msg]);
    }    
        

        public function tambah_penugasan(Request $request)
    {
        /// membuat validasi untuk title dan content wajib diisi
   
         
        /// insert setiap request dari form ke dalam database via model
        /// jika menggunakan metode ini, maka nama field dan nama form harus sama


        $input['peserta'] = $request->input('peserta');

        $jumlah_peserta = $input['peserta'];
    

      
        for ($i = 0; $i <= count($jumlah_peserta) - 1; $i++) {
            $tugas = new penugasan;
            $tugas->id_kegiatan = $request->tes;
            $tugas->peserta = $input['peserta'][$i];
            $simpan = $tugas->save();
        }
      
         
        /// redirect jika sukses menyimpan data
        return redirect()->back()->with(['success' => 'Berhasil Membuat Penugasan'])->withInput($request->all);
    }

    public function destroy($id)
    {

        penugasan::where('id', $id)->delete();
       
   


        return redirect()->back();
    }

    public function index(Request $request)
    {
        {
            $pegawais = User::all();
        $pegawai = $request->input('peserta');

            $events = [];
            $data = task::join('penugasans', 'penugasans.id_kegiatan','=','tasks.id')
            ->where('penugasans.peserta',$pegawai )
           ->get();
            
            if($data->count()) {
                foreach ($data as $key => $value) {
                    $events[] = [
                        'title' => $value->title,
                        'allDay' => true,
                        'start' => (new \DateTime($value->start))->format('Y-m-d H:i:s'),
                        'end' => (new \DateTime($value->end.' +1 day'))->format('Y-m-d H:i:s'),
                        'color' => '#f05050',
                        'url' => url('/daftarkegiatan/' . $value->id),
                    ];
                }
            }
            return view('fullcalender', compact('events', 'pegawais'));
        }
}
public function updateNotulen(Request $request)
{
    $request->validate([
        'id' => 'required',
    ]);

    $task = Task::findOrFail($request->id);
    $notulenActor = \App\Support\SsoAuth::user();
    if ($notulenActor && !$notulenActor->canAccessDetailKegiatan($task)) {
        $denyMsg = 'Akses ditolak: Anda tidak ditugaskan pada rapat ini sehingga tidak dapat memperbarui notulen.';
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $denyMsg], 403);
        }
        return back()->with('error', $denyMsg);
    }

    // Cek apakah jadwal pelaksanaan rapat telah lewat batas waktu
    $isSelesai = (!empty($task->notulen) || ($task->notulen_selesai ?? 0) == 1);
    $rapatEnd = $task->date_akhir ?: ($task->start_date ?: date('Y-m-d'));
    $jamAkhirClean = trim($task->end_jam ?: '23:59:59');
    if (strlen($jamAkhirClean) === 5) {
        $jamAkhirClean .= ':00';
    }
    $isLewatWaktu = false;
    try {
        $waktuAkhirRapat = \Carbon\Carbon::parse($rapatEnd . ' ' . $jamAkhirClean);
        $isLewatWaktu = \Carbon\Carbon::now()->greaterThan($waktuAkhirRapat);
    } catch (\Exception $e) {
        $isLewatWaktu = false;
    }

    if ($isLewatWaktu) {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'Pengisian notulen ditolak: Waktu pelaksanaan rapat telah melewati batas jadwal (kedaluwarsa/batal).'
            ], 422);
        }
        return back()->with('error', 'Pengisian notulen ditolak: Waktu pelaksanaan rapat telah melewati batas jadwal (kedaluwarsa/batal).');
    }

    $notulenText = $request->input('notulen');
    $materiLink  = $request->input('materi_link');
    $fotoLink    = $request->input('foto_link');

    $task->notulen         = $notulenText;
    $task->materi_link     = $materiLink;
    $task->foto_link       = $fotoLink;
    $task->notulen_selesai = 1;
    $task->status          = 'Selesai';
    $task->progress        = 100;
    $task->save();

    $updaterNama = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->nama_lengkap : 'Notulis / Petugas Rapat';

    // Kirim notifikasi "Rapat Telah Selesai" ke seluruh pihak terkait:
    // PJ / Ketua Tim, Pemimpin Rapat, Peserta Rapat, Notulis, dan Tim Dokumentasi
    $allUsers = User::all();
    $notifyUserIds = [];

    $collectByRaw = function ($raw) use (&$notifyUserIds, $allUsers) {
        if (empty($raw)) {
            return;
        }
        $items = [];
        if (is_array($raw)) {
            $items = $raw;
        } else {
            $str = trim((string) $raw);
            $decoded = json_decode($str, true);
            if (is_array($decoded)) {
                $items = $decoded;
            } else {
                $items = preg_split('/[;\r\n]+/', $str) ?: [$str];
            }
        }
        foreach ($items as $token) {
            $token = trim((string) $token);
            if ($token === '') {
                continue;
            }
            $u = User::findByIdentifier($token, $allUsers);
            if ($u) {
                $notifyUserIds[] = (int) $u->id;
            }
        }
    };

    // 1. PJ / Ketua Tim & Pemimpin Rapat
    $collectByRaw($task->penanggung_jawab ?? null);
    $collectByRaw($task->pemimpin ?? null);

    // 2. Notulis & Tim Dokumentasi
    $collectByRaw($task->notulis ?? null);
    $collectByRaw($task->tim_dokumentasi ?? null);

    // 3. Seluruh Peserta Rapat (dari tabel penugasans dan kolom owners)
    $collectByRaw($task->owners ?? null);
    $penugasanRows = DB::table('penugasans')->where('id_kegiatan', $task->id)->get(['niplama', 'peserta']);
    foreach ($penugasanRows as $pr) {
        $u = !empty($pr->niplama) ? User::findByIdentifier($pr->niplama, $allUsers) : null;
        if (!$u && !empty($pr->peserta)) {
            $u = User::findByIdentifier($pr->peserta, $allUsers);
        }
        if ($u) {
            $notifyUserIds[] = (int) $u->id;
        }
    }

    $usersById = $allUsers->keyBy('id');
    $notifyUserIds = array_values(array_unique(array_filter($notifyUserIds)));
    foreach ($notifyUserIds as $userId) {
        $recipientUser = $usersById->get((int) $userId);
        \App\Support\PstRotationHelper::insertNotificationRow(
            $recipientUser,
            (int) $userId,
            'App\\Notifications\\KegiatanNotification',
            [
                'judul'   => 'Rapat Telah Selesai: ' . $task->text,
                'pesan'   => 'Rapat "' . $task->text . '" telah diselesaikan beserta notulen dan foto dokumentasi oleh ' . $updaterNama . '. Terima kasih atas partisipasi Anda.',
                'url'     => '/daftarkegiatan/' . $task->id,
                'type'    => 'rapat_selesai',
                'task_id' => $task->id,
            ],
            'rapat_selesai'
        );
    }

    $notifCount = count($notifyUserIds);
    $doneMessage = "Rapat telah selesai! Notulen & foto dokumentasi tersimpan dan notifikasi telah dikirim ke {$notifCount} orang (PJ/Ketua Tim, Peserta Rapat, Notulis & Dokumentasi).";

    if ($request->expectsJson() || $request->ajax()) {
        return response()->json([
            'success'      => true,
            'message'      => $doneMessage,
            'notified_cnt' => $notifCount,
            'task'         => [
                'id'              => $task->id,
                'notulen'         => $task->notulen,
                'materi_link'     => $task->materi_link,
                'foto_link'       => $task->foto_link,
                'notulen_selesai' => 1,
                'status'          => 'Selesai',
            ]
        ]);
    }

    return back()->with('success', $doneMessage);
}

public function detailKegiatan($id)
{
    $kegiatan = Task::findOrFail($id);

    return view('displayKegiatan', compact('kegiatan'));
}

public function setupAkunKetuaTim()
{
    $defaultPassword = 'password';
    $pjs = DB::table('agenda_ketua_tim')
        ->whereNotNull('pj')
        ->where('pj', '!=', '')
        ->pluck('pj')
        ->unique()
        ->values();

    $listKetua = $pjs->push('A. Ranuwirawan Rahim')->unique()->values();
    $createdAccounts = [];

    foreach ($listKetua as $nama) {
        $nama = trim($nama);
        if (empty($nama)) continue;

        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nama));
        $email = $slug . '@bps.go.id';

        $user = User::where('nama_lengkap', $nama)->orWhere('email', $email)->first();

        if (!$user) {
            $user = new User();
            $user->nama_lengkap = $nama;
            $user->username = $slug;
            $user->email = $email;
            $user->password = \Illuminate\Support\Facades\Hash::make($defaultPassword);
            $user->niplama = '7400' . rand(10000, 99999);
            $user->nipbaru = '19800101' . date('Y') . '01100' . rand(1, 9);
            $user->save();

            DB::table('users_jabatan')->insert([
                'id_users' => $user->id,
                'id_satker' => 7400,
                'id_organisasi' => 1,
                'id_jabatan' => 1,
                'nm_jabatan' => 'Ketua Tim / PJ',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $user->nama_lengkap = $nama;
            $user->username = $slug;
            $user->password = \Illuminate\Support\Facades\Hash::make($defaultPassword);
            $user->save();
        }

        $createdAccounts[] = [
            'nama' => $nama,
            'email' => $user->email,
            'password' => $defaultPassword,
            'niplama' => $user->niplama,
        ];
    }

    $notifications = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get() : collect();
    $jumlah_notif = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->unreadNotifications()->count() : 0;

    return view('setup_akun_sukses', compact('createdAccounts', 'notifications', 'jumlah_notif'));
}

public function switchAccount(Request $request)
{
    $email = $request->input('email');
    $user = User::where('email', $email)->first();
    if ($user) {
        Auth::login($user);
        return redirect()->back()->with(['success' => 'Berhasil beralih ke akun: ' . $user->nama_lengkap]);
    }
    return redirect()->back()->withErrors(['error' => 'Akun tidak ditemukan.']);
}

    /**
     * Normalisasi label status kehadiran peserta rapat agar selalu konsisten dan akurat.
     */
    public static function normalizeAttendanceStatus(?string $raw): string
    {
        $val = strtolower(trim((string) $raw));
        if ($val === '' || in_array($val, ['belum hadir', 'belum konfirmasi', 'belum', 'terjadwal', 'menunggu', '-'], true)) {
            return 'Belum Hadir';
        }
        if (in_array($val, ['hadir', 'selesai', 'terverifikasi', 'present'], true)) {
            return 'Hadir';
        }
        if (str_contains($val, 'kegiatan lain') || str_contains($val, 'agenda lain') || str_contains($val, 'dinas luar') || str_contains($val, 'tugas luar')) {
            return 'Sedang Ada Kegiatan Lain';
        }
        if (str_contains($val, 'tidak hadir') || in_array($val, ['izin', 'cuti', 'sakit', 'berhalangan', 'alpa', 'absen'], true)) {
            return 'Tidak Hadir';
        }
        return 'Belum Hadir';
    }

    /**
     * Prioritas penggabungan bila ada duplikat baris penugasan untuk peserta yang sama.
     */
    protected static function attendancePriority(string $status): int
    {
        return match ($status) {
            'Hadir'                    => 4,
            'Sedang Ada Kegiatan Lain' => 3,
            'Tidak Hadir'              => 2,
            default                    => 1,
        };
    }

    /**
     * Bangun daftar kehadiran peserta rapat yang 100% akurat & bebas duplikat
     * (dipakai bersama oleh Detail Rapat, API Polling, Unduh PDF & Unduh Excel).
     */
    public static function buildRapatAttendance(?Task $task, int $realId): array
    {
        $allUsers = User::select('id', 'nama_lengkap', 'niplama', 'nipbaru', 'username', 'email')->get();

        $existingPenugasans = penugasan::where('id_kegiatan', $realId)
            ->orderByDesc('waktu_kehadiran')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $rawOwners = $task ? $task->owners : null;
        $ownerList = [];
        if (is_array($rawOwners)) {
            $ownerList = $rawOwners;
        } elseif (is_string($rawOwners) && !empty($rawOwners)) {
            $decoded = json_decode($rawOwners, true);
            if (is_array($decoded)) {
                $ownerList = $decoded;
            } else {
                $ownerList = array_filter(array_map('trim', explode(',', $rawOwners)));
            }
        }

        $mergedByKey = [];

        $makeItem = function (array $d) use ($task, $realId) {
            return (object) [
                'text'             => $task ? $task->text : '',
                'abc'              => $d['nama'],
                'def'              => $d['niplama'],
                'nipbaru'          => $d['nipbaru'],
                'id_penugasan'     => $d['id_penugasan'],
                'is_tamu'          => $d['is_tamu'],
                'instansi'         => $d['instansi'],
                'jabatan'          => $d['jabatan'],
                'agenda'           => $task ? $task->agenda : '',
                'tempat'           => $task ? $task->tempat : '',
                'start_date'       => $task ? $task->start_date : '',
                'date_akhir'       => $task ? $task->date_akhir : '',
                'setuju_rapat'     => $task ? $task->setuju_rapat : 0,
                'id'               => $task ? $task->id : $realId,
                'start_jam'        => $task ? $task->start_jam : '',
                'end_jam'          => $task ? $task->end_jam : '',
                'pemimpin'         => $task ? $task->pemimpin : '',
                'penanggung_jawab' => $task ? $task->penanggung_jawab : '',
                'notulis'          => $task ? $task->notulis : '',
                'tim_dokumentasi'  => $task ? $task->tim_dokumentasi : '',
                'surat'            => $task ? $task->surat : '',
                'notulen'          => $task ? $task->notulen : '',
                'materi_link'      => $task ? $task->materi_link : '',
                'foto_link'        => $task ? $task->foto_link : '',
                'notulen_selesai'  => $task ? $task->notulen_selesai : 0,
                'created_at'       => $task ? $task->created_at : now(),
                'id_keg'           => $realId,
                'status_kehadiran' => $d['status'],
                'keterangan'       => $d['keterangan'],
                'waktu_kehadiran'  => $d['waktu_kehadiran'],
            ];
        };

        $cleanValidTime = function ($rawTime, $fallbackUpdatedAt, string $status): ?string {
            if ($status === 'Belum Hadir') {
                return null;
            }
            $raw = trim((string) ($rawTime ?? ''));
            if ($raw !== '' && !str_starts_with($raw, '0000-00-00') && !str_starts_with($raw, '-0001')) {
                return $raw;
            }
            $fb = trim((string) ($fallbackUpdatedAt ?? ''));
            if ($fb !== '' && !str_starts_with($fb, '0000-00-00') && !str_starts_with($fb, '-0001')) {
                return $fb;
            }
            return null;
        };

        foreach ($existingPenugasans as $p) {
            $rawKet = (string) ($p->keterangan ?? '');
            $rawNip = trim((string) ($p->niplama ?? ''));
            $rawPeserta = trim((string) ($p->peserta ?? ''));

            $isTamu = ($rawNip === 'EKSTERNAL' || str_contains($rawKet, 'Tamu Eksternal') || str_contains($rawKet, 'Instansi:'));
            $instansi = '';
            $jabatan = '';
            if ($isTamu) {
                if (preg_match('/Instansi:\s*([^|]+)/i', $rawKet, $m)) {
                    $instansi = trim($m[1]);
                }
                if (preg_match('/Jabatan:\s*([^|]+)/i', $rawKet, $m)) {
                    $jabatan = trim($m[1]);
                }
            }

            $matchedUser = null;
            if (!$isTamu) {
                if ($rawNip !== '' && $rawNip !== '-') {
                    $matchedUser = User::findByIdentifier($rawNip, $allUsers);
                }
                if (!$matchedUser && $rawPeserta !== '' && $rawPeserta !== '-') {
                    $matchedUser = User::findByIdentifier($rawPeserta, $allUsers);
                }
            }

            $nama = $isTamu
                ? ($rawPeserta ?: 'Tamu Eksternal')
                : ($matchedUser ? $matchedUser->nama_lengkap : ($rawPeserta ?: ($rawNip ?: 'Peserta')));
            $nipLama = $isTamu
                ? (($rawNip !== '' && $rawNip !== 'EKSTERNAL') ? $rawNip : '-')
                : ($matchedUser && !empty($matchedUser->niplama) ? $matchedUser->niplama : ($rawNip !== '' ? $rawNip : '-'));
            $nipBaru = $isTamu
                ? (($nipLama !== '-') ? $nipLama : '-')
                : ($matchedUser && !empty($matchedUser->nipbaru) ? $matchedUser->nipbaru : '-');

            $status = self::normalizeAttendanceStatus($p->status_kehadiran ?? null);
            $waktu = $cleanValidTime($p->waktu_kehadiran ?? null, $p->updated_at ?? null, $status);

            if ($isTamu) {
                $dedupKey = 'tamu:' . strtolower(trim($nama)) . '|' . strtolower(trim($instansi));
            } elseif ($matchedUser) {
                $dedupKey = 'uid:' . $matchedUser->id;
            } elseif ($nipLama !== '' && $nipLama !== '-') {
                $dedupKey = 'nip:' . strtolower($nipLama);
            } else {
                $dedupKey = 'name:' . User::normalizePersonName($nama);
            }

            $candidate = $makeItem([
                'nama'            => $nama,
                'niplama'         => $nipLama,
                'nipbaru'         => $nipBaru,
                'id_penugasan'    => $p->id,
                'is_tamu'         => $isTamu,
                'instansi'        => $instansi,
                'jabatan'         => $jabatan,
                'status'          => $status,
                'keterangan'      => $p->keterangan,
                'waktu_kehadiran' => $waktu,
            ]);

            if (!isset($mergedByKey[$dedupKey])) {
                $mergedByKey[$dedupKey] = $candidate;
            } else {
                $prev = $mergedByKey[$dedupKey];
                $prevPrio = self::attendancePriority($prev->status_kehadiran);
                $candPrio = self::attendancePriority($candidate->status_kehadiran);
                // Prioritaskan status yang sudah terkonfirmasi; jika sama, ambil waktu terbaru
                if ($candPrio > $prevPrio || ($candPrio === $prevPrio && !empty($candidate->waktu_kehadiran) && (empty($prev->waktu_kehadiran) || $candidate->waktu_kehadiran > $prev->waktu_kehadiran))) {
                    $mergedByKey[$dedupKey] = $candidate;
                }
            }
        }

        // Gabungkan peserta dari task->owners yang belum punya baris di penugasans
        foreach ($ownerList as $own) {
            $ownStr = trim((string) $own);
            if ($ownStr === '') {
                continue;
            }
            $u = User::findByIdentifier($ownStr, $allUsers);
            $nama = $u ? $u->nama_lengkap : $ownStr;
            $nipLama = $u && !empty($u->niplama) ? $u->niplama : $ownStr;
            $nipBaru = $u && !empty($u->nipbaru) ? $u->nipbaru : '-';

            if ($u) {
                $dedupKey = 'uid:' . $u->id;
            } elseif ($nipLama !== '' && $nipLama !== '-') {
                $dedupKey = 'nip:' . strtolower($nipLama);
            } else {
                $dedupKey = 'name:' . User::normalizePersonName($nama);
            }

            // Cek juga apakah sudah masuk lewat normalisasi nama (mis. penugasan tersimpan manual)
            $normTarget = User::normalizePersonName($nama);
            $alreadyExists = isset($mergedByKey[$dedupKey]);
            if (!$alreadyExists && $normTarget !== '') {
                foreach ($mergedByKey as $existingItem) {
                    if (!$existingItem->is_tamu && (
                        ($nipLama !== '-' && strcasecmp((string) $existingItem->def, (string) $nipLama) === 0)
                        || ($nipBaru !== '-' && strcasecmp((string) $existingItem->nipbaru, (string) $nipBaru) === 0)
                        || User::normalizePersonName($existingItem->abc) === $normTarget
                    )) {
                        $alreadyExists = true;
                        break;
                    }
                }
            }

            if (!$alreadyExists) {
                $mergedByKey[$dedupKey] = $makeItem([
                    'nama'            => $nama,
                    'niplama'         => $nipLama,
                    'nipbaru'         => $nipBaru,
                    'id_penugasan'    => null,
                    'is_tamu'         => false,
                    'instansi'        => '',
                    'jabatan'         => '',
                    'status'          => 'Belum Hadir',
                    'keterangan'      => null,
                    'waktu_kehadiran' => null,
                ]);
            }
        }

        $peserta = collect(array_values($mergedByKey))->sort(function ($a, $b) {
            $pA = self::attendancePriority($a->status_kehadiran);
            $pB = self::attendancePriority($b->status_kehadiran);
            if ($pA !== $pB) {
                return $pB <=> $pA; // Yang sudah hadir tampil rapi di atas
            }
            return strcasecmp((string) $a->abc, (string) $b->abc);
        })->values();

        $summary = [
            'total'         => $peserta->count(),
            'hadir'         => $peserta->where('status_kehadiran', 'Hadir')->count(),
            'tidak_hadir'   => $peserta->where('status_kehadiran', 'Tidak Hadir')->count(),
            'kegiatan_lain' => $peserta->where('status_kehadiran', 'Sedang Ada Kegiatan Lain')->count(),
            'belum_hadir'   => $peserta->where('status_kehadiran', 'Belum Hadir')->count(),
        ];

        return [
            'peserta' => $peserta,
            'summary' => $summary,
        ];
    }

    /**
     * Koreksi / update manual status kehadiran peserta rapat oleh Pemimpin / PJ / Notulis / Admin.
     */
    public function updateStatusPeserta(Request $request, $id)
    {
        $task = Task::findOrFail($id);
        $actor = \App\Support\SsoAuth::user();
        $isAllowed = $actor && (
            $actor->canApproveTask($task)
            || $actor->matchesPersonIdentifier($task->notulis ?? null)
            || $actor->matchesPersonIdentifier($task->tim_dokumentasi ?? null)
        );
        if (!$isAllowed) {
            return response()->json(['success' => false, 'message' => 'Hanya Pemimpin Rapat, PJ, Notulis, atau Admin yang dapat memperbarui status kehadiran peserta.'], 403);
        }

        $status = self::normalizeAttendanceStatus($request->input('status_kehadiran'));
        $niplama = trim((string) $request->input('niplama', ''));
        $nama = trim((string) $request->input('nama', ''));
        $idPenugasan = $request->input('id_penugasan');
        $keterangan = trim((string) $request->input('keterangan', ''));

        $waktu = ($status !== 'Belum Hadir') ? \Carbon\Carbon::now('Asia/Makassar') : null;

        $allUsers = User::select('id', 'nama_lengkap', 'niplama', 'nipbaru', 'username', 'email')->get();
        $matchedUser = User::findByIdentifier($niplama !== '' && $niplama !== '-' ? $niplama : $nama, $allUsers);
        if (!$matchedUser && $nama !== '') {
            $matchedUser = User::findByIdentifier($nama, $allUsers);
        }

        $canonicalNip = $matchedUser && !empty($matchedUser->niplama) ? $matchedUser->niplama : ($niplama ?: '-');
        $canonicalNama = $matchedUser ? $matchedUser->nama_lengkap : ($nama ?: 'Peserta');
        $normName = User::normalizePersonName($canonicalNama);

        $rows = penugasan::where('id_kegiatan', $task->id)->get()->filter(function ($r) use ($idPenugasan, $canonicalNip, $matchedUser, $normName) {
            if (!empty($idPenugasan) && (int) $r->id === (int) $idPenugasan) {
                return true;
            }
            $rNip = trim((string) ($r->niplama ?? ''));
            $rNama = trim((string) ($r->peserta ?? ''));
            if ($canonicalNip !== '' && $canonicalNip !== '-' && $rNip !== '' && strcasecmp($rNip, $canonicalNip) === 0) {
                return true;
            }
            if ($matchedUser && !empty($matchedUser->nipbaru) && strcasecmp($rNip, $matchedUser->nipbaru) === 0) {
                return true;
            }
            if ($normName !== '' && $rNama !== '' && User::normalizePersonName($rNama) === $normName) {
                return true;
            }
            return false;
        });

        if ($rows->isNotEmpty()) {
            foreach ($rows as $row) {
                $row->status_kehadiran = $status;
                $row->waktu_kehadiran = $waktu;
                if ($keterangan !== '') {
                    $row->keterangan = $keterangan;
                }
                if ($canonicalNip !== '-' && (empty($row->niplama) || $row->niplama === '-')) {
                    $row->niplama = $canonicalNip;
                }
                if ($canonicalNama !== '' && (empty($row->peserta) || $row->peserta === '-')) {
                    $row->peserta = $canonicalNama;
                }
                $row->save();
            }
        } else {
            penugasan::create([
                'id_kegiatan'      => $task->id,
                'niplama'          => $canonicalNip,
                'peserta'          => $canonicalNama,
                'status_kehadiran' => $status,
                'keterangan'       => $keterangan !== '' ? $keterangan : null,
                'waktu_kehadiran'  => $waktu,
            ]);
        }

        if ($status === 'Hadir' && $canonicalNip !== '' && $canonicalNip !== '-') {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('presensis') && \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'id_kegiatan')) {
                    $hasJenisCol = \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'jenis_presensi');
                    $jenisLog = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';
                    $dupQ = DB::table('presensis')
                        ->where('niplama', $canonicalNip)
                        ->where('id_kegiatan', (int) $task->id);
                    if ($hasJenisCol) {
                        $dupQ->where('jenis_presensi', $jenisLog);
                    }
                    if (!$dupQ->exists()) {
                        $pRow = [
                            'niplama'     => $canonicalNip,
                            'status'      => 1,
                            'id_kegiatan' => (int) $task->id,
                            'ket_dinas'   => 'Hadir ' . ($task->jenis ?: 'Kegiatan') . ': ' . $task->text,
                            'created_at'  => ($waktu ?: \Carbon\Carbon::now('Asia/Makassar'))->format('Y-m-d H:i:s'),
                        ];
                        if ($hasJenisCol) {
                            $pRow['jenis_presensi'] = $jenisLog;
                        }
                        DB::table('presensis')->insert($pRow);
                    }
                }
            } catch (\Throwable $e) {
                // abaikan
            }
        }

        $attendance = self::buildRapatAttendance($task, (int) $task->id);
        return response()->json([
            'success' => true,
            'message' => "Status kehadiran {$canonicalNama} diperbarui menjadi {$status}.",
            'summary' => $attendance['summary'],
        ]);
    }

    /**
     * Unduh Daftar Hadir Rapat dalam format PDF resmi berkop BPS Prov Sultra.
     */
    public function downloadDaftarHadirPdf($id)
    {
        $task = Task::findOrFail($id);
        $currentUser = \App\Support\SsoAuth::user();
        if ($currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            abort(403, 'Akses ditolak: Anda tidak ditugaskan pada rapat ini sehingga tidak dapat mengunduh daftar hadir.');
        }
        $attendance = self::buildRapatAttendance($task, (int) $task->id);
        $nowWita = \Carbon\Carbon::now('Asia/Makassar')->locale('id');

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('rapat.daftar_hadir_pdf', [
            'task'        => $task,
            'peserta'     => $attendance['peserta'],
            'summary'     => $attendance['summary'],
            'printedDate' => $nowWita->translatedFormat('d F Y'),
            'printedAt'   => $nowWita->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'portrait');

        $slug = Str::slug($task->text ?: 'rapat-' . $task->id);
        return $pdf->download("daftar-hadir-{$slug}.pdf");
    }

    /**
     * Unduh Daftar Hadir Rapat dalam format Excel (.xlsx).
     */
    public function downloadDaftarHadirExcel($id)
    {
        $task = Task::findOrFail($id);
        $currentUser = \App\Support\SsoAuth::user();
        if ($currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            abort(403, 'Akses ditolak: Anda tidak ditugaskan pada rapat ini sehingga tidak dapat mengunduh daftar hadir.');
        }
        $attendance = self::buildRapatAttendance($task, (int) $task->id);

        $rows = [];
        foreach ($attendance['peserta'] as $idx => $p) {
            $waktuStr = !empty($p->waktu_kehadiran)
                ? \Carbon\Carbon::parse($p->waktu_kehadiran)->format('Y-m-d H:i') . ' WITA'
                : '-';
            $rows[] = [
                $idx + 1,
                $task->text ?: '-',
                $task->start_date ? \Carbon\Carbon::parse($task->start_date)->format('Y-m-d') : '-',
                $p->abc,
                !empty($p->is_tamu) ? '-' : ($p->def ?: '-'),
                !empty($p->is_tamu) ? ($p->instansi ?: 'Tamu Eksternal') : ($p->nipbaru ?: '-'),
                !empty($p->is_tamu) ? 'Tamu Luar' : 'Pegawai BPS',
                $p->status_kehadiran ?: 'Belum Hadir',
                $waktuStr,
                $p->keterangan ?: '-',
            ];
        }

        $headings = [
            'No', 'Judul Rapat', 'Tanggal Rapat', 'Nama Peserta', 'NIP Lama',
            'NIP Baru / Instansi', 'Kategori', 'Status Kehadiran', 'Waktu Kehadiran', 'Keterangan'
        ];

        $export = new class($rows, $headings) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\ShouldAutoSize {
            public function __construct(private array $rows, private array $headings) {}
            public function headings(): array { return $this->headings; }
            public function array(): array { return $this->rows; }
        };

        $slug = Str::slug($task->text ?: 'rapat-' . $task->id);
        return \Maatwebsite\Excel\Facades\Excel::download($export, "daftar-hadir-{$slug}.xlsx", \Maatwebsite\Excel\Excel::XLSX);
    }
}
