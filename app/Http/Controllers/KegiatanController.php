<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\kegiatan;
use App\penugasan;
use App\master_organisasi;
use App\user_jabatan;
use App\city;
use App\state;
use App\Task;
use Illuminate\Support\Str;
use Validator;
use PDF;
use App\User;
use DB;
use Session;
use Auth;
use App\Notification;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\group;
use App\master_group;
use App\Services\WordExportService;

class KegiatanController extends Controller
{
    public function index(Request $request) 
    {
        $peserta       = User::getPegawaiBps();
        $calon_peserta = User::getPegawaiBps();
        $category      = DB::table("master_organisasi")->pluck("nm_organisasi", "id");
        
        $start = $request->input('start');
        $end   = $request->input('end');

        Session::put('key', $start);
        Session::put('key2', $end); 

        $a = Session::get('key');
        $b = Session::get('key2');

        $provIdsKeg = $peserta->pluck('id')->all();
        $groups        = group::join('users', 'users.niplama', 'groups.niplama')
            ->whereIn('users.id', $provIdsKeg)
            ->get();
        $master_groups = master_group::all();

        $notifications = \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get();
        $jumlah_notif  = \App\Support\SsoAuth::user()->unreadNotifications()->count();

        return view('kegiatan', compact(
            'peserta',
            'calon_peserta',
            'category',
            'start',
            'end',
            'groups',
            'master_groups',
            'notifications',
            'jumlah_notif'
        ));
    }

    public function index_penugasan(Request $request) 
    {
        $peserta       = User::getPegawaiBps();
        $calon_peserta = User::getPegawaiBps();
        $id            = Task::latest()->value('id');
        $category      = DB::table("master_organisasi")->pluck("nm_organisasi", "id");
        
        $start = $request->input('start');
        $end   = $request->input('end');

        Session::put('key', $start);
        Session::put('key2', $end); 

        $a = Session::get('key');
        $b = Session::get('key2');

        $provIdsPenug = $peserta->pluck('id')->all();
        $groups        = group::join('users', 'users.niplama', 'groups.niplama')
            ->whereIn('users.id', $provIdsPenug)
            ->get();
        $master_groups = master_group::all();

        try {
            $masterProyeks = \Illuminate\Support\Facades\Schema::hasTable('proyeks')
                ? \App\Proyek::with(['anggota:proyekid,nama_lengkap,niplama'])
                    ->orderBy('nm_tim', 'asc')
                    ->orderBy('namaproyek', 'asc')
                    ->get()
                : collect();
        } catch (\Throwable $e) {
            $masterProyeks = collect();
        }
        $masterProyeksByTim = $masterProyeks->groupBy('nm_tim');

        $notifications = \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get();
        $jumlah_notif  = \App\Support\SsoAuth::user()->unreadNotifications()->count();

        return view('penugasan', compact(
            'id',
            'peserta',
            'calon_peserta',
            'category',
            'start',
            'end',
            'groups',
            'master_groups',
            'masterProyeks',
            'masterProyeksByTim',
            'notifications',
            'jumlah_notif'
        ));
    }   

    public function search(Request $request)
    {
        $search = $request->get('term');
        $result = User::where('nama_lengkap', 'LIKE', '%'. $search. '%')->get();
        return response()->json($result);
    } 

