<?php

namespace App\Support;

use App\Http\Controllers\SsoController;
use App\User;
use Illuminate\Support\Facades\Auth;

/**
 * SsoAuth — Pusat Akses Data User Berbasis Informasi Return Login SSO (Session Laravel)
 *
 * Menggantikan ketergantungan langsung pada Auth::user() (tabel `users`) di seluruh
 * Controller & View agar seluruh modul SIKEREN langsung memanfaatkan data array hasil
 * return login SSO yang tersimpan di Session Laravel (`session('sso_user')`),
 * setara dengan `$this->session->userdata(...)` pada CodeIgniter.
 *
 * Contoh penggunaan di Controller / View:
 *   SsoAuth::check()             -> bool (apakah sesi SSO aktif)
 *   SsoAuth::data()              -> array lengkap 16+ field return login SSO
 *   SsoAuth::data('nama')        -> nama pegawai dari return SSO
 *   SsoAuth::data('nip')         -> NIP lama dari return SSO
 *   SsoAuth::user()              -> objek App\User ter-hydrate langsung dari array return SSO
 *   SsoAuth::id()                -> ID internal user (cocok dengan DB bila ada, atau ID deterministik SSO)
 */
class SsoAuth
{
    /** Cache per-request agar SsoAuth::user() tidak berulang kali query DB */
    protected static ?User $cachedUser = null;
    protected static ?string $cachedHash = null;

    /**
     * Cek apakah user sudah login via sesi SSO (atau sesi Auth yang kompatibel).
     */
    public static function check(): bool
    {
        if (SsoController::isLoggedIn()) {
            return true;
        }

        // Kompatibilitas bila sesi Auth Laravel sudah aktif sebelum session sso_user terisi
        if (Auth::check()) {
            $authUser = Auth::user();
            if ($authUser instanceof User) {
                $profile = InternalSsoService::buildEmployeeSsoProfile($authUser, false);
                session()->put('sso_logged_in', true);
                session()->put('sso_user', $profile);
                session()->put('sso_token', $profile['token']);
                session()->put('sso_nip', $profile['nip']);
                session()->put('sso_nama', $profile['nama']);
                session()->put('sso_email', $profile['email']);
                session()->put('sso_username', $profile['username']);
                session()->put('sso_nipbaru', $profile['nipbaru']);
                session()->put('sso_jabatan', $profile['jabatan']);
                session()->put('sso_foto', $profile['foto']);
                return true;
            }
        }

        return false;
    }

    /**
     * Ambil seluruh array hasil return login SSO dari Session Laravel, atau 1 field tertentu.
     */
    public static function data(?string $key = null, $default = null)
    {
        if (!SsoController::isLoggedIn() && Auth::check()) {
            self::check();
        }

        $sso = session('sso_user');
        if (!is_array($sso) || empty($sso)) {
            return $key === null ? [] : $default;
        }

        if ($key === null) {
            return $sso;
        }

        return $sso[$key] ?? $default;
    }

    /**
     * Ambil objek App\User yang dibangun langsung dari array hasil return login SSO (`session('sso_user')`).
     */
    public static function user(): ?User
    {
        if (!self::check()) {
            return null;
        }

        $sso = session('sso_user');
        if (!is_array($sso) || empty($sso)) {
            return Auth::user();
        }

        $hash = md5(json_encode([
            $sso['user_id'] ?? null,
            $sso['nip'] ?? '',
            $sso['nipbaru'] ?? '',
            $sso['username'] ?? '',
            $sso['email'] ?? '',
            $sso['nama'] ?? '',
            $sso['jabatan'] ?? '',
            $sso['foto'] ?? '',
        ]));

        if (self::$cachedUser !== null && self::$cachedHash === $hash) {
            return self::$cachedUser;
        }

        $hydrated = SsoController::buildUserFromSession($sso);
        self::$cachedUser = $hydrated;
        self::$cachedHash = $hash;

        return $hydrated;
    }

    /**
     * Reset cache in-memory (dipanggil saat login/logout).
     */
    public static function clearCache(): void
    {
        self::$cachedUser = null;
        self::$cachedHash = null;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u->id : null;
    }

    public static function nip(): string
    {
        return (string) self::data('nip', '');
    }

    public static function nipbaru(): string
    {
        return (string) self::data('nipbaru', '');
    }

    public static function nama(): string
    {
        return (string) self::data('nama', '');
    }

    public static function username(): string
    {
        return (string) self::data('username', '');
    }

    public static function email(): string
    {
        return (string) self::data('email', '');
    }

    public static function jabatan(): string
    {
        return (string) self::data('jabatan', '');
    }

    public static function organisasi(): string
    {
        return (string) self::data('kodeorganisasi', '');
    }

