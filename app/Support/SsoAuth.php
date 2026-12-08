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
     * Kunci file unik per pegawai (berdasarkan NIP lama, username, atau ID user) untuk foto profil kustom.
     */
    public static function avatarKey(?User $user = null): string
    {
        $u = $user ?: self::user();
        $nip = trim((string) ($u->niplama ?? self::data('nip', '')));
        $nipClean = preg_replace('/[^a-zA-Z0-9]/', '', $nip);
        if ($nipClean !== '' && strlen($nipClean) >= 5) {
            return 'nip_' . strtolower($nipClean);
        }

        $username = trim((string) ($u->username ?? self::data('username', '')));
        $userClean = preg_replace('/[^a-zA-Z0-9_]/', '', $username);
        if ($userClean !== '') {
            return 'usr_' . strtolower($userClean);
        }

        $uid = $u ? (int) $u->id : (int) self::data('user_id', 0);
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
     * URL foto profil final: Prioritas 1) Foto kustom unggahan sendiri -> 2) Foto SSO BPS -> 3) Avatar default bersih.
     */
    public static function avatarUrl(?User $user = null): string
    {
        $custom = self::customAvatarUrl($user);
        if ($custom !== null) {
            return $custom;
        }

        $ssoFoto = trim((string) self::data('foto', ''));
        if ($ssoFoto !== '') {
            return $ssoFoto;
        }

        return self::defaultAvatarDataUri();
    }

    public static function token(): string
    {
        return (string) self::data('token', '');
    }
}