    public function getPegawai(Request $request)
    {
        $a = Session::get('key');
        $b = Session::get('key2');

        $cities = DB::table("users_jabatan")
            ->join('users', 'users.id', '=', 'users_jabatan.id_users')
            ->leftJoin('kegiatans', DB::raw('find_in_set(users_jabatan.id_users, 
                REPLACE(REPLACE(REPLACE(kegiatans.peserta, "[", "" ),\'"\',""),"]","" ))
                AND kegiatans.start BETWEEN "'.$a.'" AND "'.$b.'" '),
                ">", \DB::raw("'0'"))
            ->where("kegiatans.peserta", NULL)
            ->where("users_jabatan.id_satker", 7400)
            ->where("id_organisasi", $request->id_organisasi)
            ->groupBy('users_jabatan.id_users')
            ->groupBy('users.nama_lengkap')
            ->pluck("nama_lengkap", "token_google");

        return response()->json($cities);
    }

    public static function getQrUrl($path = '')
    {
        $cleanPath = ltrim((string) $path, '/');

        // 1. Dukung query param host/ip/port untuk dynamic preview bila diminta eksplisit
        $customHost = trim((string) (request()->query('host') ?: request()->query('ip', '')));
        $customPort = trim((string) request()->query('port', ''));

        // Deteksi koneksi HTTPS atau domain production BPS
        $reqHost = trim((string) request()->getHost());
        $isLocalHost = ($reqHost === '' || in_array(strtolower($reqHost), ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true));
        $isBpsDomain = str_contains(strtolower($reqHost), 'bps.go.id');

        $isHttps = request()->isSecure()
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
            || (isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' && !empty($_SERVER['HTTPS']))
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
            || $isBpsDomain
            || app()->environment('production');

        $scheme = $isHttps ? 'https' : (request()->getScheme() ?: 'http');

        // 2. PRIORITAS UTAMA: Jika halaman dibuka lewat domain publik aktif (misal sikeren.web.bps.go.id),
        //    selalu gunakan domain aktual yang sedang dibuka user agar QR tidak pernah menunjuk ke APP_URL lama
        //    (seperti webapps.bps.go.id yang sudah dimigrasi) dan tidak menempelkan port proxy internal (:8080/:8443).
        if (!$isLocalHost && $customHost === '') {
            $basePath = rtrim((string) request()->getBaseUrl(), '/');
            $basePath = (string) preg_replace('#^/public(?=/|$)#i', '', $basePath);
            $portStr  = '';
            if (!$isBpsDomain && !$isHttps) {
                $reqPort = (int) request()->getPort();
                if ($reqPort > 0 && !in_array($reqPort, [80, 443], true)) {
                    $portStr = ':' . $reqPort;
                }
            }
            return $scheme . '://' . $reqHost . $portStr . $basePath . '/' . $cleanPath;
        }

        // 3. Fallback untuk akses lokal (localhost/127.0.0.1): cek PUBLIC_URL, APP_URL publik, lalu IP LAN
        $publicUrl = trim((string) env('PUBLIC_URL', ''));
        if ($publicUrl !== '' && $customHost === '') {
            if ($isHttps && str_starts_with($publicUrl, 'http://')) {
                $publicUrl = 'https://' . substr($publicUrl, 7);
            }
            return rtrim($publicUrl, '/') . '/' . $cleanPath;
        }

        $appUrl = trim((string) env('APP_URL', ''));
        if ($appUrl !== '' && !str_contains($appUrl, 'localhost') && !str_contains($appUrl, '127.0.0.1') && $customHost === '') {
            if ($isHttps && str_starts_with($appUrl, 'http://')) {
                $appUrl = 'https://' . substr($appUrl, 7);
            }
            return rtrim($appUrl, '/') . '/' . $cleanPath;
        }

        $override = $customHost ?: trim((string) env('LOCAL_IP', ''));
        $host = $reqHost ?: '127.0.0.1';
        $port = $customPort ?: request()->getPort();

        if ($override !== '') {
            $host = $override;
        } elseif ($isLocalHost) {
            $localIp = gethostbyname(gethostname());
            if ($localIp && $localIp !== '127.0.0.1' && !str_starts_with($localIp, '169.254.')) {
                $host = $localIp;
            }
        }

        if (str_contains(strtolower($host), 'bps.go.id')) {
            $scheme = 'https';
            $portStr = '';
        } else {
            $portStr = ($port && !in_array((int) $port, [80, 443], true)) ? ':' . $port : '';
        }

        return $scheme . '://' . $host . $portStr . '/' . $cleanPath;
    }

    public function scanQr($id)
    {
        // 1. Dapatkan record task / rapat
        $task = is_numeric($id) ? Task::find($id) : null;
        if (!$task) {
            $task = Task::where('id', $id)
                ->orWhere('text', $id)
                ->orWhere('text', urldecode($id))
                ->first();
        }

        $realId = $task ? $task->id : (is_numeric($id) ? $id : 0);

        // 2. Jika user sudah login di HP, langsung arahkan ke halaman presensi rapat tanpa perlu login ulang
        if (\App\Support\SsoAuth::check()) {
            return redirect()->route('daftarhadir', ['id' => $realId]);
        }

        // 3. Jika belum login, simpan URL intended ke session agar setelah login langsung ke form presensi
        $targetUrl = route('daftarhadir', ['id' => $realId]);
        session()->put('url.intended', $targetUrl);
        session()->put('presensi_rapat_id', $realId);

        // 4. Arahkan ke halaman login dengan pesan notifikasi
        $allowsTamu = ($task && method_exists($task, 'allowsExternalGuests')) ? $task->allowsExternalGuests() : false;
        $scanInfoMsg = $allowsTamu
            ? 'Silakan masuk ke akun BPS Anda untuk mengisi kehadiran rapat. Bagi peserta / tamu undangan dari luar kantor BPS, silakan pilih tombol "Masuk sebagai Tamu" di bawah.'
            : 'Silakan masuk ke akun BPS Anda untuk mengisi kehadiran rapat. Presensi QR rapat ini khusus bagi peserta BPS yang dipilih.';
        return redirect()->route('login', ['rapat_id' => $realId])
            ->with('info', $scanInfoMsg);
    }

    public function generate($id)
    {
        $task = is_numeric($id) ? Task::find($id) : null;
        if (!$task) {
            $task = Task::where('id', $id)->orWhere('text', $id)->orWhere('text', urldecode($id))->first();
        }
        $currentUser = \App\Support\SsoAuth::user();
        if ($task && $currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            return redirect()->route('kegiatan.kelola')->with('error_access', 'Akses ditolak: Anda tidak ditugaskan pada rapat/kegiatan ini.');
        }
        $realId = $task ? $task->id : $id;
        $urlHadir = self::getQrUrl('scan-qr/' . $realId);
        $qrcode = QrCode::size(340)->margin(3)->errorCorrection('M')->generate($urlHadir);
        return view('qrcode', compact('qrcode', 'task', 'id', 'urlHadir'));
    }

    public function cetakQr($id)
    {
        $task = is_numeric($id) ? Task::find($id) : null;
        if (!$task) {
            $task = Task::where('id', $id)->orWhere('text', $id)->orWhere('text', urldecode($id))->first();
        }
        if (!$task) {
            abort(404, 'Rapat / Kegiatan tidak ditemukan.');
        }
        $currentUser = \App\Support\SsoAuth::user();
        if ($currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            return redirect()->route('kegiatan.kelola')->with('error_access', 'Akses ditolak: Anda tidak ditugaskan pada rapat/kegiatan ini.');
        }

        $urlHadir = self::getQrUrl('scan-qr/' . $task->id);
        $qrcode = QrCode::size(360)->margin(3)->errorCorrection('M')->generate($urlHadir);

        return view('rapat.cetak_qr', compact('task', 'urlHadir', 'qrcode'));
    }

        public function index2() 
    {
        $user     = \App\Support\SsoAuth::user();
        $nip      = $user->niplama ?? '';
        $nama     = $user->nama_lengkap ?? '';
        $username = $user->username ?? '';

        // Otomatis ubah status kegiatan (baik PST maupun kegiatan tim lainnya) yang sudah melewati tanggal menjadi 'Selesai'
        Task::updateExpiredKegiatanStatus();

        $canMonitorAll = $user && method_exists($user, 'canMonitorAllTasks') && $user->canMonitorAllTasks();

        // Daftar Rapat: role pemantau (Super Admin, Kepala BPS, Madya, Sekretaris) melihat semua;
        // pegawai biasa HANYA melihat rapat yang menugaskan dirinya.
        $allRapat = Task::with(['subKegiatans', 'penugasans'])
            ->where('tasks.jenis', 'Rapat')
            ->orderBy('tasks.id', 'desc')
            ->get();

        $kegiatans = $canMonitorAll
            ? $allRapat
            : $allRapat->filter(fn ($t) => $user && $user->canAccessDetailKegiatan($t))->values();

        // Daftar Kegiatan: role pemantau melihat semua; pegawai biasa HANYA melihat kegiatan yang menugaskan dirinya.
        $rawKegiatans2 = Task::with(['subKegiatans', 'penugasans'])
            ->where('tasks.jenis', 'Kegiatan')
            ->orderBy('tasks.id', 'desc')
            ->get();

        $allKegiatans2 = $canMonitorAll
            ? $rawKegiatans2
            : $rawKegiatans2->filter(fn ($t) => $user && $user->canAccessDetailKegiatan($t))->values();

        $pstTasks = $allKegiatans2->filter(function($k) {
            return $k->is_pst;
        })->values();

        $nonPstTasks = $allKegiatans2->reject(function($k) {
            return $k->is_pst;
        })->values();

        // Create unified array/collection for display in tabel kegiatan
        $kegiatans2 = $nonPstTasks;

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

        $qrcode2 = base64_encode(QrCode::format('svg')->size(400)->generate("''74caca''"));
        $a       = 1;  
        
        $master_groups = \App\master_group::all();
        $all_users = User::getPegawaiBps();
        $usersByGroup = \App\group::join('users', 'users.niplama', '=', 'groups.niplama')
            ->where('users.username', '!=', 'admin')
            ->where('users.nama_lengkap', '!=', 'Administrator')
            ->select('groups.grup', 'users.id', 'users.niplama', 'users.nama_lengkap', 'users.username')
            ->get()
            ->groupBy('grup');

        $notifications = \App\Support\SsoAuth::user()->notifications()->latest()->take(5)->get();
        $jumlah_notif  = \App\Support\SsoAuth::user()->unreadNotifications()->count();

        return view('daftar_kegiatan', compact(
            'kegiatans2',
            'pstTasks',
            'pstHariIni',
            'pstSesi1',
            'pstSesi2',
            'pstJadwalHistory',
            'kegiatans',
            'a',
            'qrcode2',
            'master_groups',
            'all_users',
            'usersByGroup',
            'notifications',
            'jumlah_notif'
        ));
    }

    public function index3() 
    {
        $user          = \App\Support\SsoAuth::user();
        $canMonitorAll = $user && method_exists($user, 'canMonitorAllTasks') && $user->canMonitorAllTasks();
        $rawTasks      = Task::with(['subKegiatans', 'penugasans'])->orderBy('id', 'desc')->get();
        $kegiatans     = $canMonitorAll
            ? $rawTasks
            : $rawTasks->filter(fn ($t) => $user && $user->canAccessDetailKegiatan($t))->values();
        $a             = 1;    
        $notifications = $user->notifications()->latest()->take(5)->get();
        $jumlah_notif  = $user->unreadNotifications()->count();

        return view('notulis', compact(
            'kegiatans',
            'a',
            'notifications',
            'jumlah_notif'
        ));
    }
        
    public function displayKegiatan($id)
    {
        $task = is_numeric($id) ? Task::find($id) : Task::where('id', $id)->orWhere('text', $id)->first();
        $currentUser = \App\Support\SsoAuth::user();
        if ($task && $currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            return redirect()->route('kegiatan.kelola')->with('error_access', 'Akses ditolak: Anda tidak ditugaskan pada kegiatan/rapat ini.');
        }

        $kegiatans = penugasan::join('tasks', 'penugasans.id_kegiatan', '=', 'tasks.id')
            ->join('users', 'penugasans.niplama', '=', 'users.niplama')
            ->where('tasks.id', $id)
            ->select(
                'tasks.text',
                'tasks.agenda',
                'tasks.tempat',
                'tasks.start_date',
                'tasks.date_akhir',
                'tasks.start_jam',
                'tasks.end_jam',
                'tasks.pemimpin',
                'tasks.notulis',
                'users.nama_lengkap'
            )
            ->get();

        return view('displayKegiatan', compact('kegiatans'));
    }
            
    public function store_notulen(Request $request)
    {
        $user = kegiatan::find($request->id);
        $path = public_path('documents'.DIRECTORY_SEPARATOR);

        if ($request->hasFile('notulen')) {
            $name = time(). '.' . $request->file('notulen')->getClientOriginalName(); 
            $user->notulen = $name;
            $request->file('notulen')->move($path, $name);
        }

        if ($request->hasFile('materi')) {
            $name_2 = time(). '.' . $request->file('materi')->getClientOriginalName();
            $user->materi = $name_2;
            $request->file('materi')->move($path, $name_2);
        }
        
        if ($request->hasFile('foto')) {
            $name_3 = time(). '.' . $request->file('foto')->getClientOriginalName(); 
            $user->foto = $name_3;
            $request->file('foto')->move($path, $name_3);
        }
        
        if (!is_null($request->materi_link)) {
            $user->materi_link = $request->materi_link;
        }

        if (!is_null($request->foto_link)) {
            $user->foto_link = $request->foto_link;
        }

        $user->save();

        return back()->with(['success' => 'Upload Berhasil']);
    }   

    public function store(Request $request)
    {
        $request->validate([
            'title'    => 'required',
            'agenda'   => 'required',
            'tempat'   => 'required',
            'start'    => 'required',
            'end'      => 'required',
            'pemimpin' => 'required',
            'notulis'  => 'required',
            'peserta'  => 'required',
        ]);
         
        $input = $request->all();
        $input['peserta'] = $request->input('peserta');

        kegiatan::create($input);

        return redirect()->back()->with(['success' => 'Berhasil Buat'])->withInput($request->all());
    }

    public function store_penugasan(Request $request)
    {
        $input = $request->all();
        $input['surat'] = $request->link;
        $pegawai = $request->input('owners', []);
        $pegawai2 = is_array($pegawai) ? implode(',', $pegawai) : (string)$pegawai;
        
        $path = public_path('documents'.DIRECTORY_SEPARATOR);

        if ($request->hasFile('surat')) {
            $name = time(). '.' . $request->file('surat')->getClientOriginalName(); 
            $input['surat'] = $name;
            $request->file('surat')->move($path, $name);
        }

        $input['jenis']  = 'Kegiatan';
        $input['status'] = 'Belum';
        $input['owners'] = $pegawai2;
        
        $input['jenis_kegiatan']   = $request->input('jenis_kegiatan', 'Non-Rapat');
        $input['start_jam']        = $request->input('start_jam');
        $input['end_jam']          = $request->input('end_jam');
        $input['pemimpin']         = $request->input('pemimpin');
        $input['notulis']          = $request->input('notulis');
        $input['tim_dokumentasi']  = $request->input('tim_dokumentasi');
        $input['penanggung_jawab'] = $request->input('penanggung_jawab');
        $input['parent_id']        = $request->input('parent_id');
        $input['surat_id']         = $request->input('surat_id');
        
        if ($input['jenis_kegiatan'] == 'Non-Rapat') {
            $input['tempat'] = $request->input('jenis_tujuan') == 'kabupaten' ? $request->input('tujuan') : 'Provinsi';
        } else {
            if ($request->input('tempat')) {
                $bentrok = Task::where('tempat', $request->input('tempat'))
                    ->where('start_date', $request->input('start_date'))
                    ->where(function($query) use ($request) {
                        $query->whereBetween('start_jam', [$request->input('start_jam'), $request->input('end_jam')])
                              ->orWhereBetween('end_jam', [$request->input('start_jam'), $request->input('end_jam')])
                              ->orWhere(function($q) use ($request) {
                                  $q->where('start_jam', '<=', $request->input('start_jam'))
                                    ->where('end_jam', '>=', $request->input('end_jam'));
                              });
                    })->exists();

                if ($bentrok) {
                    return redirect()->back()->withErrors(['tempat' => 'Tempat yang sudah terjadwal tidak available pada waktu tersebut! Harap hubungi Divisi Umum.'])->withInput($request->all());
                }
            }
            $input['status_pemimpin'] = 'Menunggu';
        }
        
        $start_time  = \Carbon\Carbon::parse($request->input('start_date'));
        $finish_time = \Carbon\Carbon::parse($request->input('date_akhir'));
        $durasi      = $start_time->diffInDays($finish_time, false);
        $input['duration'] = ($durasi) + 1;

        Task::create($input);

        $kunci = [];

        $pjNama = $request->input('penanggung_jawab') ?: (\App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->nama_lengkap : 'Ketua Tim / PJ');

        $allUsers = User::all();
        $targetUrl = ($request->jenis === 'Rapat' || !empty($request->start_jam)) ? ('/daftarkegiatan/' . $request->tes) : ('/detail_kegiatan/' . $request->tes);
        $sentKeys = [];

        $sendNotifKeg = function (?User $recipient, string $roleKey, string $type, string $judul, string $pesan) use (&$sentKeys, &$kunci, $targetUrl) {
            if (!$recipient || empty($recipient->id)) {
                return;
            }
            $k = ((int)$recipient->id) . '|' . $roleKey;
            if (isset($sentKeys[$k])) {
                return;
            }
            $sentKeys[$k] = true;
            $payload = ['judul' => $judul, 'pesan' => $pesan, 'url' => $targetUrl];
            if (class_exists(\App\Support\PstRotationHelper::class)) {
                \App\Support\PstRotationHelper::insertNotificationRow($recipient, (int)$recipient->id, $type, $payload, 'rapat');
            } else {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'type'            => $type,
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $recipient->id,
                    'data'            => json_encode($payload),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
            if (!empty($recipient->token_google)) {
                $kunci[] = $recipient->token_google;
            }
        };

        // Notifikasi ke seluruh peserta penugasan (termasuk bila pembuat menunjuk dirinya sendiri)
        if (is_array($pegawai)) {
            foreach ($pegawai as $nip) {
                $user = User::findByIdentifier((string)$nip, $allUsers);
                $tugas = new penugasan();
                $tugas->id_kegiatan = $request->tes;
                $tugas->niplama     = $user ? $user->niplama : (string)$nip;
                if ($user && !empty($user->nama_lengkap)) {
                    $tugas->peserta = $user->nama_lengkap;
                }
                $tugas->save();

                if ($user) {
                    $sendNotifKeg(
                        $user,
                        'peserta',
                        'App\Notifications\PenugasanNotification',
                        'Undangan Penugasan Kegiatan: ' . ($request->text ?? $request->agenda),
                        'Anda ditugaskan oleh ' . $pjNama . ' (Ketua Tim / PJ) untuk kegiatan: ' . ($request->text ?? $request->agenda)
                    );
                }
            }
        }

        // Notifikasi Peran Khusus (Pemimpin Rapat, Ketua Tim/PJ, Notulis, Tim Dokumentasi)
        $roles_to_notify = [
            ['key' => 'pemimpin', 'role' => 'Pemimpin Rapat', 'type' => 'App\Notifications\ApprovalRapatNotification', 'name' => $request->input('pemimpin'), 'msg' => 'Anda ditunjuk sebagai Pemimpin Rapat oleh ' . $pjNama . '. Harap tinjau dan setujui pelaksanaan rapat ini.'],
            ['key' => 'pj', 'role' => 'Ketua Tim / PJ', 'type' => 'App\Notifications\PenugasanKegiatanNotification', 'name' => $request->input('penanggung_jawab'), 'msg' => 'Anda ditunjuk sebagai Ketua Tim / Penanggung Jawab (PJ) untuk kegiatan/rapat ini.'],
            ['key' => 'notulis', 'role' => 'Notulis', 'type' => 'App\Notifications\NotulisRapatNotification', 'name' => $request->input('notulis'), 'msg' => 'Anda ditunjuk sebagai Notulis untuk rapat ini oleh ' . $pjNama . '.'],
            ['key' => 'dokumentasi', 'role' => 'Tim Dokumentasi', 'type' => 'App\Notifications\PeranKhususNotification', 'name' => $request->input('tim_dokumentasi'), 'msg' => 'Anda ditunjuk sebagai Tim Dokumentasi untuk kegiatan ini oleh ' . $pjNama . '.'],
        ];

        foreach ($roles_to_notify as $role) {
            if (!empty($role['name'])) {
                $userRole = User::findByIdentifier((string)$role['name'], $allUsers);
                if ($userRole) {
                    $sendNotifKeg(
                        $userRole,
                        $role['key'],
                        $role['type'],
                        'Penugasan ' . $role['role'] . ': ' . ($request->text ?? $request->agenda),
                        $role['msg'] . ' Topik: ' . ($request->text ?? $request->agenda)
                    );
                }
            }
        }
        $kunci = array_values(array_unique($kunci));

        // Kirim FCM Push Notification
        if (!empty($kunci)) {
            $path_to_fcm = "https://fcm.googleapis.com/fcm/send";
            $server_key  = "AAAAt-obBhI:APA91bG4Dp9xeJoq7HmrZ1aQbhfErrBUdDk-kczCgo9wiFvQubkuYuPpQ5knzqDw4gnPt9bikoQpLyAjvzpoIBH_65mK7gY5EK7J-u9GI4KkOnL4z2x4Haxr0_oRD91yLiRHMCT27KYM";

            $headers = [
                "Authorization:key=" . $server_key,
                "Content-Type:application/json",
            ];

            $fields = [
                "registration_ids" => $kunci,
                "priority"         => "normal",
                "notification"     => [
                    "title"              => $request->text,
                    "body"               => $request->agenda,
                    "android_channel_id" => "default",
                ],
            ];

            $payload = json_encode($fields);

            $curl_session = curl_init();
            curl_setopt($curl_session, CURLOPT_URL, $path_to_fcm);
            curl_setopt($curl_session, CURLOPT_POST, true);
            curl_setopt($curl_session, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($curl_session, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl_session, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($curl_session, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            curl_setopt($curl_session, CURLOPT_POSTFIELDS, $payload);
            curl_exec($curl_session);
            curl_close($curl_session);
        }

        return redirect()->back()->with(['success' => 'Berhasil Membuat Penugasan'])->withInput($request->all());
    }

    public function createPDF(Request $request, $id) 
    {
        $data = Task::findOrFail($id);
        $currentUser = \App\Support\SsoAuth::user();
        if ($currentUser && !$currentUser->canAccessDetailKegiatan($data)) {
            abort(403, 'Akses ditolak: Anda tidak ditugaskan pada kegiatan/rapat ini.');
        }

        $data2 = User::select(['users.niplama as a'])
            ->join('tasks', 'users.nama_lengkap', '=', 'tasks.pemimpin')
            ->where('tasks.id', $id)
            ->get();

        $data3 = '';
        foreach ($data2 as $b) {
            $data3 = $b->a;
        }
        $data4 = (string)$data->id;
        
        $qrcode  = base64_encode(QrCode::format('svg')->size(100)->generate($data4));
        $qrcode2 = base64_encode(QrCode::format('svg')->size(100)->generate('https://webapps.bps.go.id/sultra/idcard/'.$data3));
      
        $pdf = \PDF::loadView('pdf_kegiatan', [
            'employee' => $data,
            'qrcode'   => $qrcode,
            'qrcode2'  => $qrcode2
        ]);
  
        return $pdf->stream('Surat_Undangan_' . $data->id . '.pdf', array("Attachment" => 0));
    }

    public function daftarHadir($id = null) 
    {
        if ($id instanceof \Illuminate\Http\Request) {
            $id = func_num_args() > 1 ? func_get_arg(1) : $id->route('id');
        }

        $task = is_numeric($id) ? Task::find($id) : null;
        if (!$task) {
            $task = Task::where('id', $id)
                ->orWhere('text', $id)
                ->orWhere('text', urldecode($id))
                ->first();
        }

        $realId = $task ? $task->id : $id;
        $currentUser = \App\Support\SsoAuth::user();

        // Cek apakah akun yang login adalah PJ rapat (PJ tidak mengisi presensi mandiri)
        if ($currentUser && $task) {
            $pjName = trim(strtolower($task->penanggung_jawab ?? ''));
            $pjNipLama = trim(strtolower($task->agenda_ketua_tim ?? ''));
            $currName = trim(strtolower($currentUser->nama_lengkap ?? ''));
            $currNipL = trim(strtolower($currentUser->niplama ?? ''));
            $currNipB = trim(strtolower($currentUser->nipbaru ?? ''));

            $isPj = (($pjName !== '' && ($pjName === $currName || str_contains($currName, $pjName) || str_contains($pjName, $currName))) ||
                     ($pjNipLama !== '' && ($pjNipLama === $currNipL || $pjNipLama === $currNipB)));

            if ($isPj) {
                return redirect('/daftarkegiatan/' . $task->id)->with('error_access', 'Sebagai Ketua Tim / PJ Penyelenggara, Anda bertugas memindai kehadiran peserta (bukan mengisi lembar presensi sendiri).');
            }
        }

        $user = $currentUser;
        
        // 1. Ambil data presensi yang sudah tercatat di penugasans
        $existingPenugasans = penugasan::leftJoin('users', 'penugasans.niplama', '=', 'users.niplama')
            ->where('penugasans.id_kegiatan', $realId)
            ->select(
                'penugasans.id as id_penugasan',
                'penugasans.peserta as nama_peserta_custom',
                'penugasans.niplama',
                'penugasans.status_kehadiran',
                'penugasans.keterangan',
                'penugasans.waktu_kehadiran',
                'penugasans.created_at as waktu_hadir',
                'penugasans.updated_at',
                'users.nama_lengkap',
                'users.nipbaru'
            )
            ->orderBy('penugasans.updated_at', 'desc')
            ->get();

        // 2. Ambil list peserta yang ditugaskan (assigned) dari task->owners
        $assignedParticipants = collect();
        if ($task && !empty($task->owners)) {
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

            if (!empty($ownerList)) {
                $users = User::whereIn('niplama', $ownerList)
                    ->orWhereIn('nipbaru', $ownerList)
                    ->orWhereIn('nama_lengkap', $ownerList)
                    ->get();

                foreach ($ownerList as $item) {
                    $foundUser = $users->first(function($u) use ($item) {
                        return $u->niplama == $item || $u->nipbaru == $item || strcasecmp($u->nama_lengkap, $item) === 0;
                    });

                    $assignedParticipants->push((object)[
                        'nama_lengkap' => $foundUser ? $foundUser->nama_lengkap : (string)$item,
                        'niplama'      => $foundUser ? $foundUser->niplama : (string)$item,
                        'nipbaru'      => $foundUser ? $foundUser->nipbaru : '-',
                    ]);
                }
            }
        }

        $pesertaList = $existingPenugasans->map(function ($p) {
            $statusNorm = \App\Http\Controllers\LihatKegiatanController::normalizeAttendanceStatus($p->status_kehadiran ?? null);
            return (object)[
                'id_penugasan'     => $p->id_penugasan,
                'nama_lengkap'     => $p->nama_lengkap ?: $p->nama_peserta_custom,
                'niplama'          => $p->niplama,
                'nipbaru'          => $p->nipbaru,
                'status_kehadiran' => $statusNorm,
                'keterangan'       => $p->keterangan,
                'waktu_kehadiran'  => $statusNorm !== 'Belum Hadir' ? ($p->waktu_kehadiran ?: ($p->updated_at ?: $p->waktu_hadir)) : null,
            ];
        });

        $allPegawai = $assignedParticipants->isNotEmpty()
            ? $assignedParticipants
            : User::select('niplama', 'nipbaru', 'nama_lengkap')
                ->orderBy('nama_lengkap', 'ASC')
                ->get();

        $isRapatApproved      = $task ? $task->isRapatApproved() : true;
        $isRapatRejected      = $task ? $task->isRapatRejected() : false;
        $allowsExternalGuests = $task ? $task->allowsExternalGuests() : false;
        $isStrictExternalList = $task ? $task->isStrictExternalList() : false;
        $invitedExternalGuests = $task ? $task->getInvitedExternalGuests() : collect();

        $isAssigned = false;
        if ($task && $currentUser) {
            $isAssigned = $task->isInvitedBpsParticipant($currentUser);
        } elseif ($assignedParticipants->isNotEmpty() && $currentUser) {
            $isAssigned = $assignedParticipants->contains(function($p) use ($currentUser) {
                return ($currentUser->niplama && $p->niplama == $currentUser->niplama) ||
                       ($currentUser->nipbaru && $p->nipbaru == $currentUser->nipbaru) ||
                       (!empty($currentUser->nama_lengkap) && strcasecmp(trim($p->nama_lengkap), trim($currentUser->nama_lengkap)) === 0);
            });
        }

        return view('daftar_hadir', compact(
            'task',
            'user',
            'id',
            'realId',
            'pesertaList',
            'assignedParticipants',
            'allPegawai',
            'isAssigned',
            'isRapatApproved',
            'isRapatRejected',
            'allowsExternalGuests',
            'isStrictExternalList',
            'invitedExternalGuests'
        ));
    }

    public function submitDaftarHadir(Request $request)
    {
        $currentUser = \App\Support\SsoAuth::user();
        $idKegiatan  = $request->input('id_kegiatan');
        $tipePeserta = $request->input('tipe_peserta', 'bps');

        // Cek apakah jadwal pelaksanaan rapat telah lewat batas waktu atau belum dibuka (toleransi 15 menit)
        $task = is_numeric($idKegiatan) ? Task::find($idKegiatan) : Task::where('id', $idKegiatan)->orWhere('text', $idKegiatan)->first();
        if ($task) {
            // 0. Validasi Persetujuan Rapat: Presensi QR hanya aktif jika rapat sudah disetujui
            if ($task->isRapatRejected()) {
                $msg = 'Presensi QR ditolak. Rapat "' . $task->text . '" telah ditolak oleh Pemimpin Rapat.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->with('error_presensi', $msg);
            }
            if (!$task->isRapatApproved()) {
                $msg = 'Presensi QR belum aktif. Rapat "' . $task->text . '" masih menunggu persetujuan dari Pemimpin Rapat / PJ.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->with('error_presensi', $msg);
            }

            $isSelesai = (!empty($task->notulen) || $task->notulen_selesai == 1);
            $startDate = $task->start_date ?: date('Y-m-d');
            $jamMulai  = $task->start_jam ?: '08:00';
            $rapatEnd  = $task->date_akhir ?: ($task->end_date ?: $startDate);
            $jamAkhir  = $task->end_jam ?: '23:59';

            $isBelumMulai   = false;
            $isLewatWaktu   = false;
            $activeFromText = '';

            try {
                $startDateTimeStr = date('Y-m-d', strtotime($startDate)) . ' ' . (strlen($jamMulai) <= 5 ? ($jamMulai . ':00') : $jamMulai);
                $startCarbon      = \Carbon\Carbon::parse($startDateTimeStr, 'Asia/Makassar');
                $activeFrom       = $startCarbon->copy()->subMinutes(15);
                $activeFromText   = $activeFrom->format('H:i');

                $endDateTimeStr = date('Y-m-d', strtotime($rapatEnd)) . ' ' . (strlen($jamAkhir) <= 5 ? ($jamAkhir . ':00') : $jamAkhir);
                $endCarbon      = \Carbon\Carbon::parse($endDateTimeStr, 'Asia/Makassar');
                $activeUntil    = $endCarbon->copy()->addMinutes(15);

                $now = now('Asia/Makassar');
                if ($now->lt($activeFrom)) {
                    $isBelumMulai = true;
                }
                if ($now->gt($activeUntil) && !$isSelesai && ($task->status ?? '') !== 'Selesai') {
                    $isLewatWaktu = true;
                }
            } catch (\Exception $e) {}

            if ($isBelumMulai) {
                $msg = 'Presensi belum dibuka. Presensi dibuka mulai 15 menit sebelum rapat (pukul ' . $activeFromText . ' WITA).';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->with('error_presensi', $msg);
            }

            if ($isLewatWaktu) {
                $msg = 'Presensi ditutup karena batas toleransi 15 menit setelah rapat selesai telah berakhir. Silakan hubungi PJ untuk verifikasi manual.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msg], 422);
                }
                return redirect()->back()->with('error_presensi', $msg);
            }
        }

        // PENANGANAN TAMU EKSTERNAL (Bukan Pegawai BPS / Instansi Lain)
        if ($tipePeserta === 'eksternal' || (!$currentUser && $request->filled('nama_eksternal'))) {
            // Validasi apakah rapat ini memang mengundang/mengizinkan tamu dari luar kantor/instansi
            if ($task && !$task->allowsExternalGuests()) {
                $msgTamuDeny = 'Presensi Tamu Luar ditolak. Rapat "' . $task->text . '" merupakan rapat internal BPS khusus peserta yang dipilih dan tidak mengundang tamu dari luar kantor/instansi.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msgTamuDeny], 403);
                }
                return redirect()->back()->with('error_presensi', $msgTamuDeny);
            }

            $penugasanTamuId  = $request->input('penugasan_tamu_id');
            $namaEksternal    = trim($request->input('nama_eksternal', ''));
            $nipEksternal     = trim($request->input('nip_eksternal', ''));
            $jabatanEksternal = trim($request->input('jabatan_eksternal', $request->input('keterangan_eksternal', '')));
            $instansi         = trim($request->input('instansi', ''));
            $noWaEksternal    = trim($request->input('no_wa_eksternal', $request->input('no_wa', '')));
            $tandaTangan      = $request->input('tanda_tangan', '');

            if (empty($namaEksternal) || empty($instansi) || empty($jabatanEksternal)) {
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'Nama lengkap, Jabatan, dan Asal Instansi wajib diisi.'], 422);
                }
                return redirect()->back()->with('error_presensi', 'Nama Lengkap, Jabatan, dan Asal Instansi wajib diisi untuk tamu luar.');
            }

            $realId = $task ? $task->id : $idKegiatan;

            $penugasan = null;
            if (!empty($penugasanTamuId) && is_numeric($penugasanTamuId)) {
                $penugasan = penugasan::where('id_kegiatan', $realId)
                    ->where('id', (int) $penugasanTamuId)
                    ->first();
            }
            if (!$penugasan) {
                $normTamuNama = User::normalizePersonName($namaEksternal);
                $penugasan = penugasan::where('id_kegiatan', $realId)
                    ->where(function ($q) {
                        $q->where('niplama', 'EKSTERNAL')
                          ->orWhere('keterangan', 'like', '%Tamu Eksternal%')
                          ->orWhere('keterangan', 'like', '%Instansi:%');
                    })
                    ->get()
                    ->first(function ($r) use ($namaEksternal, $normTamuNama) {
                        $rPes = trim((string) ($r->peserta ?? ''));
                        return strcasecmp($rPes, $namaEksternal) === 0
                            || ($normTamuNama !== '' && User::normalizePersonName($rPes) === $normTamuNama);
                    });
            }

            // Jika mode ketat (hanya tamu luar yang didaftarkan), tolak tamu luar yang tidak ada di daftar undangan
            if ($task && $task->isStrictExternalList() && !$penugasan) {
                $msgStrict = 'Maaf, nama "' . $namaEksternal . '" tidak terdaftar dalam daftar tamu luar undangan rapat ini. Silakan pilih nama Anda dari daftar tamu undangan yang tersedia atau hubungi penyelenggara rapat.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msgStrict], 403);
                }
                return redirect()->back()->with('error_presensi', $msgStrict);
            }

            if (!$penugasan) {
                $penugasan = new penugasan();
                $penugasan->id_kegiatan = $realId;
            }

            $penugasan->niplama = !empty($nipEksternal) ? $nipEksternal : 'EKSTERNAL';

            $ketLines = [];
            $ketLines[] = 'Tamu Eksternal';
            $ketLines[] = 'Instansi: ' . $instansi;
            $ketLines[] = 'Jabatan: ' . $jabatanEksternal;
            if ($noWaEksternal) {
                $ketLines[] = 'No WA: ' . $noWaEksternal;
            }
            if (!empty($tandaTangan)) {
                $ketLines[] = '[TTD Digital Terlampir]';
            }

            $penugasan->peserta          = $namaEksternal;
            $penugasan->status_kehadiran = 'Hadir'; // Tamu eksternal otomatis Hadir
            $penugasan->keterangan       = implode(' | ', $ketLines);
            $penugasan->waktu_kehadiran  = now();
            $penugasan->save();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'  => true,
                    'message'  => 'Kehadiran tamu eksternal berhasil dicatat sebagai Hadir.',
                    'peserta'  => $namaEksternal,
                    'instansi' => $instansi,
                    'jabatan'  => $jabatanEksternal
                ]);
            }

            return redirect()->route('daftarhadir', ['id' => $realId, 'tipe' => 'eksternal'])
                ->with('eksternal_success', true)
                ->with('eksternal_nama', $namaEksternal)
                ->with('eksternal_nip', $nipEksternal)
                ->with('eksternal_jabatan', $jabatanEksternal)
                ->with('eksternal_instansi', $instansi)
                ->with('eksternal_wa', $noWaEksternal)
                ->with('success_presensi', 'Selamat Datang! Kehadiran Anda sebagai Tamu (' . $namaEksternal . ' - ' . $instansi . ') telah berhasil dicatat sebagai HADIR.');
        }

