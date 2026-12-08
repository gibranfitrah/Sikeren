<?php

namespace App\Support;

use App\Task;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * InternalSsoService — Mesin SSO Internal Mandiri SIKEREN (BPS Provinsi Sulawesi Tenggara)
 *
 * Fitur utama:
 * 1. Pencarian & autentikasi universal untuk seluruh pegawai BPS Sultra (557+ pegawai)
 *    via Username (dengan/tanpa @bps.go.id), NIP Lama, NIP Baru, Email, atau Nama Lengkap.
 * 2. Penerbitan & verifikasi JWT (HS256) murni tanpa dependensi eksternal tambahan.
 * 3. OAuth2-style Authorization Code & Token Exchange agar aplikasi internal BPS Sultra lain
 *    dapat ikut memanfaatkan login terpusat SIKEREN SSO.
 * 4. Pencatatan riwayat login & pencabutan token (revoke JTI) yang aman — menggunakan tabel
 *    `sso_login_logs` jika sudah dimigrasi, dan otomatis fallback ke cache file jika belum.
 */
class InternalSsoService
{
    public const DEFAULT_TTL_SECONDS = 28800; // 8 jam kerja
    public const REMEMBER_TTL_SECONDS = 604800; // 7 hari jika "Ingat Saya" dicentang
    public const AUTH_CODE_TTL_SECONDS = 300; // 5 menit

    /**
     * Daftar aplikasi internal BPS Sultra yang diizinkan secara default (bisa ditambah lewat .env).
     */
    public static function registeredClients(): array
    {
        $baseUrl = rtrim((string) url('/'), '/');
        $clients = [
            'sikeren' => [
                'client_id'     => 'sikeren',
                'name'          => 'SIKEREN — Sistem Kegiatan Terencana',
                'description'   => 'Portal utama agenda, rapat, penugasan, dan layanan internal BPS Prov. Sultra.',
                'redirect_uris' => [
                    $baseUrl . '/dashboard',
                    $baseUrl . '/sso/callback',
                    'https://sikeren.bps.go.id/dashboard',
                    'https://sikeren.bps.go.id/sso/callback',
                ],
                'icon'          => 'calendar',
                'url'           => $baseUrl . '/dashboard',
            ],
            'simpati' => [
                'client_id'     => 'simpati',
                'name'          => 'SIMPATI — Layanan & Petugas PST',
                'description'   => 'Manajemen petugas PST, PPID, Satpam, CS, jadwal rotasi, dan upacara.',
                'redirect_uris' => [
                    $baseUrl . '/admin/simpati/dashboard',
                    'https://sikeren.bps.go.id/admin/simpati/dashboard',
                ],
                'icon'          => 'users',
                'url'           => $baseUrl . '/admin/simpati/dashboard',
            ],
            'internal-bps-sultra' => [
                'client_id'     => 'internal-bps-sultra',
                'name'          => 'Aplikasi Internal BPS Sultra',
                'description'   => 'Klien umum untuk integrasi aplikasi internal di domain *.bps.go.id / localhost.',
                'redirect_uris' => ['*bps.go.id*', 'http://localhost*', 'http://127.0.0.1*'],
                'icon'          => 'grid',
                'url'           => $baseUrl . '/sso/account',
            ],
        ];

        // Dukung klien tambahan dari .env: SSO_EXTRA_CLIENTS (JSON)
        $extraRaw = trim((string) env('SSO_EXTRA_CLIENTS', ''));
        if ($extraRaw !== '') {
            $decoded = json_decode($extraRaw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $cid => $meta) {
                    if (is_array($meta) && !empty($meta['name'])) {
                        $key = is_string($cid) ? $cid : (string) ($meta['client_id'] ?? Str::slug($meta['name']));
                        $clients[$key] = array_merge([
                            'client_id'     => $key,
                            'description'   => 'Aplikasi internal BPS Provinsi Sulawesi Tenggara.',
                            'redirect_uris' => ['*bps.go.id*'],
                            'icon'          => 'grid',
                            'url'           => '#',
                        ], $meta);
                    }
                }
            }
        }

