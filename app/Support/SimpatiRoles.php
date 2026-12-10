<?php

namespace App\Support;

use App\User;
use Illuminate\Support\Facades\Schema;

class SimpatiRoles
{
    /** Kode grup petugas layanan => Label. */
    public const GRUPS = [
        'pst'    => 'Petugas PST',
        'ppid'   => 'Petugas PPID',
        'satpam' => 'Petugas Satpam',
        'cs'     => 'Cleaning Service (CS)',
    ];

    /** Seluruh role admin SIMPATI. */
    public const ALL = [
        'super_admin',
        'admin_sdm',
        'admin_pst',
        'admin_ppid',
        'admin_satpam',
        'admin_cs',
        'admin_ruangan',
        'admin_zoom',
    ];

    public const LABELS = [
        'super_admin'     => 'Super Admin',
        'admin_sdm'       => 'Admin SDM',
        'admin_pst'       => 'Admin PST',
        'admin_ppid'      => 'Admin PPID',
        'admin_satpam'    => 'Admin Satpam',
        'admin_cs'        => 'Admin Cleaning Service (CS)',
        'admin_satpam_cs' => 'Admin Satpam & CS (Legacy)',
        'admin_ruangan'   => 'Admin Ruangan',
        'admin_zoom'      => 'Admin Zoom',
    ];

    public const DESCRIPTIONS = [
        'super_admin'     => 'Akses penuh seluruh sistem: SIMPATI (PST, PPID, Satpam, CS), SDM (Upacara & Pakaian Dinas), Booking Ruangan, Zoom, Time Schedule Pimpinan, dan Kelola Admin.',
        'admin_sdm'       => 'Khusus pengelolaan SDM: Pakaian Dinas, Hari Besar, dan Petugas Upacara (tidak dapat mengelola PST, PPID, Satpam, CS, Ruangan, atau Zoom).',
        'admin_pst'       => 'Khusus mengelola Petugas, Jadwal, Penggantian, dan Rekap Kehadiran PST & Frontliner saja.',
        'admin_ppid'      => 'Khusus mengelola Petugas, Jadwal, dan Rekap Kehadiran PPID saja.',
        'admin_satpam'    => 'Khusus mengelola Petugas Satpam, Shift 12 Jam, Absensi Jaga, Evaluasi Kinerja, dan Rekap Satpam saja.',
        'admin_cs'        => 'Khusus mengelola Petugas Cleaning Service (CS), Penempatan Tetap Lantai 1–4 & Halaman, Pengganti, dan Rekap CS saja.',
        'admin_satpam_cs' => 'Role lama (legacy) untuk Satpam & CS.',
        'admin_ruangan'   => 'Khusus mengelola Booking Ruangan Fisik (Ruang Rapat Lt 1, Vicon Lt 3, Aula Lt 4) saja.',
        'admin_zoom'      => 'Khusus mengelola Booking Akun Zoom (Zoom 1, Zoom 2, dan link rapat daring) saja.',
    ];

    /** Ringkasan hak akses / cakupan modul untuk ditampilkan pada kartu Kelola Admin. */
    public const SCOPES = [
        'super_admin'     => ['Semua Modul', 'Kelola Admin', 'PST', 'PPID', 'Satpam', 'CS', 'SDM', 'Ruangan', 'Zoom'],
        'admin_sdm'       => ['Pakaian Dinas & Hari Besar', 'Petugas Upacara'],
        'admin_pst'       => ['Petugas PST & Frontliner', 'Jadwal & Rekap PST'],
        'admin_ppid'      => ['Petugas PPID', 'Jadwal & Rekap PPID'],
        'admin_satpam'    => ['Petugas Satpam', 'Shift 12 Jam, Absen & Evaluasi'],
        'admin_cs'        => ['Petugas CS', 'Standby Lantai 1-4 & Halaman'],
        'admin_satpam_cs' => ['Satpam', 'CS'],
        'admin_ruangan'   => ['Booking Ruangan Fisik (Lt 1, Vicon Lt 3, Aula Lt 4)'],
        'admin_zoom'      => ['Booking Akun Zoom (Zoom 1 & Zoom 2)'],
    ];