    public static function foto(): string
    {
        return (string) self::data('foto', '');
    }

    /**
     * Cek apakah $user yang diminta benar-benar sama dengan pengguna yang sedang login di sesi saat ini.
     * Penting agar foto sesi (misal foto admin yang login) TIDAK pernah terbaca sebagai foto pegawai lain.
     */
    public static function isSameAsSessionUser(?User $user): bool
    {
        if (!$user) {
            return true;
        }
        $sess = self::data();
        if (empty($sess)) {
            return false;
        }

        $sUid = (int) ($sess['user_id'] ?? 0);
        if ($sUid > 0 && !empty($user->id) && (int) $user->id === $sUid) {
            return true;
        }
        $sNip = trim((string) ($sess['nip'] ?? ''));
        $uNip = trim((string) ($user->niplama ?? ''));
        if ($sNip !== '' && $sNip !== '-' && $uNip !== '' && $uNip !== '-' && $sNip === $uNip) {
            return true;
        }
        $sNipBaru = trim((string) ($sess['nipbaru'] ?? ''));
        $uNipBaru = trim((string) ($user->nipbaru ?? ''));
        if ($sNipBaru !== '' && $sNipBaru !== '-' && $uNipBaru !== '' && $uNipBaru !== '-' && $sNipBaru === $uNipBaru) {
            return true;
        }
        $sUser = strtolower(trim((string) ($sess['username'] ?? '')));
        $uUser = strtolower(trim((string) ($user->username ?? '')));
        if ($sUser !== '' && $uUser !== '' && $sUser === $uUser) {
            return true;
        }
        $sEmail = strtolower(trim((string) ($sess['email'] ?? '')));
        $uEmail = strtolower(trim((string) ($user->email ?? '')));
        if ($sEmail !== '' && $uEmail !== '' && $sEmail === $uEmail) {
            return true;
        }
        return false;
    }

    /**
     * Kunci file unik per pegawai (berdasarkan NIP lama, NIP baru, username, atau ID user) untuk foto profil kustom.
     */
    public static function avatarKey(?User $user = null): string
    {
        $explicit = $user !== null;
        $u = $user ?: self::user();

        $nip = trim((string) ($u->niplama ?? ($explicit ? '' : self::data('nip', ''))));
        $nipClean = preg_replace('/[^a-zA-Z0-9]/', '', $nip);
        if ($nipClean !== '' && strlen($nipClean) >= 5) {
            return 'nip_' . strtolower($nipClean);
        }

        $nipBaru = trim((string) ($u->nipbaru ?? ($explicit ? '' : self::data('nipbaru', ''))));
        $nipBaruClean = preg_replace('/[^a-zA-Z0-9]/', '', $nipBaru);
        if ($nipBaruClean !== '' && strlen($nipBaruClean) >= 5) {
            return 'nip_' . strtolower($nipBaruClean);
        }

        $username = trim((string) ($u->username ?? ($explicit ? '' : self::data('username', ''))));
        $userClean = preg_replace('/[^a-zA-Z0-9_]/', '', $username);
        if ($userClean !== '') {
            return 'usr_' . strtolower($userClean);
        }

        $uid = $u ? (int) $u->id : ($explicit ? 0 : (int) self::data('user_id', 0));
        return 'id_' . max(1, $uid);
    }