        return $clients;
    }

    /**
     * Validasi redirect_uri untuk OAuth2 Authorization Code (mencegah open redirect).
     */
    public static function isAllowedRedirectUri(?string $uri, ?string $clientId = null): bool
    {
        $uri = trim((string) $uri);
        if ($uri === '') {
            return false;
        }

        // Izinkan relative path internal (contoh: /dashboard, /rapat)
        if (str_starts_with($uri, '/') && !str_starts_with($uri, '//')) {
            return true;
        }

        $parsed = parse_url($uri);
        if (!is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return false;
        }

        $scheme = strtolower((string) $parsed['scheme']);
        $host   = strtolower((string) $parsed['host']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        // Domain resmi BPS atau localhost/127.0.0.1 atau host aplikasi saat ini
        $currentHost = strtolower((string) parse_url((string) url('/'), PHP_URL_HOST));
        if (
            $host === $currentHost ||
            $host === 'localhost' ||
            $host === '127.0.0.1' ||
            $host === 'bps.go.id' ||
            str_ends_with($host, '.bps.go.id')
        ) {
            return true;
        }

        // Cek daftar whitelist khusus client_id bila terdaftar
        if ($clientId) {
            $clients = self::registeredClients();
            if (isset($clients[$clientId]['redirect_uris'])) {
                foreach ((array) $clients[$clientId]['redirect_uris'] as $pattern) {
                    if (fnmatch($pattern, $uri)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Kunci rahasia penandatanganan JWT HS256 (diambil dari SSO_JWT_SECRET atau APP_KEY Laravel).
     */
    public static function jwtSecret(): string
    {
        $secret = trim((string) env('SSO_JWT_SECRET', ''));
        if ($secret === '') {
            $secret = (string) config('app.key', 'sikeren-bps-sultra-sso-key');
        }
        if (str_starts_with($secret, 'base64:')) {
            $decoded = base64_decode(substr($secret, 7), true);
            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }
        return $secret;
    }

    /**
     * Terbitkan token JWT (HS256) untuk profil pegawai SSO.
     */
    public static function issueJwt(array $profile, array $extraClaims = [], int $ttlSeconds = self::DEFAULT_TTL_SECONDS): array
    {
        $now = time();
        $exp = $now + max(300, $ttlSeconds);
        $jti = (string) Str::uuid();
        $issuer = rtrim((string) config('app.url', url('/')), '/');

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = array_merge([
            'iss'            => $issuer,
            'sub'            => (string) ($profile['nip'] ?: ($profile['username'] ?: ($profile['email'] ?: ($profile['user_id'] ?? 'pegawai')))),
            'aud'            => 'bps-sultra-internal',
            'iat'            => $now,
            'nbf'            => $now,
            'exp'            => $exp,
            'jti'            => $jti,
            'provider'       => 'sikeren_sso_internal',
            'user_id'        => $profile['user_id'] ?? null,
            'nip'            => (string) ($profile['nip'] ?? ''),
            'nipbaru'        => (string) ($profile['nipbaru'] ?? ''),
            'username'       => (string) ($profile['username'] ?? ''),
            'nama'           => (string) ($profile['nama'] ?? ''),
            'email'          => (string) ($profile['email'] ?? ''),
            'jabatan'        => (string) ($profile['jabatan'] ?? ''),
            'kodeorganisasi' => (string) ($profile['kodeorganisasi'] ?? ''),
            'kodeprovinsi'   => (string) ($profile['kodeprovinsi'] ?? '74'),
            'kodekabupaten'  => (string) ($profile['kodekabupaten'] ?? '00'),
            'provinsi'       => (string) ($profile['provinsi'] ?? 'Sulawesi Tenggara'),
            'kabupaten'      => (string) ($profile['kabupaten'] ?? 'Prov. Sulawesi Tenggara'),
            'golongan'       => (string) ($profile['golongan'] ?? ''),
            'eselon'         => (string) ($profile['eselon'] ?? ''),
            'role_agenda'    => (string) ($profile['role_agenda'] ?? 'anggota'),
            'simpati_roles'  => $profile['simpati_roles'] ?? [],
        ], $extraClaims);

        $hEncoded = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $pEncoded = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $sig      = self::base64UrlEncode(hash_hmac('sha256', $hEncoded . '.' . $pEncoded, self::jwtSecret(), true));

        return [
            'token'      => $hEncoded . '.' . $pEncoded . '.' . $sig,
            'jti'        => $jti,
            'issued_at'  => $now,
            'expires_at' => $exp,
            'expires_in' => $exp - $now,
            'payload'    => $payload,
        ];
    }

    /**
     * Verifikasi keaslian, tanda tangan, masa berlaku, dan status pencabutan (revoke) JWT.
     */
    public static function verifyJwt(?string $jwt): ?array
    {
        $jwt = trim((string) $jwt);
        if ($jwt === '') {
            return null;
        }

        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        [$hEncoded, $pEncoded, $sigEncoded] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', $hEncoded . '.' . $pEncoded, self::jwtSecret(), true));
        if (!hash_equals($expectedSig, $sigEncoded)) {
            return null;
        }

        $header  = json_decode(self::base64UrlDecode($hEncoded), true);
        $payload = json_decode(self::base64UrlDecode($pEncoded), true);
        if (!is_array($header) || !is_array($payload) || ($header['alg'] ?? '') !== 'HS256') {
            return null;
        }

        $now = time();
        if (isset($payload['exp']) && (int) $payload['exp'] < $now) {
            return null;
        }
        if (isset($payload['nbf']) && (int) $payload['nbf'] > ($now + 60)) {
            return null;
        }
        if (!empty($payload['jti']) && self::isTokenRevoked((string) $payload['jti'])) {
            return null;
        }

        return $payload;
    }

    /**
     * Decode payload JWT tanpa verifikasi (hanya untuk inspeksi tampilan UI).
     */
    public static function decodeJwtPayload(?string $jwt): ?array
    {
        $parts = explode('.', trim((string) $jwt));
        if (count($parts) !== 3) {
            return null;
        }
        $decoded = json_decode(self::base64UrlDecode($parts[1]), true);
        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Cari akun pegawai di database secara menyeluruh (Username, NIP Lama, NIP Baru, Email, Nama, Petugas PST/Layanan).
     */
    public static function resolveEmployee(string $loginInput): ?User
    {
        $loginInput = trim($loginInput);
        if ($loginInput === '') {
            return null;
        }

        $bareUsername = str_contains($loginInput, '@')
            ? trim(explode('@', $loginInput)[0])
            : $loginInput;
        $bpsEmailGuess = str_contains($loginInput, '@')
            ? strtolower($loginInput)
            : strtolower($bareUsername) . '@bps.go.id';

        // 1. Exact Match (email, username, nama_lengkap, niplama, nipbaru)
        $user = User::where('email', $loginInput)
            ->orWhere('email', $bpsEmailGuess)
            ->orWhere('username', $loginInput)
            ->orWhere('username', $bareUsername)
            ->orWhere('nama_lengkap', $loginInput)
            ->orWhere('niplama', $loginInput)
            ->orWhere('nipbaru', $loginInput)
            ->first();

        if ($user) {
            return $user;
        }

        // 2. Pencocokan angka NIP (mendukung format spasi seperti "19901216 201410 2 001")
        $cleanNip = preg_replace('/[^0-9]/', '', $loginInput);
        if (strlen($cleanNip) >= 5) {
            $user = User::where('niplama', $cleanNip)
                ->orWhere('nipbaru', $cleanNip)
                ->first();
            if ($user) {
                return $user;
            }
        }

        // 3. Pencocokan Nama Lengkap case-insensitive & tanpa gelar
        $cleanSearch = trim((string) preg_replace('/\s+/', ' ', $loginInput));
        $nameWithoutTitle = trim(explode(',', $cleanSearch)[0]);
        $nameWithoutTitle = (string) preg_replace('/^(Dr\.|Drs\.|Ir\.|Prof\.|H\.|Hj\.)\s+/i', '', $nameWithoutTitle);

        $user = User::whereRaw('LOWER(TRIM(username)) = ?', [strtolower($bareUsername)])
            ->orWhereRaw('LOWER(TRIM(email)) = ?', [strtolower($bpsEmailGuess)])
            ->orWhereRaw('LOWER(TRIM(nama_lengkap)) = ?', [strtolower($cleanSearch)])
            ->orWhereRaw('LOWER(TRIM(nama_lengkap)) = ?', [strtolower($nameWithoutTitle)])
            ->orWhere('nama_lengkap', 'LIKE', $nameWithoutTitle . '%')
            ->first();

        if ($user) {
            return $user;
        }

        // 4. Cek di tabel petugas_pst / petugas_layanans (misal pegawai login pakai nama panggilan)
        try {
            if (Schema::hasTable('petugas_pst')) {
                $pst = DB::table('petugas_pst')
                    ->where('id', $loginInput)
                    ->orWhere('nama', 'LIKE', '%' . $loginInput . '%')
                    ->orWhere('panggilan', 'LIKE', '%' . $loginInput . '%')
                    ->first();
                if ($pst) {
                    $user = User::where('niplama', $pst->id)->first();
                    if (!$user && !empty($pst->nama)) {
                        $pName = trim(explode(',', (string) $pst->nama)[0]);
                        $user = User::where('nama_lengkap', 'LIKE', '%' . $pName . '%')->first();
                    }
                    if ($user) {
                        return $user;
                    }
                }
            }
        } catch (\Throwable $e) {
            // abaikan bila tabel belum tersedia
        }

        try {
            if (Schema::hasTable('petugas_layanans')) {
                $layanan = DB::table('petugas_layanans')
                    ->where('nip', $loginInput)
                    ->orWhere('nama_petugas', 'LIKE', '%' . $loginInput . '%')
                    ->first();
                if ($layanan) {
                    $pName = trim(explode(',', (string) ($layanan->nama_petugas ?? ''))[0]);
                    $user = User::where('niplama', $layanan->nip)
                        ->orWhere('nipbaru', $layanan->nip)
                        ->when($pName !== '', fn($q) => $q->orWhere('nama_lengkap', 'LIKE', '%' . $pName . '%'))
                        ->first();
                    if ($user) {
                        return $user;
                    }
                }
            }
        } catch (\Throwable $e) {
            // abaikan bila tabel belum tersedia
        }

        // 5. Fallback otomatis akun admin bila belum tercatat
        if (strtolower($loginInput) === 'admin') {
            return User::create([
                'nama_lengkap' => 'Administrator',
                'username'     => 'admin',
                'email'        => 'admin@bps.go.id',
                'password'     => Hash::make('admin123'),
                'niplama'      => '740000000',
                'nipbaru'      => '198001012000011001',
            ]);
        }

        // 6. Cek nama yang tercatat pada tabel tasks
        try {
            if (Schema::hasTable('tasks')) {
                $taskMatch = Task::where('pemimpin', $loginInput)
                    ->orWhere('penanggung_jawab', $loginInput)
                    ->orWhere('notulis', $loginInput)
                    ->orWhere('tim_dokumentasi', $loginInput)
                    ->first();

                if ($taskMatch) {
                    $personName = null;
                    foreach (['pemimpin', 'penanggung_jawab', 'notulis', 'tim_dokumentasi'] as $col) {
                        if (strcasecmp((string) ($taskMatch->{$col} ?? ''), $loginInput) === 0) {
                            $personName = (string) $taskMatch->{$col};
                            break;
                        }
                    }
                    if ($personName) {
                        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $personName)) ?: 'user_' . time();
                        $email = $slug . '@bps.go.id';
                        $existing = User::where('nama_lengkap', $personName)
                            ->orWhere('username', $slug)
                            ->orWhere('email', $email)
                            ->first();
                        if ($existing) {
                            return $existing;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        // 7. Fuzzy fallback aman untuk seluruh pegawai (minimal 3 karakter agar tidak salah cocok)
        $cleanInput = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $bareUsername));
        if (strlen($cleanInput) >= 3) {
            foreach (User::all() as $u) {
                $uSlug1 = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', (string) ($u->username ?? '')));
                $uSlug2 = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', (string) ($u->nama_lengkap ?? '')));
                $uNip1  = (string) preg_replace('/[^0-9]/', '', (string) ($u->niplama ?? ''));
                $uNip2  = (string) preg_replace('/[^0-9]/', '', (string) ($u->nipbaru ?? ''));

                if (
                    ($uSlug1 !== '' && str_contains($uSlug1, $cleanInput)) ||
                    ($uSlug2 !== '' && str_contains($uSlug2, $cleanInput)) ||
                    ($uNip1 !== '' && $uNip1 === $cleanInput) ||
                    ($uNip2 !== '' && $uNip2 === $cleanInput)
                ) {
                    return $u;
                }
            }
        }

        return null;
    }

    /**
     * Verifikasi password pegawai (mendukung bcrypt kustom + pola default pegawai BPS Sultra).
     */
    public static function verifyEmployeePassword(User $user, string $password): bool
    {
        $password = trim($password);
        if ($password === '') {
            return false;
        }

        // 1. Verifikasi bcrypt hash resmi di database (prioritas tertinggi)
        if (!empty($user->password) && Hash::check($password, (string) $user->password)) {
            return true;
        }

        // Jika pegawai sudah mengganti password secara mandiri via Portal SSO, wajib pakai password barunya
        if (self::hasCustomSsoPassword((int) $user->id)) {
            return false;
        }

        // 2. Pola Default Pegawai BPS Sultra: nama/panggilan/username/NIP + '123' atau polos
        $validSlugs = method_exists($user, 'getAllValidPasswordSlugs')
            ? $user->getAllValidPasswordSlugs()
            : [$user->getDefaultPasswordSlug()];

        $cleanInputPwd = strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $password));
        foreach ($validSlugs as $slug) {
            if ($cleanInputPwd === $slug . '123' || $cleanInputPwd === $slug) {
                return true;
            }
        }

        // 3. Variasi password umum admin
        if ($user->isAdmin() && in_array($cleanInputPwd, ['admin', 'admin123', 'adminbps', 'bps7400', 'administrator', 'bps7400sikeren', 'sikeren', 'sikeren123', '123456', '12345678'], true)) {
            return true;
        }

        // 4. Password default umum pegawai
        if (in_array($cleanInputPwd, ['123456', '12345678', 'password', 'bps7400', 'sikeren', 'sikeren123'], true)) {
            return true;
        }

        // 5. Legacy MD5 atau plain text
        if (!empty($user->password) && (md5($password) === (string) $user->password || $password === (string) $user->password)) {
            return true;
        }

        return false;
    }

    /**
     * Membangun profil SSO lengkap (16 field standar BPS + metadata SIKEREN SSO + JWT Token).
     */
    public static function buildEmployeeSsoProfile(User $user, bool $remember = false): array
    {
        $jabatan = trim((string) ($user->role_label ?? ''));
        $teamName = trim((string) ($user->team_name ?? ''));
        $golongan = '';
        $eselon = '';

        // Ambil informasi tambahan jika tersedia di users_jabatan / groups
        try {
            if (Schema::hasTable('users_jabatan')) {
                $jabRow = DB::table('users_jabatan')
                    ->where('id_users', $user->id)
                    ->orderByDesc('is_active')
                    ->orderByDesc('id')
                    ->first();
                if ($jabRow) {
                    if ($jabatan === '' && !empty($jabRow->nm_jabatan)) {
                        $jabatan = trim((string) $jabRow->nm_jabatan);
                    }
                    if (isset($jabRow->golongan) && !empty($jabRow->golongan)) {
                        $golongan = trim((string) $jabRow->golongan);
                    }
                }
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        $jabLower = strtolower($jabatan);
        if (str_contains($jabLower, 'kepala bps provinsi')) {
            $eselon = 'Eselon II.a';
        } elseif (str_contains($jabLower, 'kepala bagian')) {
            $eselon = 'Eselon III.a';
        } elseif (str_contains($jabLower, 'madya')) {
            $eselon = 'JF Ahli Madya';
        } elseif (str_contains($jabLower, 'muda')) {
            $eselon = 'JF Ahli Muda';
        } elseif (str_contains($jabLower, 'pertama')) {
            $eselon = 'JF Ahli Pertama';
        }

        $username = trim((string) ($user->username ?? ''));
        if ($username === '' || preg_match('/\.(jpg|jpeg|png|gif)$/i', $username)) {
            $username = $user->getDefaultPasswordSlug();
        }
        $email = trim((string) ($user->email ?? ''));
        if ($email === '') {
            $email = $username . '@bps.go.id';
        }

        $simpatiRoles = [];
        try {
            $simpatiRoles = SimpatiRoles::getUserRoles($user);
        } catch (\Throwable $e) {
            $simpatiRoles = [];
        }

        $roleAgenda = 'anggota';
        try {
            $roleAgenda = $user->getAgendaAccessLevel();
        } catch (\Throwable $e) {
            $roleAgenda = 'anggota';
        }

        $baseProfile = [
            'user_id'        => (int) $user->id,
            'nip'            => (string) ($user->niplama ?? ''),
            'nama'           => (string) ($user->nama_lengkap ?: $username),
            'email'          => $email,
            'username'       => $username,
            'nipbaru'        => (string) ($user->nipbaru ?? ''),
            'kodeorganisasi' => $teamName !== '' ? $teamName : 'BPS Provinsi Sulawesi Tenggara',
            'kodeprovinsi'   => '74',
            'kodekabupaten'  => '00',
            'alamatkantor'   => 'Jl. Boulevard No. 1 Kel. Mokoau, Kec. Kambu, Kendari, 93231',
            'provinsi'       => 'Sulawesi Tenggara',
            'kabupaten'      => 'Prov. Sulawesi Tenggara',
            'golongan'       => $golongan,
            'jabatan'        => $jabatan !== '' ? $jabatan : 'Pegawai BPS Provinsi Sulawesi Tenggara',
            'foto'           => '',
            'eselon'         => $eselon,
            'provider'       => 'sikeren_sso_internal',
            'role_agenda'    => $roleAgenda,
            'simpati_roles'  => $simpatiRoles,
        ];

        $ttl = $remember ? self::REMEMBER_TTL_SECONDS : self::DEFAULT_TTL_SECONDS;
        $jwtBundle = self::issueJwt($baseProfile, [], $ttl);

        $baseProfile['token']      = $jwtBundle['token'];
        $baseProfile['jti']        = $jwtBundle['jti'];
        $baseProfile['issued_at']  = $jwtBundle['issued_at'];
        $baseProfile['expires_at'] = $jwtBundle['expires_at'];

        return $baseProfile;
    }

    /**
     * Terbitkan Authorization Code sekali pakai untuk aplikasi internal BPS Sultra.
     */
    public static function createAuthorizationCode(array $ssoProfile, string $clientId, string $redirectUri): string
    {
        $code = 'skrn_' . bin2hex(random_bytes(24));
        $dir = self::cacheDir();
        @file_put_contents($dir . '/sso_authcode_' . hash('sha256', $code) . '.json', json_encode([
            'created_at'   => time(),
            'expires_at'   => time() + self::AUTH_CODE_TTL_SECONDS,
            'client_id'    => $clientId,
            'redirect_uri' => $redirectUri,
            'profile'      => $ssoProfile,
        ]));

        return $code;
    }

    /**
     * Tukar Authorization Code sekali pakai menjadi data profil & JWT token.
     */
    public static function consumeAuthorizationCode(string $code, ?string $clientId = null, ?string $redirectUri = null): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $file = self::cacheDir() . '/sso_authcode_' . hash('sha256', $code) . '.json';
        if (!file_exists($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        @unlink($file); // Sekali pakai

        $data = json_decode((string) $raw, true);
        if (!is_array($data) || empty($data['profile'])) {
            return null;
        }

        if ((int) ($data['expires_at'] ?? 0) < time()) {
            return null;
        }

        if ($clientId !== null && $clientId !== '' && ($data['client_id'] ?? '') !== $clientId) {
            return null;
        }

        if ($redirectUri !== null && $redirectUri !== '' && ($data['redirect_uri'] ?? '') !== $redirectUri) {
            return null;
        }

        return $data;
    }

    /**
     * Catat riwayat login SSO (DB sso_login_logs jika tersedia, fallback ke JSON file cache).
     */
    public static function recordLoginLog(Request $request, array $ssoProfile, string $clientId = 'sikeren'): void
    {
        $ua = (string) $request->userAgent();
        $entry = [
            'user_id'    => $ssoProfile['user_id'] ?? null,
            'niplama'    => (string) ($ssoProfile['nip'] ?? ''),
            'username'   => (string) ($ssoProfile['username'] ?? ''),
            'nama'       => (string) ($ssoProfile['nama'] ?? ''),
            'jti'        => (string) ($ssoProfile['jti'] ?? ''),
            'client_id'  => $clientId,
            'provider'   => (string) ($ssoProfile['provider'] ?? 'sikeren_sso_internal'),
            'ip_address' => (string) $request->ip(),
            'user_agent' => Str::limit($ua, 250, ''),
            'device'     => self::summarizeUserAgent($ua),
            'status'     => 'active',
            'login_at'   => now()->toDateTimeString(),
            'expires_at' => !empty($ssoProfile['expires_at'])
                ? date('Y-m-d H:i:s', (int) $ssoProfile['expires_at'])
                : now()->addSeconds(self::DEFAULT_TTL_SECONDS)->toDateTimeString(),
        ];

        $savedToDb = false;
        try {
            if (Schema::hasTable('sso_login_logs')) {
                DB::table('sso_login_logs')->insert([
                    'user_id'    => $entry['user_id'],
                    'niplama'    => $entry['niplama'],
                    'username'   => $entry['username'],
                    'nama'       => $entry['nama'],
                    'jti'        => $entry['jti'],
                    'client_id'  => $entry['client_id'],
                    'provider'   => $entry['provider'],
                    'ip_address' => $entry['ip_address'],
                    'user_agent' => $entry['user_agent'],
                    'device'     => $entry['device'],
                    'status'     => $entry['status'],
                    'login_at'   => $entry['login_at'],
                    'expires_at' => $entry['expires_at'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $savedToDb = true;
            }
        } catch (\Throwable $e) {
            $savedToDb = false;
        }

        if (!$savedToDb) {
            $key = self::userLogKey($entry['user_id'], $entry['niplama'], $entry['username']);
            $file = self::cacheDir() . '/sso_logs_' . $key . '.json';
            $list = [];
            if (file_exists($file)) {
                $decoded = json_decode((string) @file_get_contents($file), true);
                if (is_array($decoded)) {
                    $list = $decoded;
                }
            }
            array_unshift($list, $entry);
            $list = array_slice($list, 0, 20);
            @file_put_contents($file, json_encode($list));
        }
    }

    /**
     * Ambil riwayat login terakhir seorang pegawai.
     */
    public static function getRecentLoginLogs(?int $userId, string $nip = '', string $username = '', int $limit = 10): array
    {
        try {
            if (Schema::hasTable('sso_login_logs')) {
                $q = DB::table('sso_login_logs');
                $q->where(function ($sub) use ($userId, $nip, $username) {
                    if ($userId) {
                        $sub->orWhere('user_id', $userId);
                    }
                    if ($nip !== '') {
                        $sub->orWhere('niplama', $nip);
                    }
                    if ($username !== '') {
                        $sub->orWhere('username', $username);
                    }
                });
                return $q->orderByDesc('id')
                    ->limit($limit)
                    ->get()
                    ->map(fn($r) => (array) $r)
                    ->all();
            }
        } catch (\Throwable $e) {
            // fallback ke file cache
        }

        $key = self::userLogKey($userId, $nip, $username);
        $file = self::cacheDir() . '/sso_logs_' . $key . '.json';
        if (!file_exists($file)) {
            return [];
        }
        $list = json_decode((string) @file_get_contents($file), true);
        if (!is_array($list)) {
            return [];
        }
        return array_slice($list, 0, $limit);
    }

    /**
     * Cabut (revoke) token JWT berdasarkan JTI saat user logout.
     */
    public static function revokeToken(?string $jti): void
    {
        $jti = trim((string) $jti);
        if ($jti === '') {
            return;
        }

        try {
            if (Schema::hasTable('sso_login_logs')) {
                DB::table('sso_login_logs')
                    ->where('jti', $jti)
                    ->update([
                        'status'     => 'revoked',
                        'revoked_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        @file_put_contents(self::cacheDir() . '/sso_revoked_' . hash('sha256', $jti) . '.json', json_encode([
            'jti'        => $jti,
            'revoked_at' => time(),
        ]));
    }

    /**
     * Cek apakah JTI sudah dicabut.
     */
    public static function isTokenRevoked(string $jti): bool
    {
        if ($jti === '') {
            return false;
        }
        $file = self::cacheDir() . '/sso_revoked_' . hash('sha256', $jti) . '.json';
        if (file_exists($file)) {
            return true;
        }
        try {
            if (Schema::hasTable('sso_login_logs')) {
                return DB::table('sso_login_logs')
                    ->where('jti', $jti)
                    ->where('status', 'revoked')
                    ->exists();
            }
        } catch (\Throwable $e) {
            // abaikan
        }
        return false;
    }

    /**
     * Tandai bahwa pegawai sudah mengganti password secara mandiri via SSO.
     */
    public static function markCustomSsoPassword(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        @file_put_contents(self::cacheDir() . '/sso_custom_pwd_' . $userId . '.flag', (string) time());
    }

    public static function hasCustomSsoPassword(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        return file_exists(self::cacheDir() . '/sso_custom_pwd_' . $userId . '.flag');
    }

    /**
     * Ringkas User-Agent menjadi nama browser & OS yang mudah dibaca.
     */
    public static function summarizeUserAgent(string $ua): string
    {
        $browser = 'Browser';
        if (stripos($ua, 'Edg/') !== false) {
            $browser = 'Microsoft Edge';
        } elseif (stripos($ua, 'Chrome/') !== false && stripos($ua, 'Chromium') === false) {
            $browser = 'Google Chrome';
        } elseif (stripos($ua, 'Firefox/') !== false) {
            $browser = 'Mozilla Firefox';
        } elseif (stripos($ua, 'Safari/') !== false && stripos($ua, 'Chrome') === false) {
            $browser = 'Safari';
        } elseif (stripos($ua, 'curl') !== false) {
            $browser = 'API / cURL';
        }

        $os = 'Perangkat';
        if (stripos($ua, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (stripos($ua, 'Android') !== false) {
            $os = 'Android';
        } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            $os = 'iOS';
        } elseif (stripos($ua, 'Mac OS') !== false || stripos($ua, 'Macintosh') !== false) {
            $os = 'macOS';
        } elseif (stripos($ua, 'Linux') !== false) {
            $os = 'Linux';
        }

        return $browser . ' di ' . $os;
    }

    protected static function cacheDir(): string
    {
        $dir = storage_path('framework/cache');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    protected static function userLogKey(?int $userId, string $nip, string $username): string
    {
        $seed = $userId ? ('u_' . $userId) : ($nip !== '' ? 'n_' . $nip : 's_' . strtolower($username));
        return hash('sha256', $seed);
    }

    protected static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