    /** Grup petugas SIMPATI yang boleh dikelola tiap role (strict sesuai tugas masing-masing). */
    public const MANAGES = [
        'super_admin'     => ['pst', 'ppid', 'satpam', 'cs'],
        'admin_sdm'       => [],
        'admin_pst'       => ['pst'],
        'admin_ppid'      => ['ppid'],
        'admin_satpam'    => ['satpam'],
        'admin_cs'        => ['cs'],
        'admin_satpam_cs' => ['satpam', 'cs'],
        'admin_ruangan'   => [],
        'admin_zoom'      => [],
    ];

    /** Akun tester yang diizinkan memakai Mode Uji Role (Switch Role) untuk testing semua role. */
    public const TESTER_NIPS = ['340058386'];
    public const TESTER_USERNAMES = ['rizal.karim', 'admin'];

    /** Daftar seluruh role yang bisa disimulasikan lewat Mode Uji Role. */
    public const TEST_ROLES = [
        'super_admin'   => 'Super Admin (Akses Penuh)',
        'admin_sdm'     => 'Admin SDM (Pakaian Dinas & Upacara)',
        'admin_pst'     => 'Admin PST',
        'admin_ppid'    => 'Admin PPID',
        'admin_satpam'  => 'Admin Satpam',
        'admin_cs'      => 'Admin Cleaning Service (CS)',
        'admin_ruangan' => 'Admin Ruangan Fisik',
        'admin_zoom'    => 'Admin Akun Zoom',
        'kepala_bps'    => 'Kepala BPS (Agenda)',
        'madya'         => 'Pegawai Ahli Madya (Agenda)',
        'pj'            => 'Ketua Tim / PJ (Agenda)',
        'anggota'       => 'Anggota Biasa (Tanpa Admin)',
    ];

    public static function label(string $role): string
    {
        return self::LABELS[$role] ?? (self::TEST_ROLES[$role] ?? $role);
    }

    public static function grupLabel(string $grup): string
    {
        return self::GRUPS[$grup] ?? strtoupper($grup);
    }

    /**
     * Cek apakah Mode Uji Role diaktifkan lewat .env (ENABLE_ROLE_TESTER=true/false).
     */
    public static function isRoleTesterEnabled(): bool
    {
        $raw = function_exists('config')
            ? config('app.enable_role_tester', env('ENABLE_ROLE_TESTER', true))
            : env('ENABLE_ROLE_TESTER', true);

        if (is_bool($raw)) {
            return $raw;
        }
        $parsed = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $parsed === null ? true : $parsed;
    }