    /**
     * Direktori penyimpanan foto profil kustom (storage/app/avatars — aman di semua struktur cPanel).
     */
    public static function avatarDir(): string
    {
        $dir = storage_path('app/avatars');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * Simpan cache URL foto resmi SSO per pegawai agar foto masing-masing pegawai dapat tampil di Kartu QR.
     */
    public static function rememberSsoPhoto(?User $user, ?string $fotoUrl): void
    {
        $clean = trim((string) $fotoUrl);
        if (!$user || $clean === '' || str_contains($clean, '/sso/avatar/')) {
            return;
        }
        try {
            $key = self::avatarKey($user);
            $path = self::avatarDir() . '/sso_photo_map.json';
            $map = [];
            if (is_file($path)) {
                $decoded = json_decode((string) @file_get_contents($path), true);
                if (is_array($decoded)) {
                    $map = $decoded;
                }
            }
            if (($map[$key] ?? '') !== $clean) {
                $map[$key] = $clean;
                @file_put_contents($path, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }
        } catch (\Throwable $e) {
            // Abaikan error tulis file cache foto
        }
    }

    /**
     * Ambil URL foto SSO tersimpan milik pegawai tertentu (hanya milik pegawai tersebut, tidak pernah milik user lain).
     */
    public static function cachedSsoPhotoUrl(?User $user): ?string
    {
        if (!$user) {
            return null;
        }
        try {
            $path = storage_path('app/avatars/sso_photo_map.json');
            if (!is_file($path)) {
                return null;
            }
            $map = json_decode((string) @file_get_contents($path), true);
            if (!is_array($map)) {
                return null;
            }
            $key = self::avatarKey($user);
            $url = trim((string) ($map[$key] ?? ''));
            return $url !== '' ? $url : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Cek apakah user memiliki foto profil kustom yang diunggah sendiri, kembalikan URL-nya jika ada.
     */
    public static function customAvatarUrl(?User $user = null): ?string
    {
        $key = self::avatarKey($user);
        $dir = storage_path('app/avatars');
        if (!is_dir($dir)) {
            return null;
        }
        $matches = glob($dir . '/avatar_' . $key . '_*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [];
        if (empty($matches)) {
            return null;
        }
        usort($matches, fn($a, $b) => filemtime($b) <=> filemtime($a));
        $latest = basename($matches[0]);
        return url('/sso/avatar/' . rawurlencode($latest));
    }

    /**
     * SVG data URI avatar default yang bersih (menggantikan foto buram template lama user.png).
     */
    public static function defaultAvatarDataUri(): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80">'
            . '<rect width="80" height="80" rx="18" fill="#e0f2fe"/>'
            . '<circle cx="40" cy="31" r="14" fill="#0284c7"/>'
            . '<path d="M16 68c2.5-13 12.5-20 24-20s21.5 7 24 20z" fill="#0284c7"/>'
            . '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * SVG data URI avatar inisial khusus per pegawai (misal "AD" untuk Abdul Djalil)
     * saat pegawai belum mengunggah foto atau belum pernah login SSO.
     */
    public static function initialsAvatarDataUri(string $nama = ''): string
    {
        $clean = trim(explode(',', $nama)[0] ?? $nama);
        $parts = preg_split('/\s+/', $clean) ?: [];
        $initials = '';
        foreach ($parts as $p) {
            $ch = preg_replace('/[^A-Za-z]/', '', $p);
            if ($ch !== '') {
                $initials .= strtoupper(substr($ch, 0, 1));
            }
            if (strlen($initials) >= 2) {
                break;
            }
        }
        if ($initials === '') {
            return self::defaultAvatarDataUri();
        }
        $safe = htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 180 220">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="#e0f2fe"/><stop offset="100%" stop-color="#ccfbf1"/>'
            . '</linearGradient></defs>'
            . '<rect width="180" height="220" fill="url(#g)"/>'
            . '<circle cx="90" cy="82" r="36" fill="#0d7477" opacity="0.16"/>'
            . '<path d="M32 204c8-36 32-54 58-54s50 18 58 54z" fill="#0d7477" opacity="0.16"/>'
            . '<text x="90" y="102" text-anchor="middle" font-family="Arial,sans-serif" font-size="48" font-weight="800" fill="#0f766e">' . $safe . '</text>'
            . '<text x="90" y="196" text-anchor="middle" font-family="Arial,sans-serif" font-size="11" font-weight="700" fill="#475569">BPS PROV. SULTRA</text>'
            . '</svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * URL foto profil final khusus milik $user:
     * 1) Foto kustom unggahan milik $user
     * 2) Foto SSO sesi (HANYA jika $user adalah pengguna yang sedang login!)
     * 3) Cache foto SSO milik $user (jika pernah login SSO sebelumnya)
     * 4) Avatar inisial/default bersih (TIDAK PERNAH menampilkan foto pegawai lain).
     */
    public static function avatarUrl(?User $user = null): string
    {
        $custom = self::customAvatarUrl($user);
        if ($custom !== null) {
            return $custom;
        }

        // Hanya pakai foto sesi aktif jika memang untuk pengguna yang sedang login
        if ($user === null || self::isSameAsSessionUser($user)) {
            $ssoFoto = trim((string) self::data('foto', ''));
            if ($ssoFoto !== '') {
                return $ssoFoto;
            }
        }

        // Cek cache foto SSO khusus milik pegawai ini
        if ($user !== null) {
            $cached = self::cachedSsoPhotoUrl($user);
            if ($cached !== null) {
                return $cached;
            }
            $attrFoto = trim((string) ($user->foto ?? ($user->url_foto ?? '')));
            if ($attrFoto !== '' && filter_var($attrFoto, FILTER_VALIDATE_URL)) {
                return $attrFoto;
            }
            if (!empty($user->nama_lengkap)) {
                return self::initialsAvatarDataUri((string) $user->nama_lengkap);
            }
        }

        return self::defaultAvatarDataUri();
    }

    public static function token(): string
    {
        return (string) self::data('token', '');
    }
}