        // PENANGANAN PEGAWAI BPS (Wajib Login)
        if (!$currentUser) {
            session()->put('url.intended', request()->fullUrl());
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Silakan masuk ke akun BPS Anda terlebih dahulu.'], 401);
            }
            return redirect()->route('login')->with('info', 'Silakan masuk ke akun BPS Anda terlebih dahulu untuk mengisi kehadiran.');
        }

        $niplama         = trim($request->input('niplama', ''));
        $namaManual      = trim($request->input('peserta_manual', ''));
        $statusKehadiran = $request->input('status_kehadiran', 'Hadir');
        $keterangan      = trim($request->input('keterangan', ''));

        // Jika peserta biasa (non-admin), kunci kehadiran ke akun yang sedang login
        if (!$currentUser->isAdmin()) {
            $niplama    = $currentUser->niplama ?: ($currentUser->nipbaru ?: $currentUser->id);
            $namaManual = $currentUser->nama_lengkap;
        }

        if (empty($niplama) && empty($namaManual)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Silakan pilih nama Anda atau masukkan nama pada form.'], 422);
            }
            return redirect()->back()->with('error_presensi', 'Silakan pilih nama Anda atau masukkan nama pada form.');
        }

        $nama = $namaManual;
        $nipbaru = null;
        $targetUser = null;
        if (!empty($niplama)) {
            $u = User::where('niplama', $niplama)->orWhere('nipbaru', $niplama)->first();
            if ($u) {
                $targetUser = $u;
                $nama       = $u->nama_lengkap;
                $niplama    = $u->niplama;
                $nipbaru    = $u->nipbaru;
            }
        }
        if (!$targetUser && !$currentUser->isAdmin()) {
            $targetUser = $currentUser;
        }
        if (!$targetUser && !empty($nama)) {
            $targetUser = User::findByIdentifier($nama);
        }

        // VALIDASI KETAT: Hanya peserta rapat yang dipilih yang diizinkan melakukan presensi QR
        if ($task) {
            $checkSubject = $targetUser ?: (object) [
                'niplama'      => $niplama,
                'nipbaru'      => $nipbaru,
                'nama_lengkap' => $nama,
                'username'     => '',
            ];
            if (!$task->isInvitedBpsParticipant($checkSubject)) {
                $msgDeny = 'Presensi QR ditolak! Pegawai "' . ($nama ?: $niplama) . '" tidak terdaftar sebagai peserta pada ' . ($task->jenis ?: 'Rapat') . ' "' . $task->text . '". Hanya peserta yang dipilih yang dapat melakukan presensi QR.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'message' => $msgDeny], 403);
                }
                return redirect()->back()->with('error_presensi', $msgDeny);
            }
        }

        // Validasi status kehadiran yang diizinkan
        $statusKehadiran = \App\Http\Controllers\LihatKegiatanController::normalizeAttendanceStatus($statusKehadiran);

        // Waktu kehadiran dicatat dalam WITA saat aksi dilakukan jika bukan 'Belum Hadir'
        $waktuKehadiran = ($statusKehadiran !== 'Belum Hadir') ? \Carbon\Carbon::now('Asia/Makassar') : null;

        // Cari seluruh record penugasan yang sesuai (cocokkan NIP lama, NIP baru, maupun nama yang sudah dinormalisasi)
        $normNamaTarget = User::normalizePersonName($nama);
        $matchingRows = penugasan::where('id_kegiatan', $idKegiatan)->get()->filter(function ($r) use ($niplama, $nipbaru, $nama, $normNamaTarget) {
            $rNip = trim((string) ($r->niplama ?? ''));
            $rPes = trim((string) ($r->peserta ?? ''));
            if (!empty($niplama) && $niplama !== '-' && $rNip !== '' && strcasecmp($rNip, $niplama) === 0) {
                return true;
            }
            if (!empty($nipbaru) && $nipbaru !== '-' && $rNip !== '' && strcasecmp($rNip, $nipbaru) === 0) {
                return true;
            }
            if (!empty($nama) && strcasecmp($rPes, $nama) === 0) {
                return true;
            }
            if ($normNamaTarget !== '' && $rPes !== '' && User::normalizePersonName($rPes) === $normNamaTarget) {
                return true;
            }
            return false;
        });

        if ($matchingRows->isNotEmpty()) {
            foreach ($matchingRows as $row) {
                $row->status_kehadiran = $statusKehadiran;
                $row->keterangan       = $keterangan ?: null;
                $row->waktu_kehadiran  = $waktuKehadiran;
                $row->updated_at       = now();
                if ($nama && (empty($row->peserta) || $row->peserta === '-')) {
                    $row->peserta = $nama;
                }
                if ($niplama && (empty($row->niplama) || $row->niplama === '-')) {
                    $row->niplama = $niplama;
                }
                $row->save();
            }
            $penugasan = $matchingRows->first();
        } else {
            $penugasan = penugasan::create([
                'id_kegiatan'      => $idKegiatan,
                'niplama'          => $niplama ?: '-',
                'peserta'          => $nama ?: 'Peserta',
                'status_kehadiran' => $statusKehadiran,
                'keterangan'       => $keterangan ?: null,
                'waktu_kehadiran'  => $waktuKehadiran,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }

        // Notifikasi ke PJ / Ketua Tim jika peserta presensi (khususnya jika Ada Agenda Lain / Tidak Hadir / Hadir)
        $task = is_numeric($idKegiatan) ? Task::find($idKegiatan) : Task::where('id', $idKegiatan)->orWhere('text', $idKegiatan)->first();

        // Sinkronkan juga log kehadiran ke tabel presensis dengan id_kegiatan & jenis_presensi
        // (terpisah penuh dari presensi harian kantor agar tidak bentrok)
        if ($statusKehadiran === 'Hadir' && !empty($niplama) && $niplama !== '-' && $task) {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('presensis')) {
                    $hasIdCol = \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'id_kegiatan');
                    $hasJenisCol = \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'jenis_presensi');
                    $jenisLog = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';

                    if ($hasIdCol) {
                        $dupQ = DB::table('presensis')
                            ->where('niplama', $niplama)
                            ->where('id_kegiatan', (int) $task->id);
                        if ($hasJenisCol) {
                            $dupQ->where('jenis_presensi', $jenisLog);
                        }
                        if (!$dupQ->exists()) {
                            $pRow = [
                                'niplama'     => $niplama,
                                'status'      => 1,
                                'id_kegiatan' => (int) $task->id,
                                'ket_dinas'   => 'Hadir ' . ($task->jenis ?: 'Kegiatan') . ': ' . $task->text,
                                'created_at'  => $waktuKehadiran ? $waktuKehadiran->format('Y-m-d H:i:s') : now(),
                            ];
                            if ($hasJenisCol) {
                                $pRow['jenis_presensi'] = $jenisLog;
                            }
                            DB::table('presensis')->insert($pRow);
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Jangan gagalkan presensi rapat bila log presensis terkendala
            }
        }

        if ($task) {
            $pjName = $task->penanggung_jawab ?? $task->pemimpin;
            if ($pjName) {
                $pjUser = User::where('nama_lengkap', 'LIKE', '%' . $pjName . '%')->first();
                if ($pjUser) {
                    $ketMsg = $keterangan ? " (Ket: {$keterangan})" : "";
                    
                    DB::table('notifications')->insert([
                        'id'              => (string) \Illuminate\Support\Str::uuid(),
                        'type'            => 'App\Notifications\KegiatanNotification',
                        'notifiable_type' => 'App\User',
                        'notifiable_id'   => $pjUser->id,
                        'data'            => json_encode([
                            'judul'            => "Presensi {$nama}: {$statusKehadiran}",
                            'pesan'            => "Peserta {$nama} mencatat status '{$statusKehadiran}' pada kegiatan '{$task->text}'{$ketMsg}.",
                            'url'              => url('/detail_kegiatan/' . $task->id),
                            'id_kegiatan'      => $task->id,
                            'status_kehadiran' => $statusKehadiran,
                            'peserta'          => $nama
                        ]),
                        'read_at'         => null,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }
        }

        $formattedTime = $waktuKehadiran ? \Carbon\Carbon::parse($waktuKehadiran)->format('H:i') . ' WITA' : '-';
        $message = "Presensi berhasil dicatat! Status: {$statusKehadiran} untuk {$nama} (Pukul {$formattedTime}).";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'          => true,
                'message'          => $message,
                'nama'             => $nama,
                'niplama'          => $niplama,
                'status_kehadiran' => $statusKehadiran,
                'keterangan'       => $keterangan,
                'waktu'            => $formattedTime,
            ]);
        }

        return redirect()->back()->with('success_presensi', $message);
    }

    public function apiStatusPresensi($id)
    {
        $task = is_numeric($id) ? Task::find($id) : null;
        if (!$task) {
            $task = Task::where('id', $id)
                ->orWhere('text', $id)
                ->orWhere('text', urldecode($id))
                ->first();
        }

        $realId = $task ? (int) $task->id : (int) $id;
        $attendance = \App\Http\Controllers\LihatKegiatanController::buildRapatAttendance($task, $realId);
        $list = $attendance['peserta']->map(function ($p) {
            $waktu = null;
            if ($p->status_kehadiran !== 'Belum Hadir' && !empty($p->waktu_kehadiran)) {
                try {
                    $waktu = \Carbon\Carbon::parse($p->waktu_kehadiran)->format('H:i') . ' WITA';
                } catch (\Throwable $e) {
                    $waktu = (string) $p->waktu_kehadiran;
                }
            }
            return [
                'id_penugasan'     => $p->id_penugasan,
                'nama'             => $p->abc,
                'nip'              => $p->def,
                'nipbaru'          => $p->nipbaru,
                'status_kehadiran' => $p->status_kehadiran,
                'keterangan'       => $p->keterangan,
                'waktu'            => $waktu,
                'is_tamu'          => (bool) $p->is_tamu,
                'instansi'         => $p->instansi ?? '',
                'jabatan'          => $p->jabatan ?? '',
            ];
        });
        $summary = $attendance['summary'];

        $isSelesai = $task ? (!empty($task->notulen) || ($task->notulen_selesai ?? 0) == 1) : false;
        $rapatEnd = $task ? ($task->date_akhir ?: ($task->start_date ?: date('Y-m-d'))) : date('Y-m-d');
        $jamAkhirClean = trim(($task ? $task->end_jam : '') ?: '23:59:59');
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

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'peserta' => $list->values(),
            'rapat'   => [
                'id'              => $task ? $task->id : $realId,
                'status'          => $task ? $task->status : '',
                'setuju_rapat'    => $task ? (int)$task->setuju_rapat : 0,
                'notulen'         => $task ? $task->notulen : null,
                'materi_link'     => $task ? $task->materi_link : null,
                'foto_link'       => $task ? $task->foto_link : null,
                'notulen_selesai' => $task ? (int)($task->notulen_selesai ?? (!empty($task->notulen) ? 1 : 0)) : 0,
                'pemimpin'        => $task ? $task->pemimpin : '',
                'notulis'         => $task ? $task->notulis : '',
                'tim_dokumentasi' => $task ? $task->tim_dokumentasi : '',
                'is_lewat_waktu'  => $isLewatWaktu,
            ]
        ]);
    }

    public function approve(Request $request, $id) 
    {
        $kegiatan = Task::findOrFail($id);
        $kegiatan->status_pemimpin = 'Disetujui';
        $kegiatan->setuju_rapat = 1;
        $kegiatan->status = 'Disetujui';
        $kegiatan->save();

        $pjNama = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->nama_lengkap : ($kegiatan->penanggung_jawab ?: ($kegiatan->pemimpin ?: 'Ketua Tim / PJ'));
        $jenis = $kegiatan->jenis ?: 'Kegiatan';

        // Notifikasi ke seluruh peserta/anggota penugasan
        $participantIds = [];
        
        $penugasanUsers = \App\penugasan::where('id_kegiatan', $kegiatan->id)->get();
        foreach ($penugasanUsers as $p) {
            $u = User::where('niplama', $p->niplama)->orWhere('nama_lengkap', $p->peserta)->first();
            if ($u) {
                $participantIds[] = $u->id;
            }
        }

        $owners = $kegiatan->owners;
        if (is_array($owners)) {
            foreach ($owners as $own) {
                $u = User::where('niplama', $own)->orWhere('nama_lengkap', $own)->orWhere('username', $own)->first();
                if ($u) {
                    $participantIds[] = $u->id;
                }
            }
        }

        $participantIds = array_unique(array_filter($participantIds));

        foreach ($participantIds as $userId) {
            if ($userId !== \App\Support\SsoAuth::id()) {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'type'            => 'App\Notifications\KegiatanStatusNotification',
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $userId,
                    'data'            => json_encode([
                        'judul' => $jenis . ' Disetujui: ' . $kegiatan->text,
                        'pesan' => $jenis . ' "' . $kegiatan->text . '" telah disetujui oleh ' . $pjNama . '. Agenda telah resmi aktif di Tugas Saya.',
                        'url'   => '/tugas-saya',
                    ]),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        // Notifikasi khusus untuk Notulis ketika Rapat Disetujui
        if (!empty($kegiatan->notulis)) {
            $userNotulis = User::where('nama_lengkap', $kegiatan->notulis)->orWhere('username', $kegiatan->notulis)->first();
            if ($userNotulis && $userNotulis->id !== \App\Support\SsoAuth::id()) {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'type'            => 'App\Notifications\NotulisRapatNotification',
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $userNotulis->id,
                    'data'            => json_encode([
                        'judul' => 'Rapat Disetujui - Silakan Isi Notulen',
                        'pesan' => 'Rapat "' . $kegiatan->text . '" telah disetujui oleh ' . $pjNama . '. Silakan membuka detail rapat untuk mengisi Hasil Pembahasan Rapat, Tautan Bahan/Materi, dan Tautan Foto Dokumentasi.',
                        'url'   => '/daftarkegiatan/' . $kegiatan->id,
                    ]),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        // Notifikasi khusus untuk Tim Dokumentasi ketika Rapat Disetujui
        if (!empty($kegiatan->tim_dokumentasi)) {
            $userDok = User::where('nama_lengkap', $kegiatan->tim_dokumentasi)->orWhere('username', $kegiatan->tim_dokumentasi)->first();
            if ($userDok && $userDok->id !== \App\Support\SsoAuth::id()) {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'type'            => 'App\Notifications\PeranKhususNotification',
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $userDok->id,
                    'data'            => json_encode([
                        'judul' => 'Rapat Disetujui - Dokumentasi Rapat',
                        'pesan' => 'Rapat "' . $kegiatan->text . '" telah disetujui oleh ' . $pjNama . '. Silakan menyiapkan dan menautkan foto dokumentasi pelaksanaan rapat.',
                        'url'   => '/daftarkegiatan/' . $kegiatan->id,
                    ]),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Kegiatan berhasil disetujui.');
    }

    public function reject(Request $request, $id) 
    {
        $kegiatan = Task::findOrFail($id);
        $kegiatan->status_pemimpin = 'Ditolak';
        $kegiatan->setuju_rapat = 3;
        $kegiatan->status = 'Ditolak';
        $kegiatan->save();

        $pjNama = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->nama_lengkap : ($kegiatan->penanggung_jawab ?: ($kegiatan->pemimpin ?: 'Ketua Tim / PJ'));
        $jenis = $kegiatan->jenis ?: 'Kegiatan';

        $participantIds = [];
        $penugasanUsers = \App\penugasan::where('id_kegiatan', $kegiatan->id)->get();
        foreach ($penugasanUsers as $p) {
            $u = User::where('niplama', $p->niplama)->orWhere('nama_lengkap', $p->peserta)->first();
            if ($u) {
                $participantIds[] = $u->id;
            }
        }

        $owners = $kegiatan->owners;
        if (is_array($owners)) {
            foreach ($owners as $own) {
                $u = User::where('niplama', $own)->orWhere('nama_lengkap', $own)->orWhere('username', $own)->first();
                if ($u) {
                    $participantIds[] = $u->id;
                }
            }
        }

        $participantIds = array_unique(array_filter($participantIds));

        foreach ($participantIds as $userId) {
            if ($userId !== \App\Support\SsoAuth::id()) {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'type'            => 'App\Notifications\KegiatanStatusNotification',
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $userId,
                    'data'            => json_encode([
                        'judul' => $jenis . ' Ditolak: ' . $kegiatan->text,
                        'pesan' => $jenis . ' "' . $kegiatan->text . '" ditolak oleh ' . $pjNama . '. Alasan: ' . $request->input('alasan', 'Tidak disetujui oleh Penanggung Jawab.'),
                        'url'   => '/tugas-saya',
                    ]),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        return redirect()->back()->with('success', 'Kegiatan berhasil ditolak.');
    }

    /**
     * Update Lifecycle / Execution Status (Selesai, Tertunda, Tidak Berjalan, Sedang Berjalan)
     */
    public function updateStatus(Request $request, $id)
    {
        $kegiatan = Task::findOrFail($id);

        $request->validate([
            'status'        => 'required|string|in:Sedang Berjalan,Disetujui,Selesai,Tertunda,Tidak Berjalan,Dibatalkan,Menunggu Persetujuan,Ditolak',
            'alasan_status' => 'nullable|string',
        ]);

        $newStatus    = $request->input('status');
        $alasanStatus = $request->input('alasan_status');

        $kegiatan->status        = $newStatus;
        $kegiatan->alasan_status = $alasanStatus;

        if ($newStatus === 'Selesai') {
            $kegiatan->progress        = 100;
            $kegiatan->notulen_selesai = 1;
            // Tandai seluruh sub-kegiatan di bawahnya selesai jika ada
            \App\SubKegiatan::where('task_id', $kegiatan->id)->update([
                'status'   => 'Selesai',
                'progress' => 100,
            ]);
        } elseif ($newStatus === 'Sedang Berjalan' || $newStatus === 'Disetujui') {
            if ($kegiatan->setuju_rapat == 0 || $kegiatan->setuju_rapat == 3) {
                $kegiatan->setuju_rapat    = 1;
                $kegiatan->status_pemimpin = 'Disetujui';
            }
        } elseif ($newStatus === 'Ditolak') {
            $kegiatan->setuju_rapat    = 3;
            $kegiatan->status_pemimpin = 'Ditolak';
        }

        $kegiatan->save();

        $pjNama = \App\Support\SsoAuth::check() ? \App\Support\SsoAuth::user()->nama_lengkap : ($kegiatan->penanggung_jawab ?: ($kegiatan->pemimpin ?: 'Ketua Tim / PJ'));
        $jenis  = $kegiatan->jenis ?: 'Kegiatan';

        // Gather participants for notification
        $participantIds = [];
        $penugasanUsers = \App\penugasan::where('id_kegiatan', $kegiatan->id)->get();
        foreach ($penugasanUsers as $p) {
            $u = User::where('niplama', $p->niplama)->orWhere('nama_lengkap', $p->peserta)->first();
            if ($u) {
                $participantIds[] = $u->id;
            }
        }

        $owners = $kegiatan->owners;
        if (is_array($owners)) {
            foreach ($owners as $own) {
                $u = User::where('niplama', $own)->orWhere('nama_lengkap', $own)->orWhere('username', $own)->first();
                if ($u) {
                    $participantIds[] = $u->id;
                }
            }
        }

        $subMembers = \App\SubKegiatan::where('task_id', $kegiatan->id)->get();
        foreach ($subMembers as $sub) {
            if (!empty($sub->anggota_list)) {
                foreach ($sub->anggota_list as $ang) {
                    $u = User::where('nama_lengkap', $ang)->orWhere('username', $ang)->orWhere('niplama', $ang)->first();
                    if ($u) {
                        $participantIds[] = $u->id;
                    }
                }
            }
        }

        $participantIds = array_unique(array_filter($participantIds));

        $judulNotif = "Status {$jenis}: {$kegiatan->text} ({$newStatus})";
        $pesanNotif = "Status {$jenis} \"{$kegiatan->text}\" telah diperbarui menjadi \"{$newStatus}\" oleh {$pjNama}.";
        if (!empty($alasanStatus)) {
            $pesanNotif .= " Catatan/Alasan: {$alasanStatus}";
        }

        foreach ($participantIds as $userId) {
            if ($userId !== \App\Support\SsoAuth::id()) {
                DB::table('notifications')->insert([
                    'id'              => (string) Str::uuid(),
                    'type'            => 'App\Notifications\KegiatanStatusNotification',
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $userId,
                    'data'            => json_encode([
                        'judul' => $judulNotif,
                        'pesan' => $pesanNotif,
                        'url'   => '/tugas-saya',
                    ]),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        return redirect()->back()->with('success', "Status kegiatan berhasil diperbarui menjadi {$newStatus}." . (!empty($alasanStatus) ? " (Catatan/Alasan tersimpan)" : ''));
    }

    /**
     * Download Surat Undangan / Penugasan Kegiatan Resmi dalam format Word (.docx)
     */
    public function downloadWord($id)
    {
        $task = is_numeric($id) ? Task::find($id) : Task::where('id', $id)->orWhere('text', $id)->first();
        if (!$task) {
            abort(404, 'Kegiatan tidak ditemukan.');
        }
        $currentUser = \App\Support\SsoAuth::user();
        if ($currentUser && !$currentUser->canAccessDetailKegiatan($task)) {
            abort(403, 'Akses ditolak: Anda tidak ditugaskan pada kegiatan/rapat ini.');
        }

        $filePath = WordExportService::generateSuratKegiatan($task);
        $fileName = 'Surat_Penugasan_' . Str::slug($task->text) . '.docx';

        return response()->download($filePath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Download Rekapitulasi Daftar Agenda Kegiatan & Rapat dalam format Word (.docx)
     */
    public function downloadAgendaWord(Request $request)
    {
        $currentUser = \App\Support\SsoAuth::user();
        $canMonitorAll = $currentUser && method_exists($currentUser, 'canMonitorAllTasks') && $currentUser->canMonitorAllTasks();

        // Ambil daftar agenda kegiatan & rapat kerja (kecuali tugas perulangan jadwal shift PST harian)
        $rawKegiatans = Task::with(['subKegiatans', 'penugasans'])->where(function($q) {
            $q->whereNull('jenis_kegiatan')
              ->orWhere('jenis_kegiatan', '!=', 'Pelayanan Statistik Terpadu (PST)');
        })
        ->where('text', 'not like', '%Pelayanan Statistik Terpadu%')
        ->where('text', 'not like', '%(PST)%')
        ->orderBy('id', 'desc')
        ->get();

        $kegiatans = $canMonitorAll
            ? $rawKegiatans
            : $rawKegiatans->filter(fn ($t) => $currentUser && $currentUser->canAccessDetailKegiatan($t))->values();

        $filePath = WordExportService::generateDaftarAgenda($kegiatans);
        $fileName = 'Rekapitulasi_Daftar_Agenda_' . date('Ymd_His') . '.docx';

        return response()->download($filePath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Halaman Tiket QR Presensi Rapat Khusus Peserta
     * Dipicu langsung saat peserta menekan notifikasi undangan rapat
     */
    public function tiketQr(Request $request, $id)
    {
        $task = is_numeric($id) ? Task::find($id) : Task::where('id', $id)->orWhere('text', $id)->first();
        if (!$task) {
            $task = kegiatan::find($id);
        }
        if (!$task) {
            abort(404, 'Kegiatan / Rapat tidak ditemukan.');
        }

        $currentUser = \App\Support\SsoAuth::user();
        if (!$currentUser) {
            return redirect()->route('login');
        }

        // Cek hak akses ke rapat / kegiatan ini
        if (!$currentUser->canAccessDetailKegiatan($task)) {
            return redirect()->route('kegiatan.kelola')->with('error_access', 'Anda tidak memiliki hak akses untuk rapat/kegiatan ini.');
        }

        // Tentukan user target (default: \App\Support\SsoAuth::user(), atau user spesifik jika dibuka oleh Admin/PJ dari tabel peserta)
        $user = $currentUser;
        if ($request->has('nip') || $request->has('user_id')) {
            $paramNip = $request->query('nip');
            $paramUserId = $request->query('user_id');
            $target = User::when($paramNip, function ($q) use ($paramNip) {
                    $q->where('niplama', $paramNip)->orWhere('nipbaru', $paramNip);
                })
                ->when($paramUserId, function ($q) use ($paramUserId) {
                    $q->orWhere('id', $paramUserId);
                })
                ->first();

            if ($target) {
                $user = $target;
            }
        }

        // Pastikan hanya admin / PJ rapat yang dapat melihat tiket user lain
        $pjName = trim(strtolower($task->penanggung_jawab ?? ''));
        $pjNipLama = trim(strtolower($task->agenda_ketua_tim ?? ''));
        $currName = trim(strtolower($currentUser->nama_lengkap ?? ''));
        $currNipL = trim(strtolower($currentUser->niplama ?? ''));
        $currNipB = trim(strtolower($currentUser->nipbaru ?? ''));
        $currentIsPj = (($pjName !== '' && ($pjName === $currName || str_contains($currName, $pjName) || str_contains($pjName, $currName))) ||
                        ($pjNipLama !== '' && ($pjNipLama === $currNipL || $pjNipLama === $currNipB)));

        if ($user->id !== $currentUser->id && !$currentUser->isAdmin() && !$currentIsPj) {
            $user = $currentUser;
        }

        // Validasi: Ketua Tim / PJ tidak menggunakan tiket QR presensi
        $targetName = trim(strtolower($user->nama_lengkap ?? ''));
        $targetNipL = trim(strtolower($user->niplama ?? ''));
        $targetNipB = trim(strtolower($user->nipbaru ?? ''));
        $targetIsPj = (($pjName !== '' && ($pjName === $targetName || str_contains($targetName, $pjName) || str_contains($pjName, $targetName))) ||
                       ($pjNipLama !== '' && ($pjNipLama === $targetNipL || $pjNipLama === $targetNipB)));

        if ($targetIsPj) {
            $pesan = ($user->id === $currentUser->id)
                ? 'Ketua Tim / Penanggung Jawab (PJ) bertindak sebagai penyelenggara dan memindai kehadiran peserta, sehingga tidak menggunakan tiket QR presensi.'
                : 'Pegawai (' . ($user->nama_lengkap ?? 'PJ') . ') adalah Ketua Tim / PJ dan tidak menggunakan tiket QR presensi.';
            return redirect('/daftarkegiatan/' . $task->id)->with('error_access', $pesan);
        }

        // Validasi ketat: Tiket QR hanya tersedia jika rapat sudah disetujui & user benar-benar peserta rapat
        if ($task instanceof Task) {
            if ($task->isRapatRejected()) {
                return redirect('/daftarkegiatan/' . $task->id)->with('error_access', 'Tiket QR tidak tersedia karena rapat ini telah ditolak.');
            }
            if (!$task->isRapatApproved()) {
                return redirect('/daftarkegiatan/' . $task->id)->with('error_access', 'Tiket QR belum aktif karena rapat ini masih menunggu persetujuan Pemimpin Rapat.');
            }
            if (!$task->isInvitedBpsParticipant($user)) {
                return redirect('/daftarkegiatan/' . $task->id)->with('error_access', 'Tiket QR ditolak: Pegawai (' . ($user->nama_lengkap ?? '-') . ') tidak terdaftar sebagai peserta rapat ini.');
            }
        }

        // Hitung jendela waktu aktif presensi (15 menit sebelum mulai s.d. 15 menit setelah selesai)
        $isBelumMulai   = false;
        $isLewatWaktu   = false;
        $activeFromText = '';

        $startDate = $task->start_date ?: date('Y-m-d');
        $jamMulai  = $task->start_jam ?: '08:00';
        $dateAkhir = $task->date_akhir ?: ($task->end_date ?: $task->start_date);
        $jamAkhir  = $task->end_jam ?: '23:59';

        try {
            $startDateTimeStr = date('Y-m-d', strtotime($startDate)) . ' ' . (strlen($jamMulai) <= 5 ? ($jamMulai . ':00') : $jamMulai);
            $startCarbon      = \Carbon\Carbon::parse($startDateTimeStr, 'Asia/Makassar');
            $activeFrom       = $startCarbon->copy()->subMinutes(15);
            $activeFromText   = $activeFrom->format('H:i');

            $endDateTimeStr = date('Y-m-d', strtotime($dateAkhir)) . ' ' . (strlen($jamAkhir) <= 5 ? ($jamAkhir . ':00') : $jamAkhir);
            $endCarbon      = \Carbon\Carbon::parse($endDateTimeStr, 'Asia/Makassar');
            $activeUntil    = $endCarbon->copy()->addMinutes(15);

            $now = now('Asia/Makassar');
            if ($now->lt($activeFrom)) {
                $isBelumMulai = true;
            }
            if ($now->gt($activeUntil) && ($task->status ?? '') !== 'Selesai') {
                $isLewatWaktu = true;
            }
        } catch (\Exception $e) {}

        // Cari record penugasan peserta untuk rapat ini
        $penugasan = penugasan::where('id_kegiatan', $task->id)
            ->where(function ($q) use ($user) {
                if (!empty($user->niplama) && $user->niplama !== '-') {
                    $q->where('niplama', $user->niplama);
                }
                if (!empty($user->nipbaru) && $user->nipbaru !== '-') {
                    $q->orWhere('niplama', $user->nipbaru);
                }
                if (!empty($user->nama_lengkap)) {
                    $q->orWhere('peserta', $user->nama_lengkap);
                }
            })
            ->first();

        $statusKehadiran = $penugasan ? ($penugasan->status_kehadiran ?: 'Belum Hadir') : 'Belum Hadir';
        $waktuHadir = $penugasan ? ($penugasan->waktu_kehadiran ?: $penugasan->updated_at) : null;

        // Generate URL Verifikasi yang di-encode ke dalam QR
        $identifier = $user->niplama ?: ($user->nipbaru ?: $user->id);
        $verifyUrl = self::getQrUrl('rapat/verifikasi-kehadiran/' . $task->id . '?nip=' . urlencode($identifier));

        // Gunakan URL verifikasi penuh agar dapat dipindai langsung oleh kamera bawaan HP (iPhone & Android)
        // maupun scanner barcode/webcam tanpa memunculkan 'Data yang dapat digunakan tidak ditemukan'
        $qrPayload = $verifyUrl;
        $qrSvg = QrCode::size(280)->margin(3)->errorCorrection('M')->generate($qrPayload);
        $urlPresensiRuangan = self::getQrUrl('scan-qr/' . $task->id);

        return view('rapat.tiket_qr', compact(
            'task',
            'user',
            'currentUser',
            'penugasan',
            'statusKehadiran',
            'waktuHadir',
            'qrSvg',
            'verifyUrl',
            'urlPresensiRuangan',
            'isLewatWaktu',
            'isBelumMulai',
            'activeFromText'
        ));
    }

    /**
     * Endpoint Verifikasi Kehadiran oleh PJ / Admin via Scan QR Peserta
     */
    public function verifikasiKehadiran(Request $request, $id)
    {
        $task = is_numeric($id) ? Task::find($id) : Task::where('id', $id)->first();
        if (!$task) {
            $task = kegiatan::find($id);
        }
        if (!$task) {
            abort(404, 'Rapat tidak ditemukan.');
        }

        // Cek jendela waktu aktif presensi (15 menit sebelum mulai s.d. 15 menit setelah selesai)
        $isBelumMulai   = false;
        $isLewatWaktu   = false;
        $activeFromText = '';

        $startDate = $task->start_date ?: date('Y-m-d');
        $jamMulai  = $task->start_jam ?: '08:00';
        $dateAkhir = $task->date_akhir ?: ($task->end_date ?: $startDate);
        $jamAkhir  = $task->end_jam ?: '23:59';

        try {
            $startDateTimeStr = date('Y-m-d', strtotime($startDate)) . ' ' . (strlen($jamMulai) <= 5 ? ($jamMulai . ':00') : $jamMulai);
            $startCarbon      = \Carbon\Carbon::parse($startDateTimeStr, 'Asia/Makassar');
            $activeFrom       = $startCarbon->copy()->subMinutes(15);
            $activeFromText   = $activeFrom->format('H:i');

            $endDateTimeStr = date('Y-m-d', strtotime($dateAkhir)) . ' ' . (strlen($jamAkhir) <= 5 ? ($jamAkhir . ':00') : $jamAkhir);
            $endCarbon      = \Carbon\Carbon::parse($endDateTimeStr, 'Asia/Makassar');
            $activeUntil    = $endCarbon->copy()->addMinutes(15);

            $now = now('Asia/Makassar');
            if ($now->lt($activeFrom)) {
                $isBelumMulai = true;
            }
            if ($now->gt($activeUntil) && ($task->status ?? '') !== 'Selesai') {
                $isLewatWaktu = true;
            }
        } catch (\Exception $e) {}

        $rawNip = trim($request->query('nip', ''));
        $token = $request->query('token');

        // Deteksi jika yang terkirim adalah QR Ruangan / Lembar Cetak
        if (str_contains($rawNip, '/scan-qr/') || str_contains($rawNip, '/daftarhadir/') || str_contains($rawNip, '/qrcode/')) {
            $roomMsg = 'QR yang dipindai adalah Lembar QR Ruangan / Kegiatan (untuk presensi mandiri peserta via HP). Untuk verifikasi via kamera PJ, silakan minta peserta menunjukkan "Tiket QR Saya" atau ketik NIP/Nama di bawah.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $roomMsg
                ], 422);
            }
            return view('rapat.verifikasi_hasil', [
                'success' => false,
                'message' => $roomMsg,
                'task'    => $task,
                'peserta' => null
            ]);
        }

        // Ekstrak NIP jika rawNip berupa format SIKEREN:... atau URL verifikasi atau tiket
        $nip = $rawNip;
        if (str_starts_with($rawNip, 'SIKEREN:')) {
            $parts = explode(':', $rawNip);
            if (count($parts) >= 4) {
                $nip = trim($parts[3]);
            } elseif (count($parts) === 3) {
                $nip = trim($parts[2]);
            }
        } elseif (str_contains($rawNip, '?nip=') || str_contains($rawNip, '&nip=')) {
            $parsedUrl = parse_url($rawNip);
            if (!empty($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $qParams);
                if (!empty($qParams['nip'])) {
                    $nip = trim($qParams['nip']);
                }
            }
        } elseif (str_contains($rawNip, '/rapat/tiket-qr/')) {
            $parts = explode('/', trim($rawNip, '/'));
            $nip = end($parts);
        } elseif (preg_match('#/(?:pegawai|id-card)/([^/?\#]+)#i', $rawNip, $mPeg)) {
            $nip = trim(urldecode($mPeg[1]));
        }

        $targetUser = null;
        if (!empty($nip)) {
            // 1. Cari exact match pada tabel users
            $targetUser = User::where('niplama', $nip)
                ->orWhere('nipbaru', $nip)
                ->orWhere('id', $nip)
                ->orWhere('username', $nip)
                ->orWhere('nama_lengkap', $nip)
                ->first();

            // 2. Cari LIKE jika nama peserta
            if (!$targetUser && strlen($nip) >= 3) {
                $targetUser = User::where('nama_lengkap', 'LIKE', '%' . $nip . '%')->first();
            }

            // 3. Cari di daftar penugasan rapat ini
            if (!$targetUser) {
                $penugasanMatch = penugasan::where('id_kegiatan', $task->id)
                    ->where(function ($q) use ($nip) {
                        $q->where('niplama', $nip)
                          ->orWhere('peserta', $nip)
                          ->orWhere('peserta', 'LIKE', '%' . $nip . '%');
                    })
                    ->first();

                if ($penugasanMatch) {
                    $targetUser = User::where('niplama', $penugasanMatch->niplama)
                        ->orWhere('nama_lengkap', $penugasanMatch->peserta)
                        ->first();

                    if (!$targetUser) {
                        $targetUser = (object)[
                            'id' => null,
                            'nama_lengkap' => $penugasanMatch->peserta,
                            'niplama' => $penugasanMatch->niplama,
                            'nipbaru' => null,
                        ];
                    }
                }
            }
        }

        if (!$targetUser) {
            $notFoundMsg = 'Peserta' . ($nip ? ' (' . $nip . ')' : '') . ' tidak ditemukan di database maupun daftar penugasan rapat.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $notFoundMsg
                ], 404);
            }
            return view('rapat.verifikasi_hasil', [
                'success' => false,
                'message' => $notFoundMsg,
                'task'    => $task,
                'peserta' => null
            ]);
        }

        // Cek apakah user yang dipindai adalah Ketua Tim / PJ (PJ tidak melakukan presensi QR)
        $pjName = trim(strtolower($task->penanggung_jawab ?? ''));
        $pjNipLama = trim(strtolower($task->agenda_ketua_tim ?? ''));
        $targetName = trim(strtolower($targetUser->nama_lengkap ?? ''));
        $targetNipL = trim(strtolower($targetUser->niplama ?? ''));
        $targetNipB = trim(strtolower($targetUser->nipbaru ?? ''));

        $isTargetPj = (($pjName !== '' && ($pjName === $targetName || str_contains($targetName, $pjName) || str_contains($pjName, $targetName))) ||
                       ($pjNipLama !== '' && ($pjNipLama === $targetNipL || $pjNipLama === $targetNipB)));

        if ($isTargetPj) {
            $pjMsg = 'Presensi QR ditolak. Pegawai (' . ($targetUser->nama_lengkap ?? 'PJ') . ') adalah Ketua Tim / PJ Penyelenggara. Presensi QR hanya diperuntukkan bagi peserta rapat.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $pjMsg
                ], 422);
            }
            return view('rapat.verifikasi_hasil', [
                'success' => false,
                'message' => $pjMsg,
                'task'    => $task,
                'peserta' => $targetUser
            ]);
        }

        // Validasi Persetujuan Rapat & Daftar Peserta Terpilih (ketat: tidak bisa pegawai yang tidak dipilih)
        if ($task instanceof Task) {
            if ($task->isRapatRejected()) {
                $rejMsg = 'Presensi QR ditolak. Rapat "' . $task->text . '" telah ditolak oleh Pemimpin Rapat.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $rejMsg], 422);
                }
                return view('rapat.verifikasi_hasil', [
                    'success' => false, 'message' => $rejMsg, 'task' => $task, 'peserta' => $targetUser
                ]);
            }
            if (!$task->isRapatApproved()) {
                $waitMsg = 'Presensi QR belum aktif. Rapat "' . $task->text . '" masih menunggu persetujuan Pemimpin Rapat / PJ.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $waitMsg], 422);
                }
                return view('rapat.verifikasi_hasil', [
                    'success' => false, 'message' => $waitMsg, 'task' => $task, 'peserta' => $targetUser
                ]);
            }
            if (!$task->isInvitedBpsParticipant($targetUser)) {
                $notInvitedMsg = 'Presensi QR ditolak! Pegawai (' . ($targetUser->nama_lengkap ?? $nip) . ') tidak terdaftar sebagai peserta rapat "' . $task->text . '". Hanya peserta yang dipilih yang dapat melakukan presensi QR.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => $notInvitedMsg], 403);
                }
                return view('rapat.verifikasi_hasil', [
                    'success' => false, 'message' => $notInvitedMsg, 'task' => $task, 'peserta' => $targetUser
                ]);
            }
        }

        if ($isBelumMulai) {
            $msg = 'Presensi QR belum dibuka. Presensi dibuka mulai 15 menit sebelum rapat (pukul ' . $activeFromText . ' WITA).';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg
                ], 422);
            }
            return view('rapat.verifikasi_hasil', [
                'success' => false,
                'message' => $msg,
                'task'    => $task,
                'peserta' => $targetUser
            ]);
        }

        if ($isLewatWaktu) {
            $msg = 'Presensi ditolak. Waktu pelaksanaan rapat telah berakhir lebih dari 15 menit. Silakan lakukan verifikasi manual melalui menu daftar peserta.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $msg
                ], 422);
            }
            return view('rapat.verifikasi_hasil', [
                'success' => false,
                'message' => $msg,
                'task'    => $task,
                'peserta' => $targetUser
            ]);
        }

        // Catat kehadiran di tabel penugasan (cocokkan NIP lama/baru & nama yang dinormalisasi agar tidak duplikat)
        $normTarget = User::normalizePersonName($targetUser->nama_lengkap ?? '');
        $matchingPenugasans = penugasan::where('id_kegiatan', $task->id)->get()->filter(function ($r) use ($targetUser, $normTarget) {
            $rNip = trim((string) ($r->niplama ?? ''));
            $rPes = trim((string) ($r->peserta ?? ''));
            if (!empty($targetUser->niplama) && strcasecmp($rNip, $targetUser->niplama) === 0) {
                return true;
            }
            if (!empty($targetUser->nipbaru) && strcasecmp($rNip, $targetUser->nipbaru) === 0) {
                return true;
            }
            if ($normTarget !== '' && $rPes !== '' && User::normalizePersonName($rPes) === $normTarget) {
                return true;
            }
            return false;
        });

        $waktuNowWita = \Carbon\Carbon::now('Asia/Makassar');
        if ($matchingPenugasans->isNotEmpty()) {
            foreach ($matchingPenugasans as $row) {
                $row->status_kehadiran = 'Hadir';
                $row->waktu_kehadiran  = $waktuNowWita;
                if (!empty($targetUser->niplama) && (empty($row->niplama) || $row->niplama === '-')) {
                    $row->niplama = $targetUser->niplama;
                }
                if (!empty($targetUser->nama_lengkap) && (empty($row->peserta) || $row->peserta === '-')) {
                    $row->peserta = $targetUser->nama_lengkap;
                }
                $row->save();
            }
            $penugasan = $matchingPenugasans->first();
        } else {
            $penugasan = penugasan::create([
                'id_kegiatan'      => $task->id,
                'niplama'          => $targetUser->niplama ?: '-',
                'peserta'          => $targetUser->nama_lengkap,
                'status_kehadiran' => 'Hadir',
                'waktu_kehadiran'  => $waktuNowWita,
            ]);
        }

        // Sinkronkan log kehadiran ke tabel presensis dengan id_kegiatan & jenis_presensi
        try {
            $nipVerif = trim((string) ($targetUser->niplama ?? ''));
            if ($nipVerif !== '' && $nipVerif !== '-' && \Illuminate\Support\Facades\Schema::hasTable('presensis') && \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'id_kegiatan')) {
                $hasJenisCol = \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'jenis_presensi');
                $jenisLog = strtolower((string) ($task->jenis ?? '')) === 'rapat' ? 'rapat' : 'kegiatan';
                $dupQ = DB::table('presensis')
                    ->where('niplama', $nipVerif)
                    ->where('id_kegiatan', (int) $task->id);
                if ($hasJenisCol) {
                    $dupQ->where('jenis_presensi', $jenisLog);
                }
                if (!$dupQ->exists()) {
                    $pRow = [
                        'niplama'     => $nipVerif,
                        'status'      => 1,
                        'id_kegiatan' => (int) $task->id,
                        'ket_dinas'   => 'Hadir ' . ($task->jenis ?: 'Kegiatan') . ': ' . $task->text,
                        'created_at'  => $waktuNowWita->format('Y-m-d H:i:s'),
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

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'   => true,
                'message'   => 'Kehadiran peserta ' . ($targetUser->nama_lengkap ?? 'Peserta') . ' berhasil diverifikasi!',
                'task'      => $task,
                'peserta'   => $targetUser,
                'penugasan' => $penugasan
            ]);
        }

        return view('rapat.verifikasi_hasil', [
            'success'   => true,
            'message'   => 'Kehadiran berhasil diverifikasi!',
            'task'      => $task,
            'peserta'   => $targetUser,
            'penugasan' => $penugasan
        ]);
    }

    /**
     * Konfirmasi Kehadiran Petugas PST (Hadir / Tidak Hadir / Ada Kegiatan Lain)
     */
    public function konfirmasiKehadiranPst(Request $request)
    {
        $currentUser = \App\Support\SsoAuth::user();
        if (!$currentUser) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Silakan masuk ke akun BPS Anda terlebih dahulu.'], 401);
            }
            return redirect()->route('login')->with('info', 'Silakan masuk ke akun BPS Anda terlebih dahulu.');
        }

        $penugasanId = $request->input('penugasan_id');
        $taskId      = $request->input('task_id');
        $status      = trim($request->input('status_kehadiran', ''));
        $keterangan  = trim($request->input('keterangan', ''));

        $validStatuses = ['Hadir', 'Tidak Hadir', 'Ada Kegiatan Lain'];
        if (!in_array($status, $validStatuses)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Pilihan status kehadiran tidak valid. Pilih Hadir, Tidak Hadir, atau Ada Kegiatan Lain.'], 422);
            }
            return redirect()->back()->with('error', 'Pilihan status kehadiran tidak valid.');
        }

        $penugasan = null;
        if (!empty($penugasanId)) {
            $penugasan = penugasan::find($penugasanId);
        } elseif (!empty($taskId)) {
            $penugasan = penugasan::where('id_kegiatan', $taskId)
                ->where(function ($q) use ($currentUser) {
                    if (!empty($currentUser->niplama) && $currentUser->niplama !== '-') {
                        $q->where('niplama', $currentUser->niplama);
                    }
                    if (!empty($currentUser->nipbaru) && $currentUser->nipbaru !== '-') {
                        $q->orWhere('niplama', $currentUser->nipbaru);
                    }
                    $q->orWhere('peserta', $currentUser->nama_lengkap);
                })
                ->first();
        }

        if (!$penugasan) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Data penugasan petugas tidak ditemukan.'], 404);
            }
            return redirect()->back()->with('error', 'Data penugasan petugas tidak ditemukan.');
        }

        $task = Task::find($penugasan->id_kegiatan);
        $isAdmin = $currentUser->isAdmin();
        $isPj = $task && (
            strcasecmp($currentUser->nama_lengkap ?? '', $task->penanggung_jawab ?? '') === 0 ||
            strcasecmp($currentUser->username ?? '', $task->penanggung_jawab ?? '') === 0
        );
        $isSelf = (
            strcasecmp(trim($currentUser->nama_lengkap ?? ''), trim($penugasan->peserta ?? '')) === 0 ||
            (!empty($currentUser->niplama) && $currentUser->niplama === $penugasan->niplama)
        );

        if (!$isAdmin && !$isPj && !$isSelf) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak: Anda hanya dapat mengonfirmasi kehadiran Anda sendiri.'], 403);
            }
            return redirect()->back()->with('error', 'Akses ditolak: Anda hanya dapat mengonfirmasi kehadiran Anda sendiri.');
        }

        $penugasan->status_kehadiran = $status;
        if (!empty($keterangan)) {
            $sesiPrefix = '';
            if (preg_match('/(Petugas PST Sesi \d+)/i', $penugasan->keterangan ?? '', $matches)) {
                $sesiPrefix = $matches[1] . ' • ';
            }
            $penugasan->keterangan = $sesiPrefix . $keterangan;
        }
        $penugasan->waktu_kehadiran = ($status === 'Hadir' || $status === 'Ada Kegiatan Lain') ? now() : null;
        $penugasan->save();

        // Catat juga ke tabel presensis dengan id_kegiatan & jenis_presensi='pst' bila status Hadir
        if ($status === 'Hadir') {
            try {
                $nipKonf = trim((string) ($penugasan->niplama ?: ($currentUser->niplama ?? '')));
                $kegIdKonf = (int) ($penugasan->id_kegiatan ?: ($task ? $task->id : 0));
                if ($nipKonf !== '' && $nipKonf !== '-' && $kegIdKonf > 0 && \Illuminate\Support\Facades\Schema::hasTable('presensis') && \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'id_kegiatan')) {
                    $hasJenisCol = \Illuminate\Support\Facades\Schema::hasColumn('presensis', 'jenis_presensi');
                    $dupQ = DB::table('presensis')
                        ->where('niplama', $nipKonf)
                        ->where('id_kegiatan', $kegIdKonf);
                    if ($hasJenisCol) {
                        $dupQ->where('jenis_presensi', 'pst');
                    }
                    if (!$dupQ->exists()) {
                        $pRow = [
                            'niplama'     => $nipKonf,
                            'status'      => 1,
                            'id_kegiatan' => $kegIdKonf,
                            'ket_dinas'   => 'Hadir Petugas PST: ' . ($task ? $task->text : 'Layanan PST'),
                            'created_at'  => \Carbon\Carbon::now('Asia/Makassar')->format('Y-m-d H:i:s'),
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
        }

        // Kirim notifikasi ke PJ Task jika konfirmasi dilakukan oleh petugas bersangkutan
        if ($task && !empty($task->penanggung_jawab)) {
            $pjUser = User::where('nama_lengkap', 'like', '%' . $task->penanggung_jawab . '%')->first();
            if ($pjUser && $pjUser->id !== $currentUser->id) {
                $ketNote = $keterangan ? " (Alasan/Keterangan: {$keterangan})" : "";
                \DB::table('notifications')->insert([
                    'id'              => (string) \Illuminate\Support\Str::uuid(),
                    'type'            => 'App\Notifications\KonfirmasiKehadiranPstNotification',
                    'notifiable_type' => 'App\User',
                    'notifiable_id'   => $pjUser->id,
                    'data'            => json_encode([
                        'judul'            => "Konfirmasi Petugas PST: {$penugasan->peserta} ({$status})",
                        'pesan'            => "Petugas {$penugasan->peserta} telah mengonfirmasi status '{$status}' pada kegiatan {$task->text}{$ketNote}.",
                        'url'              => '/daftarkegiatan/' . $task->id,
                        'task_id'          => $task->id,
                        'status_kehadiran' => $status,
                        'petugas'          => $penugasan->peserta
                    ]),
                    'read_at'         => null,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
        }

        $formattedTime = $penugasan->waktu_kehadiran ? \Carbon\Carbon::parse($penugasan->waktu_kehadiran)->format('H:i') . ' WITA' : '-';
        $message = "Status kehadiran {$penugasan->peserta} berhasil diperbarui menjadi: {$status}!";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'          => true,
                'message'          => $message,
                'penugasan_id'     => $penugasan->id,
                'status_kehadiran' => $status,
                'keterangan'       => $penugasan->keterangan,
                'waktu'            => $formattedTime,
            ]);
        }

        return redirect()->back()->with('success_presensi', $message);
    }
}