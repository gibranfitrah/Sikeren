<?php

namespace App\Http\Controllers;

use App\Support\InternalSsoService;
use App\Support\SsoAuth;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * SsoController — Autentikasi SSO BPS & Manajemen Session Return Login SSO
 *
 * Mengikuti pola CodeIgniter (`login_sso()` -> callback/handoff -> simpan seluruh return SSO ke Session):
 *   1. `login_sso()` (`GET /sso` & `GET /sso/login`):
 *      Mengalihkan user ke SSO BPS (`https://sso.bps.go.id/auth/realms/pegawai-bps/protocol/openid-connect/auth`)
 *      dengan `redirect_uri = https://sikeren.web.bps.go.id/sso.php`.
 *   2. `sso.php` menerima `code`, menukar `access_token` + `userinfo` menjadi array 16 field,
 *      lalu meneruskannya lewat HMAC handoff sekali pakai ke `handoff()` (`/sso/handoff?t=...`).
 *   3. `login_sso_callback()` (`GET /sso/callback`):
 *      Alternatif callback langsung di controller (menukar `code` via cURL -> `access_token` -> `userinfo`)
 *      persis seperti `Admin::login_sso_callback()` di CodeIgniter.
 *   4. Seluruh data return login SSO disimpan ke Session Laravel (`session('sso_user')`) dan dibaca
 *      oleh seluruh Controller & View lewat `SsoAuth::user()` / `SsoAuth::data()` tanpa bergantung
 *      pada `Auth::user()` / tabel `users`.
 */
class SsoController extends Controller
{
    /**
     * Konfigurasi SSO BPS khusus Web SIKEREN (default: https://accounts.bps.go.id / realm pegawai + https://sikeren.web.bps.go.id/sso_web.php).
     * File sso.php dibiarkan khusus untuk login Android SIKEREN lama.
     */
    protected function bpsSsoConfig(): array
    {
        $authUrl = rtrim((string) env('BPS_SSO_AUTH_URL', 'https://accounts.bps.go.id'), '/');
        $realm   = (string) env('BPS_SSO_REALM', 'pegawai');
        $usesAuthPrefix = (stripos($authUrl, 'sso.bps.go.id') !== false);
        $baseRealmUrl   = $authUrl . ($usesAuthPrefix ? '/auth' : '') . '/realms/' . $realm;

        $redirectUri = trim((string) env('BPS_SSO_WEB_REDIRECT_URI', ''));
        if ($redirectUri === '') {
            $redirectUri = 'https://sikeren.web.bps.go.id/sso_web.php';
        }

        return [
            'authServerUrl'    => $authUrl,
            'realm'            => $realm,
            'clientId'         => (string) env('BPS_SSO_CLIENT_ID', '74000-sikeren-e6e'),
            'clientSecret'     => (string) env('BPS_SSO_CLIENT_SECRET', ''),
            'redirectUri'      => $redirectUri,
            'authEndpoint'     => $baseRealmUrl . '/protocol/openid-connect/auth',
            'tokenEndpoint'    => $baseRealmUrl . '/protocol/openid-connect/token',
            'userinfoEndpoint' => $baseRealmUrl . '/protocol/openid-connect/userinfo',
            'apiEndpoint'      => $baseRealmUrl . '/api',
        ];
    }

    /**
     * GET /sso atau GET /sso/login atau GET /login-sso
     * (Setara dengan Admin::login_sso() pada CodeIgniter)
     * Redirect ke SSO BPS dengan redirect_uri = https://sikeren.web.bps.go.id/sso.php.
     */
    public function login_sso(Request $request)
    {
        $isMobile = filter_var($request->query('mobile', false), FILTER_VALIDATE_BOOLEAN);
        $forceLogin = ($request->query('prompt') === 'login');

        if (self::isLoggedIn() && !$forceLogin) {
            if ($isMobile) {
                $mobileUser = $this->resolveMobileUserForSsoData(self::getSessionUser() ?: []);
                if ($mobileUser && !empty($mobileUser->token_id)) {
                    return $this->renderMobileCompleteResponse($mobileUser);
                }
            } else {
                return $this->redirectAfterLogin();
            }
        }

        $cfg = $this->bpsSsoConfig();
        $state = bin2hex(random_bytes(16));
        $request->session()->put('sso_oauth2state', $state);
        $request->session()->put('sso_is_mobile', $isMobile);

        // Simpan state ke cache server agar sso.php di public_html bisa memvalidasi state lintas redirect
        $cacheDir = storage_path('framework/cache');
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $currentBase = rtrim((string) url('/'), '/');
        if (stripos($currentBase, 'bps.go.id') !== false && str_starts_with($currentBase, 'http://')) {
            $currentBase = 'https://' . substr($currentBase, 7);
        }

        $intendedUrl = trim((string) session('url.intended', ''));
        $queryIntended = trim((string) $request->query('intended', ''));
        if ($intendedUrl === '' && $queryIntended !== '') {
            $parsedIntended = parse_url($queryIntended);
            $currentHost = strtolower((string) $request->getHost());
            $intendedHost = strtolower((string) ($parsedIntended['host'] ?? ''));
            if ($intendedHost === '' || $intendedHost === $currentHost) {
                $intendedUrl = $queryIntended;
                $request->session()->put('url.intended', $intendedUrl);
            }
        }

        if ($isMobile && $intendedUrl === '') {
            $intendedUrl = '/sso/mobile-complete';
            $request->session()->put('url.intended', $intendedUrl);
        }

        @file_put_contents($cacheDir . '/sso_state_' . hash('sha256', $state) . '.json', json_encode([
            'created_at'   => time(),
            'return_base'  => $currentBase,
            'intended_url' => $intendedUrl,
            'want_json'    => ($request->query('format') === 'json'),
            'is_mobile'    => $isMobile,
        ]));

        $authUrl = $cfg['authEndpoint'] . '?' . http_build_query([
            'client_id'     => $cfg['clientId'],
            'response_type' => 'code',
            'scope'         => 'openid profile email',
            'redirect_uri'  => $cfg['redirectUri'],
            'state'         => $state,
            'prompt'        => 'login',
        ]);

        return redirect()->away($authUrl);
    }

    /**
     * GET /sso/callback atau GET /login-sso-callback
     * (Setara dengan Admin::login_sso_callback() pada CodeIgniter)
     * Menukar `code` menjadi `access_token`, mengambil `userinfo`, menyimpan array ke Session, lalu redirect /dashboard.
     */
    public function login_sso_callback(Request $request)
    {
        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            return redirect()->route('sso.login');
        }

