<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Session;
use App\Task;
use App\User;
use App\kegiatan;
use DB;
use App\group;
use App\master_group;
use Carbon\Carbon;

use App\kode_qr;
use App\presensi;

use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Str;

use App\Imports\Presensi_Import;
use Excel;
use GuzzleHttp\Client;


class LoginController extends Controller
{
    public function login(Request $request)
    {
        try {
            if (Auth::check()) {
                return redirect('/dashboard');
            }
        } catch (\Illuminate\Database\QueryException $e) {
            // DB down / kredensial salah: jangan tampilkan 500 Ignition,
            // tampilkan halaman login dengan pesan yang jelas + bersihkan cookie remember.
            \Illuminate\Support\Facades\Log::error('DB connection failed on login page: ' . $e->getMessage());
            try {
                Auth::logout();
            } catch (\Exception $ignored) {
            }
            try {
                $request->session()->invalidate();
            } catch (\Exception $ignored) {
            }
            try {
                $recallerName = Auth::guard()->getRecallerName();
            } catch (\Exception $ignored) {
                $recallerName = 'remember_web_sha1';
            }
            $cookie = \Illuminate\Support\Facades\Cookie::forget($recallerName);
            $prevMessage = $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
            return response()
                ->view('login', ['db_error' => 'Koneksi database gagal: ' . $prevMessage])
                ->withCookie($cookie);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Login page error: ' . $e->getMessage());
            return response()->view('login')
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache')
                ->header('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');
        }

        return response()->view('login')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');
    }

    public function actionlogin(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()->route('login');
        }

        $loginInput = trim($request->input('email', ''));
        $password   = trim($request->input('password', ''));

        if (empty($loginInput) || empty($password)) {
            $pesan = 'Nama / Email / Username dan Password tidak boleh kosong.';
            Session::flash('error', $pesan);
            return redirect('/?err=' . urlencode($pesan))->withInput($request->except('password'));
        }