    /**
     * Cek apakah akun berhak memakai Mode Uji Role (Muhammad Rizal Karim 340058386 / Super Admin asli).
     */
    public static function isTesterAccount(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $nip        = trim((string) ($user->niplama ?: session('sso_user.nip', '')));
        $sessionNip = trim((string) session('sso_user.nip', ''));
        $username   = strtolower(trim((string) ($user->username ?: session('sso_user.username', ''))));
        $sessionUsr = strtolower(trim((string) session('sso_user.username', '')));
        $email      = strtolower(trim((string) ($user->email ?: session('sso_user.email', ''))));
        $sessionEml = strtolower(trim((string) session('sso_user.email', '')));
        $nama       = strtolower(trim((string) ($user->nama_lengkap ?: session('sso_user.nama', ''))));
        $sessionNm  = strtolower(trim((string) session('sso_user.nama', '')));

        // Akun khusus tester Muhammad Rizal Karim selalu aktif untuk uji coba semua role admin & agenda
        if (
            in_array($nip, self::TESTER_NIPS, true)
            || in_array($sessionNip, self::TESTER_NIPS, true)
            || in_array($username, ['rizal.karim'], true)
            || in_array($sessionUsr, ['rizal.karim'], true)
            || $email === 'rizal.karim@bps.go.id'
            || $sessionEml === 'rizal.karim@bps.go.id'
            || str_contains($nama, 'rizal karim')
            || str_contains($sessionNm, 'rizal karim')
        ) {
            return true;
        }

        if (!self::isRoleTesterEnabled()) {
            return false;
        }

        if (in_array($username, self::TESTER_USERNAMES, true) || in_array($sessionUsr, self::TESTER_USERNAMES, true)) {
            return true;
        }
        if (method_exists($user, 'isRawAdmin') && $user->isRawAdmin()) {
            return true;
        }

        // Cek apakah memegang role super_admin asli di DB
        try {
            if (Schema::hasTable('simpati_admin_roles') && !empty($user->id)) {
                return \DB::table('simpati_admin_roles')
                    ->where('user_id', $user->id)
                    ->where('role', 'super_admin')
                    ->exists();
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        return false;
    }

    /**
     * Ambil role simulasi aktif di session (khusus akun tester). Null bila dalam mode asli.
     */
    public static function activeTestRole(?User $user): ?string
    {
        if (!self::isTesterAccount($user)) {
            return null;
        }
        try {
            $role = trim((string) session('simpati_test_role', ''));
        } catch (\Throwable $e) {
            return null;
        }
        if ($role !== '' && array_key_exists($role, self::TEST_ROLES)) {
            return $role;
        }
        return null;
    }

    /** Daftar role milik user (kosong bila tabel belum tersedia). */
    public static function userRoles(User $user): array
    {
        if ($user === null) {
            return [];
        }

        $testRole = self::activeTestRole($user);
        if ($testRole !== null) {
            return in_array($testRole, self::ALL, true) ? [$testRole] : [];
        }

        try {
            if (!Schema::hasTable('simpati_admin_roles')) {
                return [];
            }

            $allowed = array_merge(self::ALL, ['admin_satpam_cs']);
            return \DB::table('simpati_admin_roles')
                ->where('user_id', $user->id)
                ->pluck('role')
                ->filter(fn ($r) => in_array($r, $allowed, true))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function hasAnyRole(User $user): bool
    {
        return count(self::userRoles($user)) > 0;
    }

    public static function hasRole(User $user, string $role): bool
    {
        return in_array($role, self::userRoles($user), true);
    }

    /** Semua grup petugas yang boleh dikelola user (Administrator sistem = semua). */
    public static function manageableGrups(User $user): array
    {
        if ($user === null) {
            return [];
        }

        $testRole = self::activeTestRole($user);
        if ($testRole !== null) {
            return self::MANAGES[$testRole] ?? [];
        }

        if ($user->isAdmin()) {
            return array_keys(self::GRUPS);
        }

        $grups = [];
        if (method_exists($user, 'isAdminPst') && $user->isAdminPst()) {
            $grups[] = 'pst';
        }
        foreach (self::userRoles($user) as $role) {
            foreach (self::MANAGES[$role] ?? [] as $grup) {
                $grups[] = $grup;
            }
        }

        return array_values(array_unique($grups));
    }

    public static function canManageGrup(User $user, string $grup): bool
    {
        return in_array($grup, self::manageableGrups($user), true);
    }

    /** Cek apakah user adalah Super Admin (Administrator sistem atau role super_admin). */
    public static function isSuperAdmin(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        $testRole = self::activeTestRole($user);
        if ($testRole !== null) {
            return $testRole === 'super_admin';
        }
        return $user->isAdmin() || self::hasRole($user, 'super_admin');
    }

    /** Pengelolaan SDM (Pakaian Dinas, Hari Besar, Petugas Upacara): khusus Super Admin & Admin SDM. */
    public static function canManageSdm(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        return self::isSuperAdmin($user) || self::hasRole($user, 'admin_sdm');
    }

    /** Pengelolaan Booking Ruangan Fisik: khusus Super Admin & Admin Ruangan. */
    public static function canManageRuangan(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        return self::isSuperAdmin($user) || self::hasRole($user, 'admin_ruangan');
    }

    /** Pengelolaan Booking Akun Zoom: khusus Super Admin & Admin Zoom. */
    public static function canManageZoom(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        return self::isSuperAdmin($user) || self::hasRole($user, 'admin_zoom');
    }

    /** Absensi Satpam (Absen Masuk / Pulang): khusus Super Admin, Admin Satpam, atau Admin CS. */
    public static function canAbsenSatpam(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        return self::isSuperAdmin($user)
            || self::canManageGrup($user, 'satpam')
            || self::canManageGrup($user, 'cs');
    }

    /** Pengelolaan role admin hanya untuk Super Admin / Administrator sistem. */
    public static function canManageAdmins(User $user): bool
    {
        return self::isSuperAdmin($user);
    }
}