        $expectedState = $request->session()->pull('sso_oauth2state');
        $incomingState = (string) $request->query('state', '');
        if (!empty($expectedState) && $incomingState !== '' && !hash_equals((string) $expectedState, $incomingState)) {
            return redirect()->route('login')->with('error', 'Sesi SSO tidak valid (Invalid state). Silakan ulangi login.');
        }

        $cfg = $this->bpsSsoConfig();

        try {
            // Tahap 1: Tukar authorization code -> access_token (cURL POST)
            $tokenResponse = $this->curlPost($cfg['tokenEndpoint'], [
                'grant_type'    => 'authorization_code',
                'code'          => $code,
                'redirect_uri'  => $cfg['redirectUri'],
                'client_id'     => $cfg['clientId'],
                'client_secret' => $cfg['clientSecret'],
            ]);

            $tokenData = json_decode($tokenResponse, true) ?: [];
            $accessToken = (string) ($tokenData['access_token'] ?? '');
            if ($accessToken === '') {
                return redirect()->route('login')->with('error', 'Gagal mendapatkan access token dari SSO BPS.');
            }

            // Decode klaim JWT access_token
            $jwtPayload = [];
            $jwtParts = explode('.', $accessToken);
            if (count($jwtParts) === 3) {
                $decoded = json_decode(base64_decode(strtr($jwtParts[1], '-_', '+/')), true);
                if (is_array($decoded)) {
                    $jwtPayload = $decoded;
                }
            }

            // Tahap 2: Ambil info user dari userinfo endpoint
            $userResponse = $this->curlGet($cfg['userinfoEndpoint'], [
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json',
            ]);
            $userInfo = json_decode($userResponse, true);
            if (!is_array($userInfo)) {
                $userInfo = [];
            }

            $merged = array_merge($jwtPayload, $userInfo);
            $pick = function (array $keys) use ($merged) {
                foreach ($keys as $k) {
                    if (isset($merged[$k]) && $merged[$k] !== '' && $merged[$k] !== null) {
                        return is_array($merged[$k]) ? (string) ($merged[$k][0] ?? '') : (string) $merged[$k];
                    }
                }
                return '';
            };

            $data = [
                'token'          => $accessToken,
                'nip'            => $pick(['nip-lama', 'niplama', 'nip', 'attribute-nip']),
                'nama'           => $pick(['name', 'nama', 'nama_lengkap']),
                'email'          => $pick(['email']),
                'username'       => $pick(['preferred_username', 'username']),
                'nipbaru'        => $pick(['nip', 'nip-baru', 'nipbaru', 'nip_baru']),
                'kodeorganisasi' => $pick(['organisasi', 'nama-organisasi', 'kodeorganisasi', 'kode_organisasi']),
                'kodeprovinsi'   => $pick(['kode-provinsi', 'kodeprovinsi', 'kode_provinsi']),
                'kodekabupaten'  => $pick(['kode-kabupaten', 'kodekabupaten', 'kode_kabupaten']),
                'alamatkantor'   => $pick(['alamat-kantor', 'alamatkantor', 'alamat_kantor']),
                'provinsi'       => $pick(['provinsi']),
                'kabupaten'      => $pick(['kabupaten']),
                'golongan'       => $pick(['golongan']),
                'jabatan'        => $pick(['jabatan']),
                'foto'           => $pick(['foto', 'url_foto', 'picture']),
                'eselon'         => $pick(['eselon']),
                'provider'       => 'bps_sso',
            ];

            if (strlen(preg_replace('/[^0-9]/', '', $data['nip'])) === 18 && strlen(preg_replace('/[^0-9]/', '', $data['nipbaru'])) === 9) {
                [$data['nip'], $data['nipbaru']] = [$data['nipbaru'], $data['nip']];
            }

            if (empty($data['nip']) && empty($data['username']) && empty($data['email']) && empty($data['nama'])) {
                return redirect()->route('login')->with('error', 'Data pengguna dari SSO BPS tidak lengkap.');
            }

            // Tahap 3: Simpan seluruh return data login SSO ke Session Laravel
            $saved = self::saveSsoSession($request, $data);
            InternalSsoService::recordLoginLog($request, $saved, 'bps-sso');

            if ($request->query('format') === 'json') {
                return response()->json($saved);
            }

            return $this->redirectAfterLogin();
        } catch (\Throwable $e) {
            Log::error('SSO BPS Callback Error: ' . $e->getMessage());
            return redirect()->route('login')->with('error', 'Gagal masuk melalui SSO BPS: ' . $e->getMessage());
        }
    }

    /** Alias kompatibilitas untuk route callback lama */
    public function callback(Request $request)
    {
        return $this->login_sso_callback($request);
    }

    /** Alias kompatibilitas untuk route redirect lama */
    public function redirect(Request $request)
    {
        return $this->login_sso($request);
    }

    /**
     * GET /sso/handoff?t=<token>
     * Menerima data return login SSO dari https://sikeren.web.bps.go.id/sso.php,
     * menyimpannya ke Session Laravel (`session('sso_user')`), lalu redirect ke /dashboard.
     */
    public function handoff(Request $request)
    {
        $handoffToken = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $request->query('t', ''));
        if (empty($handoffToken)) {
            return redirect()->route('login')->with('error', 'Token handoff SSO tidak ditemukan.');
        }

        $handoffFile = storage_path('framework/cache/sso_handoff_' . $handoffToken . '.json');
        if (!file_exists($handoffFile)) {
            return redirect()->route('login')->with('error', 'Sesi handoff SSO sudah kedaluwarsa. Silakan login kembali.');
        }

        $raw = @file_get_contents($handoffFile);
        @unlink($handoffFile);

        $payload = json_decode((string) $raw, true);
        if (!is_array($payload) || empty($payload['data']) || !is_array($payload['data'])) {
            return redirect()->route('login')->with('error', 'Data handoff SSO tidak valid.');
        }

        $createdAt = (int) ($payload['created_at'] ?? 0);
        if ($createdAt > 0 && (time() - $createdAt) > 180) {
            return redirect()->route('login')->with('error', 'Token handoff SSO telah kedaluwarsa. Silakan login ulang.');
        }

        $rawAppKey = (string) config('app.key', '');
        if (!empty($payload['sig']) && $rawAppKey !== '') {
            $decodedAppKey = $rawAppKey;
            if (str_starts_with($rawAppKey, 'base64:')) {
                $bin = base64_decode(substr($rawAppKey, 7), true);
                if ($bin !== false) {
                    $decodedAppKey = $bin;
                }
            }
            $encodedData = json_encode($payload['data']);
            $sigDecoded = hash_hmac('sha256', $encodedData, $decodedAppKey);
            $sigRaw     = hash_hmac('sha256', $encodedData, $rawAppKey);
            if (!hash_equals($sigDecoded, (string) $payload['sig']) && !hash_equals($sigRaw, (string) $payload['sig'])) {
                return redirect()->route('login')->with('error', 'Verifikasi tanda tangan SSO gagal.');
            }
        }

        $ssoData = $payload['data'];
        $ssoData['provider'] = $ssoData['provider'] ?? 'bps_sso';

        if (!empty($payload['intended_url']) && !session()->has('url.intended')) {
            $request->session()->put('url.intended', (string) $payload['intended_url']);
        }

        $saved = self::saveSsoSession($request, $ssoData);
        $isMobileHandoff = !empty($payload['is_mobile'])
            || trim((string) ($payload['intended_url'] ?? '')) === '/sso/mobile-complete'
            || $request->session()->pull('sso_is_mobile', false);
        InternalSsoService::recordLoginLog($request, $saved, $isMobileHandoff ? 'bps-sso-android' : 'bps-sso-php');

        if ($isMobileHandoff) {
            $mobileUser = $this->resolveMobileUserForSsoData($saved);
            if ($mobileUser && !empty($mobileUser->token_id)) {
                return $this->renderMobileCompleteResponse($mobileUser);
            }
        }

        return $this->redirectAfterLogin();
    }

    /**
     * GET /sso/mobile-complete?token=<token>
     * Halaman callback ringan yang mengembalikan pengguna ke aplikasi Android SIKEREN lewat deep link.
     */
    public function mobileComplete(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        $user = $token !== '' ? User::where('token_id', $token)->first() : null;
        if (!$user && self::isLoggedIn()) {
            $user = $this->resolveMobileUserForSsoData(self::getSessionUser() ?: []);
        }
        return $this->renderMobileCompleteResponse($user, $token);
    }

    protected function renderMobileCompleteResponse(?User $user, string $fallbackToken = '')
    {
        $token = $user && !empty($user->token_id) ? (string) $user->token_id : $fallbackToken;
        $safeToken = htmlspecialchars($token, ENT_QUOTES, 'UTF-8');

        $queryParams = ['token' => $token];
        if ($user) {
            $queryParams['uid']      = (string) $user->id;
            $queryParams['nama']     = (string) ($user->nama_lengkap ?? '');
            $queryParams['nip']      = (string) ($user->niplama ?? '');
            $queryParams['nipbaru']  = (string) ($user->nipbaru ?? '');
            $queryParams['username'] = (string) ($user->username ?? '');
            $queryParams['email']    = (string) ($user->email ?? '');
        }
        $deepLink = 'sikeren://sso-callback?' . http_build_query($queryParams);
        $safeDeepLink = htmlspecialchars($deepLink, ENT_QUOTES, 'UTF-8');
        $jsDeepLink = json_encode($deepLink);

        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta http-equiv="refresh" content="0;url=' . $safeDeepLink . '">'
            . '<title>Login SSO BPS Berhasil</title>'
            . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#F8FAFC;color:#0F172A;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}'
            . '.card{background:#fff;border:1px solid #E2E8F0;border-radius:20px;padding:28px 24px;max-width:360px;width:100%;text-align:center;box-shadow:0 8px 24px rgba(15,23,42,.08);}'
            . '.badge{display:inline-flex;align-items:center;justify-content:center;width:54px;height:54px;border-radius:16px;background:#DCFCE7;color:#15803D;font-size:28px;font-weight:800;margin-bottom:14px;}'
            . 'h1{font-size:18px;margin:0 0 8px;color:#002B6A;}p{font-size:13px;color:#475569;margin:0 0 18px;line-height:1.5;}'
            . 'a.btn{display:inline-block;background:#002B6A;color:#fff;text-decoration:none;font-weight:700;font-size:14px;padding:14px 24px;border-radius:14px;width:100%;box-sizing:border-box;}</style>'
            . '</head><body><div class="card" data-sikeren-token="' . $safeToken . '">'
            . '<div class="badge">&#10003;</div>'
            . '<h1>Login SSO BPS Berhasil</h1>'
            . '<p>Otomatis kembali ke aplikasi SIKEREN Mobile. Jika belum berpindah, tekan tombol di bawah ini.</p>'
            . '<a class="btn" id="openAppBtn" href="' . $safeDeepLink . '">Buka Aplikasi SIKEREN</a>'
            . '</div>'
            . '<script>window.location.replace(' . $jsDeepLink . ');</script>'
            . '</body></html>';

        return response($html, 200)->header('Content-Type', 'text/html; charset=utf-8');
    }

    protected function resolveMobileUserForSsoData(array $ssoData): ?User
    {
        try {
            return \App\Http\Controllers\Api\AuthController::resolveOrCreateSsoUser($ssoData);
        } catch (\Throwable $e) {
            Log::warning('Gagal menerbitkan mobile user dari SSO BPS: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * GET /sso/status
     * Diagnostik konfigurasi & endpoint SSO aktif.
     */
    public function status(Request $request)
    {
        $cfg = $this->bpsSsoConfig();
        $base = rtrim((string) url('/'), '/');
        return response()->json([
            'status'       => 'active',
            'logged_in'    => SsoAuth::check(),
            'sso_user'     => SsoAuth::check() ? [
                'nama'     => SsoAuth::nama(),
                'nip'      => SsoAuth::nip(),
                'username' => SsoAuth::username(),
                'jabatan'  => SsoAuth::jabatan(),
            ] : null,
            'bps_sso'      => [
                'auth_url'     => $cfg['authServerUrl'],
                'realm'        => $cfg['realm'],
                'client_id'    => $cfg['clientId'],
                'redirect_uri' => $cfg['redirectUri'],
            ],
            'endpoints'    => [
                'login_bps'      => $base . '/sso/login',
                'login_internal' => $base . '/sso/internal',
                'callback'       => $base . '/sso/callback',
                'handoff'        => $base . '/sso/handoff',
                'authorize'      => $base . '/sso/authorize',
                'token'          => $base . '/sso/token',
                'verify'         => $base . '/sso/verify',
                'me'             => $base . '/sso/me',
                'account'        => $base . '/sso/account',
                'logout'         => $base . '/sso/logout',
            ],
        ]);
    }

    /**
     * GET /sso/internal
     * Halaman Login SSO Internal Mandiri (alternatif/fallback jika ingin login langsung dengan NIP/username/email).
     */
    public function showLogin(Request $request)
    {
        $clientId    = trim((string) $request->query('client_id', 'sikeren'));
        $redirectUri = trim((string) $request->query('redirect_uri', ''));
        $state       = trim((string) $request->query('state', ''));
        $forceLogin  = $request->query('prompt') === 'login';

        $validExternalRedirect = ($redirectUri !== '' && InternalSsoService::isAllowedRedirectUri($redirectUri, $clientId));

        if (!$forceLogin && SsoAuth::check()) {
            $ssoData = $this->ensureActiveSsoSession($request);
            if ($validExternalRedirect && $ssoData) {
                return $this->redirectWithAuthCode($ssoData, $clientId, $redirectUri, $state);
            }
            return $this->redirectAfterLogin();
        }

        $clients = InternalSsoService::registeredClients();
        $activeClient = $clients[$clientId] ?? [
            'client_id'   => $clientId ?: 'sikeren',
            'name'        => 'SIKEREN — Sistem Kegiatan Terencana',
            'description' => 'Portal kegiatan, rapat, penugasan, dan layanan BPS Prov. Sulawesi Tenggara.',
        ];

        $totalPegawai = 0;
        try {
            if (Schema::hasTable('users')) {
                $totalPegawai = User::bpsStaff()->count();
            }
        } catch (\Throwable $e) {
            $totalPegawai = 0;
        }

        return response()
            ->view('sso.login', [
                'clientId'     => $clientId ?: 'sikeren',
                'activeClient' => $activeClient,
                'redirectUri'  => $validExternalRedirect ? $redirectUri : '',
                'state'        => $state,
                'totalPegawai' => $totalPegawai,
                'isExternal'   => $validExternalRedirect,
            ])
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');
    }

    /**
     * POST /sso/login & POST /sso/internal
     * Memproses autentikasi SSO Internal Mandiri untuk seluruh pegawai BPS Sultra.
     */
    public function authenticate(Request $request)
    {
        $identifier  = trim((string) $request->input('identifier', $request->input('username', $request->input('email', ''))));
        $password    = trim((string) $request->input('password', ''));
        $remember    = filter_var($request->input('remember', false), FILTER_VALIDATE_BOOLEAN);
        $clientId    = trim((string) $request->input('client_id', 'sikeren')) ?: 'sikeren';
        $redirectUri = trim((string) $request->input('redirect_uri', ''));
        $state       = trim((string) $request->input('state', ''));

        if ($identifier === '' || $password === '') {
            return $this->authErrorResponse(
                $request,
                'ID Pegawai (Username / NIP / Email / Nama) dan Password wajib diisi.',
                422
            );
        }

        try {
            $user = InternalSsoService::resolveEmployee($identifier);
            if (!$user) {
                return $this->authErrorResponse(
                    $request,
                    'Akun pegawai tidak ditemukan. Periksa kembali Username, NIP, Email, atau Nama Lengkap Anda.',
                    422
                );
            }

            if (!InternalSsoService::verifyEmployeePassword($user, $password)) {
                return $this->authErrorResponse(
                    $request,
                    'Password tidak sesuai. Gunakan password akun Anda atau pola default (nama/panggilan + 123 / NIP).',
                    422
                );
            }

            try {
                if (empty($user->password) || !Hash::check($password, (string) $user->password)) {
                    $user->password = Hash::make($password);
                    $user->save();
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal memperbarui hash password pegawai saat SSO login: ' . $e->getMessage());
            }

            $ssoProfile = InternalSsoService::buildEmployeeSsoProfile($user, $remember);
            self::saveSsoSession($request, $ssoProfile, $user);
            Auth::login($user, $remember);
            InternalSsoService::recordLoginLog($request, $ssoProfile, $clientId);

            if ($redirectUri !== '' && InternalSsoService::isAllowedRedirectUri($redirectUri, $clientId)) {
                $code = InternalSsoService::createAuthorizationCode($ssoProfile, $clientId, $redirectUri);
                $targetUrl = $this->appendQuery($redirectUri, array_filter([
                    'code'  => $code,
                    'state' => $state !== '' ? $state : null,
                ]));

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success'      => true,
                        'message'      => 'Login SSO berhasil. Mengalihkan ke aplikasi tujuan...',
                        'redirect'     => $targetUrl,
                        'access_token' => $ssoProfile['token'],
                        'token_type'   => 'Bearer',
                        'expires_at'   => $ssoProfile['expires_at'],
                        'user'         => $ssoProfile,
                    ]);
                }

                return redirect()->away($targetUrl);
            }

            $targetUrl = $this->resolveIntendedUrl();
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'      => true,
                    'message'      => 'Selamat datang, ' . $ssoProfile['nama'] . '!',
                    'redirect'     => url($targetUrl),
                    'access_token' => $ssoProfile['token'],
                    'token_type'   => 'Bearer',
                    'expires_at'   => $ssoProfile['expires_at'],
                    'user'         => $ssoProfile,
                ]);
            }

            return redirect($targetUrl);
        } catch (\Throwable $e) {
            Log::error('SSO Internal Error: ' . $e->getMessage());
            return $this->authErrorResponse($request, 'Terjadi gangguan sistem SSO: ' . $e->getMessage(), 500);
        }
    }

    public function authorizeClient(Request $request)
    {
        $clientId    = trim((string) $request->query('client_id', 'internal-bps-sultra'));
        $redirectUri = trim((string) $request->query('redirect_uri', ''));
        $state       = trim((string) $request->query('state', ''));

        if ($redirectUri === '' || !InternalSsoService::isAllowedRedirectUri($redirectUri, $clientId)) {
            return response()->json([
                'error'             => 'invalid_redirect_uri',
                'error_description' => 'Parameter redirect_uri wajib diisi dan harus berasal dari domain resmi *.bps.go.id atau localhost.',
            ], 400);
        }

        if (SsoAuth::check() && $request->query('prompt') !== 'login') {
            $ssoData = $this->ensureActiveSsoSession($request);
            if ($ssoData) {
                return $this->redirectWithAuthCode($ssoData, $clientId, $redirectUri, $state);
            }
        }

        return $this->showLogin($request);
    }

    public function token(Request $request)
    {
        $grantType = trim((string) $request->input('grant_type', 'authorization_code'));

        if ($grantType === 'authorization_code') {
            $code        = trim((string) $request->input('code', ''));
            $clientId    = trim((string) $request->input('client_id', ''));
            $redirectUri = trim((string) $request->input('redirect_uri', ''));

            if ($code === '') {
                return response()->json(['error' => 'invalid_request', 'error_description' => 'Parameter code wajib dikirim.'], 400);
            }

            $consumed = InternalSsoService::consumeAuthorizationCode(
                $code,
                $clientId !== '' ? $clientId : null,
                $redirectUri !== '' ? $redirectUri : null
            );

            if (!$consumed || empty($consumed['profile'])) {
                return response()->json(['error' => 'invalid_grant', 'error_description' => 'Authorization code tidak valid atau kedaluwarsa.'], 400);
            }

            $profile = $consumed['profile'];
            $expiresIn = max(0, (int) (($profile['expires_at'] ?? (time() + InternalSsoService::DEFAULT_TTL_SECONDS)) - time()));

            return response()->json([
                'access_token' => $profile['token'],
                'token_type'   => 'Bearer',
                'expires_in'   => $expiresIn,
                'expires_at'   => $profile['expires_at'] ?? (time() + $expiresIn),
                'scope'        => 'openid profile email',
                'user'         => $profile,
            ]);
        }

        if ($grantType === 'password') {
            $identifier = trim((string) $request->input('username', $request->input('identifier', $request->input('email', ''))));
            $password   = trim((string) $request->input('password', ''));
            $clientId   = trim((string) $request->input('client_id', 'api-client')) ?: 'api-client';

            if ($identifier === '' || $password === '') {
                return response()->json(['error' => 'invalid_request', 'error_description' => 'Username dan password wajib diisi.'], 400);
            }

            $user = InternalSsoService::resolveEmployee($identifier);
            if (!$user || !InternalSsoService::verifyEmployeePassword($user, $password)) {
                return response()->json(['error' => 'invalid_grant', 'error_description' => 'Username/NIP atau password salah.'], 401);
            }

            $profile = InternalSsoService::buildEmployeeSsoProfile($user, false);
            InternalSsoService::recordLoginLog($request, $profile, $clientId);

            return response()->json([
                'access_token' => $profile['token'],
                'token_type'   => 'Bearer',
                'expires_in'   => InternalSsoService::DEFAULT_TTL_SECONDS,
                'expires_at'   => $profile['expires_at'],
                'scope'        => 'openid profile email',
                'user'         => $profile,
            ]);
        }

        return response()->json(['error' => 'unsupported_grant_type'], 400);
    }

    public function verifyToken(Request $request)
    {
        $jwt = $this->extractBearerToken($request);
        if ($jwt === '') {
            return response()->json(['valid' => false, 'message' => 'Token JWT tidak ditemukan.'], 401);
        }

        $claims = InternalSsoService::verifyJwt($jwt);
        if (!$claims) {
            return response()->json(['valid' => false, 'message' => 'Token JWT tidak valid, kedaluwarsa, atau telah dicabut.'], 401);
        }

        return response()->json([
            'valid'      => true,
            'expires_at' => $claims['exp'] ?? null,
            'expires_in' => isset($claims['exp']) ? max(0, (int) $claims['exp'] - time()) : null,
            'claims'     => $claims,
            'user'       => self::normalizeSsoArray(array_merge($claims, ['token' => $jwt])),
        ]);
    }

    public function me(Request $request)
    {
        $jwt = $this->extractBearerToken($request);
        if ($jwt !== '') {
            $claims = InternalSsoService::verifyJwt($jwt);
            if (!$claims) {
                return response()->json(['logged_in' => false, 'error' => 'invalid_token', 'data' => null], 401);
            }

            return response()->json([
                'logged_in'  => true,
                'auth_via'   => 'jwt',
                'sub'        => $claims['sub'] ?? '',
                'expires_at' => $claims['exp'] ?? null,
                'data'       => self::normalizeSsoArray(array_merge($claims, ['token' => $jwt])),
            ]);
        }

        $ssoUser = $this->ensureActiveSsoSession($request);
        if (empty($ssoUser)) {
            return response()->json(['logged_in' => false, 'message' => 'Belum ada sesi login aktif.', 'data' => null], 401);
        }

        return response()->json([
            'logged_in' => true,
            'auth_via'  => 'session',
            'data'      => $ssoUser,
        ]);
    }

    public function account(Request $request)
    {
        $ssoData = $this->ensureActiveSsoSession($request);
        $user = SsoAuth::user();

        $jwtToken = (string) ($ssoData['token'] ?? session('sso_token', ''));
        $jwtPayload = InternalSsoService::decodeJwtPayload($jwtToken);
        $jwtValid = $jwtToken !== '' && (InternalSsoService::verifyJwt($jwtToken) !== null || (($ssoData['provider'] ?? '') === 'bps_sso'));

        $recentLogs = InternalSsoService::getRecentLoginLogs(
            $user ? (int) $user->id : ($ssoData['user_id'] ?? null),
            (string) ($ssoData['nip'] ?? ''),
            (string) ($ssoData['username'] ?? ''),
            10
        );

        return view('sso.account', [
            'ssoUser'      => $ssoData,
            'user'         => $user,
            'jwtToken'     => $jwtToken,
            'jwtPayload'   => $jwtPayload,
            'jwtValid'     => $jwtValid,
            'recentLogs'   => $recentLogs,
            'clients'      => InternalSsoService::registeredClients(),
            'hasCustomPwd' => $user ? InternalSsoService::hasCustomSsoPassword((int) $user->id) : false,
            'loginAt'      => session('sso_login_at'),
        ]);
    }

    public function refreshToken(Request $request)
    {
        $user = SsoAuth::user();
        $oldSso = self::getSessionUser();
        if (!empty($oldSso['jti'])) {
            InternalSsoService::revokeToken((string) $oldSso['jti']);
        }

        if ($user) {
            $freshProfile = InternalSsoService::buildEmployeeSsoProfile($user, false);
            self::saveSsoSession($request, $freshProfile, $user);
            InternalSsoService::recordLoginLog($request, $freshProfile, 'sikeren-refresh');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success'      => true,
                    'message'      => 'Token JWT SSO berhasil diperbarui.',
                    'access_token' => $freshProfile['token'],
                    'expires_at'   => $freshProfile['expires_at'],
                ]);
            }

            return redirect()->route('sso.account')->with('sso_success', 'Token JWT SSO berhasil diperbarui.');
        }

        return redirect()->route('login');
    }

    public function updatePassword(Request $request)
    {
        $user = SsoAuth::user();
        if (!$user || !$user->exists) {
            return redirect()->route('sso.account')->with('sso_error', 'Akun SSO BPS tidak menggunakan password lokal SIKEREN.');
        }

        $currentPassword = trim((string) $request->input('current_password', ''));
        $newPassword     = trim((string) $request->input('new_password', ''));
        $confirmPassword = trim((string) $request->input('new_password_confirmation', ''));

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            return redirect()->route('sso.account')->with('sso_error', 'Seluruh kolom password wajib diisi.');
        }
        if (strlen($newPassword) < 6) {
            return redirect()->route('sso.account')->with('sso_error', 'Password baru minimal 6 karakter.');
        }
        if ($newPassword !== $confirmPassword) {
            return redirect()->route('sso.account')->with('sso_error', 'Konfirmasi password baru tidak cocok.');
        }

        $dbUser = User::find($user->id);
        if (!$dbUser || !InternalSsoService::verifyEmployeePassword($dbUser, $currentPassword)) {
            return redirect()->route('sso.account')->with('sso_error', 'Password saat ini tidak sesuai.');
        }

        $dbUser->password = Hash::make($newPassword);
        $dbUser->save();
        InternalSsoService::markCustomSsoPassword((int) $dbUser->id);

        $freshProfile = InternalSsoService::buildEmployeeSsoProfile($dbUser, false);
        self::saveSsoSession($request, $freshProfile, $dbUser);

        return redirect()->route('sso.account')->with('sso_success', 'Password akun Anda berhasil diperbarui.');
    }

    /**
     * POST /sso/avatar (auth)
     * Unggah / ganti foto profil mandiri milik pegawai atau admin.
     */
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.required' => 'Pilih file foto terlebih dahulu.',
            'avatar.image'    => 'File yang diunggah harus berupa gambar.',
            'avatar.mimes'    => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'avatar.max'      => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = SsoAuth::user();
        $key  = SsoAuth::avatarKey($user);
        $dir  = SsoAuth::avatarDir();

        // Hapus foto kustom lama milik user ini agar tidak menumpuk
        foreach ((glob($dir . '/avatar_' . $key . '_*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: []) as $oldFile) {
            @unlink($oldFile);
        }

        $file = $request->file('avatar');
        $ext  = strtolower((string) ($file->getClientOriginalExtension() ?: 'jpg'));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $filename = 'avatar_' . $key . '_' . time() . '.' . $ext;
        $file->move($dir, $filename);

        $newUrl = url('/sso/avatar/' . rawurlencode($filename));

        // Simpan foto asli SSO sebelum ditimpa agar bisa dikembalikan bila user klik Reset
        $ssoData = self::getSessionUser() ?: [];
        if (!session()->has('sso_original_foto') && !empty($ssoData['foto']) && !str_contains((string) $ssoData['foto'], '/sso/avatar/')) {
            $request->session()->put('sso_original_foto', (string) $ssoData['foto']);
        }

        $ssoData['foto'] = $newUrl;
        $request->session()->put('sso_user', $ssoData);
        $request->session()->put('sso_foto', $newUrl);
        SsoAuth::clearCache();

        return redirect()->route('sso.account')->with('sso_success', 'Foto profil Anda berhasil diperbarui.');
    }

    /**
     * POST /sso/avatar/reset (auth)
     * Hapus foto profil kustom dan kembalikan ke foto resmi SSO BPS / default.
     */
    public function resetAvatar(Request $request)
    {
        $user = SsoAuth::user();
        $key  = SsoAuth::avatarKey($user);
        $dir  = SsoAuth::avatarDir();

        foreach ((glob($dir . '/avatar_' . $key . '_*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: []) as $oldFile) {
            @unlink($oldFile);
        }

        $origFoto = (string) session('sso_original_foto', '');
        $ssoData  = self::getSessionUser() ?: [];
        $ssoData['foto'] = $origFoto;
        $request->session()->put('sso_user', $ssoData);
        $request->session()->put('sso_foto', $origFoto);
        SsoAuth::clearCache();

        return redirect()->route('sso.account')->with('sso_success', 'Foto profil kustom dihapus dan dikembalikan ke foto bawaan.');
    }

    /**
     * GET /sso/avatar/{filename}
     * Menyajikan file foto profil kustom dari storage/app/avatars secara aman (tanpa perlu symlink public).
     */
    public function serveAvatar(string $filename)
    {
        $safe = basename($filename);
        if (!preg_match('/^avatar_[a-zA-Z0-9_]+\.(jpg|jpeg|png|webp)$/i', $safe)) {
            abort(404);
        }

        $path = storage_path('app/avatars/' . $safe);
        if (!file_exists($path)) {
            abort(404);
        }

        $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png'  => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return response()->file($path, [
            'Content-Type'  => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function storeFromSso(Request $request)
    {
        $data = $request->input('data');
        if (!is_array($data)) {
            $data = $request->only([
                'token', 'nip', 'nama', 'email', 'username', 'nipbaru',
                'kodeorganisasi', 'kodeprovinsi', 'kodekabupaten', 'alamatkantor',
                'provinsi', 'kabupaten', 'golongan', 'jabatan', 'foto', 'eselon',
            ]);
        }

        if (empty($data['nip']) && empty($data['username']) && empty($data['email']) && empty($data['nama'])) {
            return response()->json(['success' => false, 'message' => 'Data login SSO tidak lengkap.'], 422);
        }

        $saved = self::saveSsoSession($request, $data);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'  => true,
                'message'  => 'Data login SSO berhasil disimpan ke session Laravel.',
                'redirect' => url('/dashboard'),
                'data'     => $saved,
            ]);
        }

        return $this->redirectAfterLogin();
    }

    /**
     * POST /sso/switch-role (auth)
     * Mode Uji Role khusus akun tester (Muhammad Rizal Karim 340058386 / Super Admin)
     * agar dapat menguji seluruh 8 role admin & 4 role agenda hanya dari satu akun SSO.
     */
    public function switchTestRole(Request $request)
    {
        $user = SsoAuth::user();
        abort_unless(\App\Support\SimpatiRoles::isTesterAccount($user), 403, 'Mode Uji Role hanya tersedia untuk akun Tester / Super Admin.');

        $role = trim((string) $request->input('role', ''));
        if ($role === '' || $role === 'reset') {
            $request->session()->forget('simpati_test_role');
            SsoAuth::clearCache();
            return redirect('/dashboard')->with('success', 'Mode Uji Role direset kembali ke hak akses asli akun Anda.');
        }

        if (!array_key_exists($role, \App\Support\SimpatiRoles::TEST_ROLES)) {
            return redirect('/dashboard')->with('error', 'Role uji yang dipilih tidak dikenal.');
        }

        $request->session()->put('simpati_test_role', $role);
        SsoAuth::clearCache();

        $label = \App\Support\SimpatiRoles::TEST_ROLES[$role];

        // Arahkan langsung ke halaman paling relevan untuk role yang diuji (tidak pernah mentok 403)
        $target = match ($role) {
            'sekretaris'    => route('time-schedule.index'),
            'admin_sdm'     => route('admin.pakaian.index'),
            'admin_pst'     => route('simpati.jadwal.index', ['grup' => 'pst']),
            'admin_ppid'    => route('simpati.jadwal.index', ['grup' => 'ppid']),
            'admin_satpam'  => route('simpati.jadwal.index', ['grup' => 'satpam']),
            'admin_cs'      => route('simpati.jadwal.index', ['grup' => 'cs']),
            'admin_ruangan', 'admin_zoom' => route('booking-ruangan.index'),
            default         => '/dashboard',
        };

        return redirect($target)->with('success', 'Mode Uji Role aktif: ' . $label);
    }

    public function logout(Request $request)
    {
        $ssoData = self::getSessionUser();
        if (is_array($ssoData) && !empty($ssoData['jti'])) {
            InternalSsoService::revokeToken((string) $ssoData['jti']);
        }

        $postLogout = trim((string) $request->query('post_logout_redirect_uri', ''));

        self::clearSsoSession($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($postLogout !== '' && InternalSsoService::isAllowedRedirectUri($postLogout)) {
            return redirect()->away($postLogout);
        }

        return redirect()->route('login')
            ->withCookie(\Illuminate\Support\Facades\Cookie::forget('PHPSESSID'))
            ->with('info', 'Anda telah berhasil keluar dari sesi SSO. Silakan masuk kembali dengan akun pegawai yang diinginkan.');
    }

    /**
     * =========================================================================
     * STATIC HELPERS — SIMPAN & AMBIL SESSION RETURN LOGIN SSO
     * =========================================================================
     */

    public static function saveSsoSession(Request $request, array $rawData, ?User $boundUser = null): array
    {
        $ssoData = self::normalizeSsoArray($rawData);

        if ($ssoData['token'] === '' || count(explode('.', $ssoData['token'])) !== 3) {
            $jwtBundle = InternalSsoService::issueJwt($ssoData);
            $ssoData['token']      = $jwtBundle['token'];
            $ssoData['jti']        = $jwtBundle['jti'];
            $ssoData['issued_at']  = $jwtBundle['issued_at'];
            $ssoData['expires_at'] = $jwtBundle['expires_at'];
        }

        $request->session()->put('sso_logged_in', true);
        if (!empty($ssoData['foto']) && !str_contains((string) $ssoData['foto'], '/sso/avatar/')) {
            $request->session()->put('sso_original_foto', (string) $ssoData['foto']);
        }
        $userObj = $boundUser ?: self::buildUserFromSession($ssoData);
        if (!empty($ssoData['foto']) && !str_contains((string) $ssoData['foto'], '/sso/avatar/')) {
            SsoAuth::rememberSsoPhoto($userObj, (string) $ssoData['foto']);
        }
        $customAvatar = SsoAuth::customAvatarUrl($userObj);
        if ($customAvatar !== null) {
            $ssoData['foto'] = $customAvatar;
            $userObj->setAttribute('sso_foto', $customAvatar);
        }
        $request->session()->put('sso_user', $ssoData);
        $request->session()->put('sso_token', $ssoData['token']);
        $request->session()->put('sso_jti', $ssoData['jti']);
        $request->session()->put('sso_nip', $ssoData['nip']);
        $request->session()->put('sso_nama', $ssoData['nama']);
        $request->session()->put('sso_email', $ssoData['email']);
        $request->session()->put('sso_username', $ssoData['username']);
        $request->session()->put('sso_nipbaru', $ssoData['nipbaru']);
        $request->session()->put('sso_jabatan', $ssoData['jabatan']);
        $request->session()->put('sso_golongan', $ssoData['golongan']);
        $request->session()->put('sso_kodeorganisasi', $ssoData['kodeorganisasi']);
        $request->session()->put('sso_foto', $ssoData['foto']);
        $request->session()->put('sso_provinsi', $ssoData['provinsi']);
        $request->session()->put('sso_kabupaten', $ssoData['kabupaten']);
        $request->session()->put('sso_provider', $ssoData['provider']);
        $request->session()->put('sso_login_at', now()->toDateTimeString());

        $request->session()->regenerate();
        SsoAuth::clearCache();

        Auth::setUser($userObj);

        return $ssoData;
    }

    public static function clearSsoSession(Request $request): void
    {
        SsoAuth::clearCache();
        $request->session()->forget([
            'sso_logged_in', 'sso_user', 'sso_token', 'sso_jti', 'sso_nip', 'sso_nama',
            'sso_email', 'sso_username', 'sso_nipbaru', 'sso_jabatan', 'sso_golongan',
            'sso_kodeorganisasi', 'sso_foto', 'sso_provinsi', 'sso_kabupaten',
            'sso_provider', 'sso_login_at', 'sso_oauth2state', 'simpati_test_role',
        ]);
    }

    public static function isLoggedIn(): bool
    {
        return session('sso_logged_in') === true && is_array(session('sso_user')) && !empty(session('sso_user'));
    }

    public static function getSessionUser(?string $key = null, $default = null)
    {
        $data = session('sso_user');
        if (!is_array($data)) {
            return $key === null ? null : $default;
        }
        if ($key === null) {
            return $data;
        }
        return $data[$key] ?? $default;
    }

    public static function normalizeSsoArray(array $raw): array
    {
        return [
            'token'          => (string) ($raw['token'] ?? ''),
            'jti'            => (string) ($raw['jti'] ?? ''),
            'user_id'        => isset($raw['user_id']) ? (int) $raw['user_id'] : null,
            'nip'            => (string) ($raw['nip'] ?? ($raw['niplama'] ?? '')),
            'nama'           => (string) ($raw['nama'] ?? ($raw['nama_lengkap'] ?? ($raw['name'] ?? ''))),
            'email'          => (string) ($raw['email'] ?? ''),
            'username'       => (string) ($raw['username'] ?? ($raw['preferred_username'] ?? '')),
            'nipbaru'        => (string) ($raw['nipbaru'] ?? ''),
            'kodeorganisasi' => (string) ($raw['kodeorganisasi'] ?? ($raw['organisasi'] ?? 'BPS Provinsi Sulawesi Tenggara')),
            'kodeprovinsi'   => (string) ($raw['kodeprovinsi'] ?? '74'),
            'kodekabupaten'  => (string) ($raw['kodekabupaten'] ?? '00'),
            'alamatkantor'   => (string) ($raw['alamatkantor'] ?? 'Jl. Boulevard No. 1 Kel. Mokoau, Kec. Kambu, Kendari, 93231'),
            'provinsi'       => (string) ($raw['provinsi'] ?? 'Sulawesi Tenggara'),
            'kabupaten'      => (string) ($raw['kabupaten'] ?? 'Prov. Sulawesi Tenggara'),
            'golongan'       => (string) ($raw['golongan'] ?? ''),
            'jabatan'        => (string) ($raw['jabatan'] ?? ''),
            'foto'           => (string) ($raw['foto'] ?? ($raw['url_foto'] ?? '')),
            'eselon'         => (string) ($raw['eselon'] ?? ''),
            'provider'       => (string) ($raw['provider'] ?? 'bps_sso'),
            'role_agenda'    => (string) ($raw['role_agenda'] ?? 'anggota'),
            'simpati_roles'  => is_array($raw['simpati_roles'] ?? null) ? $raw['simpati_roles'] : [],
            'issued_at'      => isset($raw['issued_at']) ? (int) $raw['issued_at'] : (isset($raw['iat']) ? (int) $raw['iat'] : time()),
            'expires_at'     => isset($raw['expires_at']) ? (int) $raw['expires_at'] : (isset($raw['exp']) ? (int) $raw['exp'] : (time() + InternalSsoService::DEFAULT_TTL_SECONDS)),
        ];
    }

    public static function buildUserFromSession(array $ssoData): User
    {
        $sso = self::normalizeSsoArray($ssoData);
        $matchedId = $sso['user_id'] ?: null;

        if (!$matchedId) {
            try {
                if (Schema::hasTable('users')) {
                    $q = DB::table('users')->select('id');
                    $hasCond = false;
                    if ($sso['nip'] !== '') {
                        $q->where('niplama', $sso['nip']);
                        $hasCond = true;
                    }
                    if ($sso['nipbaru'] !== '') {
                        $hasCond ? $q->orWhere('nipbaru', $sso['nipbaru']) : $q->where('nipbaru', $sso['nipbaru']);
                        $hasCond = true;
                    }
                    if ($sso['username'] !== '') {
                        $hasCond ? $q->orWhere('username', $sso['username']) : $q->where('username', $sso['username']);
                        $hasCond = true;
                    }
                    if ($sso['email'] !== '') {
                        $hasCond ? $q->orWhere('email', $sso['email']) : $q->where('email', $sso['email']);
                        $hasCond = true;
                    }
                    if ($hasCond) {
                        $row = $q->first();
                        if ($row) {
                            $matchedId = (int) $row->id;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Tetap jalan murni dari data return SSO walau tabel users tidak diakses
            }
        }

        $user = new User();
        $user->id           = $matchedId ?: (abs(crc32(($sso['nip'] ?: $sso['username']) ?: $sso['email'])) % 2000000000);
        $user->exists       = ($matchedId !== null);
        $user->nama_lengkap = $sso['nama'] ?: ($sso['username'] ?: 'Pegawai BPS');
        $user->username     = $sso['username'];
        $user->email        = $sso['email'];
        $user->niplama      = $sso['nip'];
        $user->nipbaru      = $sso['nipbaru'];

        $user->setAttribute('sso_data', $sso);
        $user->setAttribute('sso_token', $sso['token']);
        $user->setAttribute('sso_jabatan', $sso['jabatan']);
        $user->setAttribute('sso_golongan', $sso['golongan']);
        $user->setAttribute('sso_foto', $sso['foto']);
        $user->setAttribute('sso_provinsi', $sso['provinsi']);
        $user->setAttribute('sso_kabupaten', $sso['kabupaten']);
        $user->setAttribute('sso_kodeorganisasi', $sso['kodeorganisasi']);
        $user->setAttribute('sso_eselon', $sso['eselon']);
        $user->setAttribute('sso_alamatkantor', $sso['alamatkantor']);

        return $user;
    }

    protected function ensureActiveSsoSession(Request $request): ?array
    {
        if (SsoAuth::check()) {
            return SsoAuth::data();
        }
        return null;
    }

    protected function curlPost(string $url, array $data): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT        => 20,
        ]);
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err) {
            throw new \RuntimeException('cURL POST gagal: ' . $err);
        }
        return (string) $response;
    }

    protected function curlGet(string $url, array $headers = []): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 20,
        ]);
        $response = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err) {
            throw new \RuntimeException('cURL GET gagal: ' . $err);
        }
        return (string) $response;
    }

    protected function extractBearerToken(Request $request): string
    {
        $authHeader = (string) $request->header('Authorization', '');
        if (preg_match('/^\s*Bearer\s+(.+)\s*$/i', $authHeader, $m)) {
            return trim($m[1]);
        }
        return trim((string) $request->input('token', $request->query('token', '')));
    }

    protected function redirectWithAuthCode(array $ssoProfile, string $clientId, string $redirectUri, string $state = '')
    {
        $code = InternalSsoService::createAuthorizationCode($ssoProfile, $clientId, $redirectUri);
        $target = $this->appendQuery($redirectUri, array_filter([
            'code'  => $code,
            'state' => $state !== '' ? $state : null,
        ]));
        return redirect()->away($target);
    }

    protected function appendQuery(string $url, array $params): string
    {
        if (empty($params)) {
            return $url;
        }
        $sep = str_contains($url, '?') ? '&' : '?';
        return $url . $sep . http_build_query($params);
    }

    protected function authErrorResponse(Request $request, string $message, int $status = 422)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'error' => $message], $status);
        }
        return redirect()
            ->route('sso.internal', array_filter([
                'client_id'    => $request->input('client_id'),
                'redirect_uri' => $request->input('redirect_uri'),
                'state'        => $request->input('state'),
            ]))
            ->withInput($request->except('password'))
            ->with('error', $message);
    }

    protected function resolveIntendedUrl(): string
    {
        $intendedUrl = session()->get('url.intended');
        session()->forget('url.intended');

        $targetUrl = '/dashboard';
        if ($intendedUrl) {
            $path = trim((string) (parse_url($intendedUrl, PHP_URL_PATH) ?? ''), '/');
            if (!in_array($path, ['', 'login', 'actionlogin', 'logout', 'actionlogout', 'sso', 'sso/login', 'sso/internal', 'sso/callback', 'sso/handoff', 'sso/authorize'], true)) {
                $targetUrl = $intendedUrl;
            }
        }

        return $targetUrl;
    }

    protected function redirectAfterLogin()
    {
        return redirect($this->resolveIntendedUrl());
    }
}