        try {
            // 1. Cari user di tabel users berdasarkan email, username, nama_lengkap, niplama, atau nipbaru
            $user = User::where('email', $loginInput)
                ->orWhere('username', $loginInput)
                ->orWhere('nama_lengkap', $loginInput)
                ->orWhere('niplama', $loginInput)
                ->orWhere('nipbaru', $loginInput)
                ->first();

            // 1b. Jika login sebagai 'admin' tapi belum ada record admin di tabel users, buat otomatis!
            if (!$user && strtolower($loginInput) === 'admin') {
                $user = User::create([
                    'nama_lengkap' => 'Administrator',
                    'username'     => 'admin',
                    'email'        => 'admin@bps.go.id',
                    'password'     => \Illuminate\Support\Facades\Hash::make('admin123'),
                    'niplama'      => '740000000',
                    'nipbaru'      => '198001012000011001',
                ]);
            }

            // 2. Jika belum ditemukan dengan exact match, coba cari nama di tabel tasks (pemimpin, penanggung_jawab, notulis, tim_dokumentasi)
        if (!$user) {
            $taskMatch = Task::where('pemimpin', $loginInput)
                ->orWhere('penanggung_jawab', $loginInput)
                ->orWhere('notulis', $loginInput)
                ->orWhere('tim_dokumentasi', $loginInput)
                ->first();

            $personName = null;
            if ($taskMatch) {
                if (strcasecmp($taskMatch->pemimpin, $loginInput) === 0) {
                    $personName = $taskMatch->pemimpin;
                } elseif (strcasecmp($taskMatch->penanggung_jawab, $loginInput) === 0) {
                    $personName = $taskMatch->penanggung_jawab;
                } elseif (strcasecmp($taskMatch->notulis, $loginInput) === 0) {
                    $personName = $taskMatch->notulis;
                } else {
                    $personName = $taskMatch->tim_dokumentasi;
                }
            } else {
                // Partial match di tasks
                $partialTask = Task::where('pemimpin', 'LIKE', '%' . $loginInput . '%')
                    ->orWhere('penanggung_jawab', 'LIKE', '%' . $loginInput . '%')
                    ->orWhere('notulis', 'LIKE', '%' . $loginInput . '%')
                    ->first();
                if ($partialTask) {
                    if (stripos($partialTask->pemimpin, $loginInput) !== false) {
                        $personName = $partialTask->pemimpin;
                    } elseif (stripos($partialTask->penanggung_jawab, $loginInput) !== false) {
                        $personName = $partialTask->penanggung_jawab;
                    } else {
                        $personName = $partialTask->notulis;
                    }
                }
            }

            // Jika orang tersebut terdaftar di kegiatan/rapat tetapi belum memiliki user di database, otomatis dibuatkan!
            if ($personName) {
                $slug  = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $personName)) ?: 'user_' . time();
                $email = $slug . '@bps.go.id';

                $user = User::where('nama_lengkap', $personName)->orWhere('username', $slug)->orWhere('email', $email)->first();
                if (!$user) {
                    $user = new User();
                    $user->nama_lengkap = $personName;
                    $user->username     = $slug;
                    $user->email        = $email;
                    $user->password     = \Illuminate\Support\Facades\Hash::make($slug . '123');
                    $user->niplama      = '7400' . rand(10000, 99999);
                    $user->nipbaru      = '19850101' . date('Y') . '01100' . rand(1, 9);
                    $user->save();
                }
            }
        }

        // 3. Fallback fuzzy search di tabel users
        if (!$user) {
            $cleanInput = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $loginInput)[0]));
            $allUsers = User::all();
            foreach ($allUsers as $u) {
                $uSlug1 = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $u->username ?? ''));
                $uSlug2 = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $u->nama_lengkap ?? ''));
                if (($uSlug1 && str_contains($uSlug1, $cleanInput)) || ($uSlug2 && str_contains($uSlug2, $cleanInput)) ||
                    ($cleanInput && (str_contains($cleanInput, $uSlug1) || str_contains($cleanInput, $uSlug2)))) {
                    $user = $u;
                    break;
                }
            }
        }

        // 4. Autentikasi Pengguna
        if ($user) {
            $userSlug = method_exists($user, 'getDefaultPasswordSlug') ? $user->getDefaultPasswordSlug() : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(',', $user->nama_lengkap ?? '')[0]));
            $cleanInputPwd = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $password));
            $expectedWith123 = $userSlug . '123';
            $expectedPlain   = $userSlug;

            $isValid = false;

            // A. Pola utama: Nama huruf kecil + 123 (contoh: hadisusanto123 atau hadisusanto)
            if ($cleanInputPwd === $expectedWith123 || $cleanInputPwd === $expectedPlain) {
                $isValid = true;
            }
            // B. Hash check dari database
            elseif (\Illuminate\Support\Facades\Hash::check($password, $user->password)) {
                $isValid = true;
            }
            // C. Username huruf kecil + 123 (contoh: aseptianto123)
            elseif (!empty($user->username) && ($cleanInputPwd === strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $user->username)) . '123' || $cleanInputPwd === strtolower($user->username))) {
                $isValid = true;
            }
            // D. Akun Administrator: izinkan berbagai variasi password umum admin
            elseif ($user->isAdmin() && in_array($cleanInputPwd, ['admin', 'admin123', 'adminbps', 'bps7400', 'administrator', 'bps7400sikeren', 'sikeren', 'sikeren123', '123456', '12345678'])) {
                $isValid = true;
            }
            // E. Cek MD5 legacy atau plain string password
            elseif (isset($user->password) && (md5($password) === $user->password || $password === $user->password)) {
                $isValid = true;
            }

            if ($isValid) {
                if (!\Illuminate\Support\Facades\Hash::check($password, $user->password)) {
                    $user->password = \Illuminate\Support\Facades\Hash::make($password);
                    $user->save();
                }

                $intendedUrl = session()->get('url.intended');
                session()->forget('url.intended');

                Auth::login($user, true);
                $request->session()->regenerate();

                // Wajib langsung beralih ke /dashboard (jangan redirect balik ke login atau root)
                $targetUrl = '/dashboard';
                if ($intendedUrl) {
                    $path = trim(parse_url($intendedUrl, PHP_URL_PATH) ?? '', '/');
                    if (!in_array($path, ['', 'login', 'actionlogin', 'logout', 'actionlogout'])) {
                        $targetUrl = $intendedUrl;
                    }
                }

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success'  => true,
                        'redirect' => url($targetUrl),
                    ]);
                }

                return redirect($targetUrl);
            }
        }
    } catch (\Illuminate\Database\QueryException $e) {
            \Illuminate\Support\Facades\Log::error('Koneksi database gagal saat actionlogin: ' . $e->getMessage());
            $errorMsg = $e->getMessage();
            if (strpos($errorMsg, '1045') !== false || strpos($errorMsg, 'Access denied') !== false) {
                $pesan = 'Koneksi database ditolak (Access Denied). Pastikan DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di file .env sudah sesuai dengan database di cPanel.';
            } else {
                $pesan = 'Gagal terhubung ke basis data: ' . ($e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage());
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => $pesan], 500);
            }
            Session::flash('error', $pesan);
            return redirect('/?err=' . urlencode($pesan))->withInput($request->except('password'))->with('error', $pesan);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error pada actionlogin: ' . $e->getMessage());
            $pesan = 'Terjadi kesalahan sistem saat login: ' . $e->getMessage();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'error' => $pesan], 500);
            }
            Session::flash('error', $pesan);
            return redirect('/?err=' . urlencode($pesan))->withInput($request->except('password'))->with('error', $pesan);
        }

        $pesanGagal = 'Nama/Email atau Password Salah. Silakan coba lagi.';
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'error' => $pesanGagal], 422);
        }
        Session::flash('error', $pesanGagal);
        return redirect('/?err=' . urlencode($pesanGagal))->withInput($request->except('password'))->with('error', $pesanGagal);
    }

    public function actionlogout(Request $request)
    {
        $redirect = $request->query('redirect') ?? session('url.intended');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if ($redirect) {
            session()->put('url.intended', $redirect);
            return redirect()->route('login')->with('info', 'Silakan masuk ke akun Anda terlebih dahulu.');
        }
        return redirect()->route('login')->with('info', 'Anda telah berhasil keluar dari akun.');
    }
}