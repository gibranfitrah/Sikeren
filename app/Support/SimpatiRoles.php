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
        'sekretaris',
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
        'sekretaris'      => 'Sekretaris Pimpinan',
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
        'sekretaris'      => 'Khusus mengatur, menambah, mengubah, dan menghapus agenda/jadwal Kepala BPS pada Time Schedule Pimpinan.',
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
        'sekretaris'      => ['Agenda Kepala BPS', 'Time Schedule Pimpinan'],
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
        'sekretaris'      => [],
        'admin_sdm'       => [],
        'admin_pst'       => ['pst'],
        'admin_ppid'      => ['ppid'],
        'admin_satpam'    => ['satpam'],
        'admin_cs'        => ['cs'],
        'admin_satpam_cs' => ['satpam', 'cs'],
        'admin_ruangan'   => [],
        'admin_zoom'      => [],
    ];

    /** Daftar resmi pemegang role Admin SIKEREN / SIMPATI BPS Provinsi Sulawesi Tenggara. */
    public const OFFICIAL_ADMIN_ROLES = [
        // Super Admin: Fatchur Rochman (fatoer) & Muhammad Rizal Karim (rizal)
        ['role' => 'super_admin',   'niplama' => '340016171', 'username' => 'fatoer',          'nama' => 'Fatchur Rochman'],
        ['role' => 'super_admin',   'niplama' => '340058386', 'username' => 'rizal.karim',     'nama' => 'Muhammad Rizal Karim'],

        // Admin SDM: Ardiman Adami & La Ode Haerul Saleh Wahid
        ['role' => 'admin_sdm',     'niplama' => '340055490', 'username' => 'ardie_adami',     'nama' => 'Ardiman Adami'],
        ['role' => 'admin_sdm',     'niplama' => '340055500', 'username' => 'laode.haerul',    'nama' => 'La Ode Haerul Saleh Wahid'],

        // Admin PST: Arizka Selviana & Suci Safitriani
        ['role' => 'admin_pst',     'niplama' => '340056221', 'username' => 'arizka.selviana', 'nama' => 'Arizka Selviana'],
        ['role' => 'admin_pst',     'niplama' => '340056900', 'username' => 'safitriani',      'nama' => 'Suci Safitriani'],

        // Admin PPID: Wa Ode Vitria Astika Sari & Ardin Jani
        ['role' => 'admin_ppid',    'niplama' => '340017760', 'username' => 'vitria',          'nama' => 'Wa Ode Vitria Astika Sari'],
        ['role' => 'admin_ppid',    'niplama' => '340064240', 'username' => 'ardinjani',       'nama' => 'Ardin Jani'],

        // Admin Satpam: Irma Suryani & Emmanuella Caesarah Agatha Sumenge
        ['role' => 'admin_satpam',  'niplama' => '340056159', 'username' => 'irma.suryani',    'nama' => 'Irma Suryani'],
        ['role' => 'admin_satpam',  'niplama' => '340062815', 'username' => 'emmanuella-pppk', 'nama' => 'Emmanuella Caesarah Agatha Sumenge'],

        // Admin Cleaning Service (CS): Irma Suryani & Emmanuella Caesarah Agatha Sumenge
        ['role' => 'admin_cs',      'niplama' => '340056159', 'username' => 'irma.suryani',    'nama' => 'Irma Suryani'],
        ['role' => 'admin_cs',      'niplama' => '340062815', 'username' => 'emmanuella-pppk', 'nama' => 'Emmanuella Caesarah Agatha Sumenge'],

        // Admin Ruangan: Irma Suryani & Fitharia Susiyanti
        ['role' => 'admin_ruangan', 'niplama' => '340056159', 'username' => 'irma.suryani',    'nama' => 'Irma Suryani'],
        ['role' => 'admin_ruangan', 'niplama' => '340055494', 'username' => 'fitha',           'nama' => 'Fitharia Susiyanti'],

        // Admin Zoom: Rian Alfa Nurfalah & Ardin Jani
        ['role' => 'admin_zoom',    'niplama' => '340062017', 'username' => 'rianalfa',        'nama' => 'Rian Alfa Nurfalah'],
        ['role' => 'admin_zoom',    'niplama' => '340064240', 'username' => 'ardinjani',       'nama' => 'Ardin Jani'],

        // Sekretaris Pimpinan (Agenda Kepala BPS): Masdiana, S.Pd.
        ['role' => 'sekretaris',    'niplama' => '340065085', 'username' => '',                'nama' => 'Masdiana'],
    ];

    /** Penanda versi sinkronisasi satu kali untuk daftar resmi role admin. */
    public const OFFICIAL_ROLES_STAMP_VERSION = '20261214_v1';
    public const SEKRETARIS_STAMP_VERSION = '20261215_v1';

    protected static bool $officialRolesChecked = false;
    protected static bool $sekretarisChecked = false;

    /** Akun tester yang diizinkan memakai Mode Uji Role (Muhammad Rizal Karim - Super Admin & admin lokal). */
    public const TESTER_NIPS = ['340058386', '199505252018021002'];
    public const TESTER_USERNAMES = ['rizal.karim', 'admin'];

    /** Daftar seluruh role yang bisa disimulasikan lewat Mode Uji Role. */
    public const TEST_ROLES = [
        'super_admin'   => 'Super Admin (Akses Penuh)',
        'sekretaris'    => 'Sekretaris Pimpinan (Agenda Kepala BPS)',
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
     * Default: false (nonaktif untuk produksi).
     */
    public static function isRoleTesterEnabled(): bool
    {
        $raw = function_exists('config')
            ? config('app.enable_role_tester', env('ENABLE_ROLE_TESTER', false))
            : env('ENABLE_ROLE_TESTER', false);

        if (is_bool($raw)) {
            return $raw;
        }
        $parsed = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $parsed === null ? false : $parsed;
    }

    /**
     * Cek apakah akun berhak memakai Mode Uji Role.
     * Aktif langsung untuk akun Super Admin Muhammad Rizal Karim (340058386 / rizal.karim)
     * agar dapat mensimulasikan seluruh role saat rapat & uji coba, serta untuk akun admin lokal bila ENABLE_ROLE_TESTER=true.
     */
    public static function isTesterAccount(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $nipLama    = trim((string) ($user->niplama ?: session('sso_user.nip', '')));
        $nipBaru    = trim((string) ($user->nipbaru ?: session('sso_user.nipbaru', '')));
        $username   = strtolower(trim((string) ($user->username ?: session('sso_user.username', ''))));
        $sessionUsr = strtolower(trim((string) session('sso_user.username', '')));
        $email      = strtolower(trim((string) ($user->email ?: session('sso_user.email', ''))));

        // Akun Muhammad Rizal Karim (Super Admin) selalu diizinkan memakai tombol Mode Uji Role
        if (
            in_array($nipLama, self::TESTER_NIPS, true)
            || in_array($nipBaru, self::TESTER_NIPS, true)
            || $username === 'rizal.karim'
            || $sessionUsr === 'rizal.karim'
            || $email === 'rizal.karim@bps.go.id'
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

    /**
     * Sinkronisasi satu kali daftar resmi role admin ke tabel simpati_admin_roles.
     * Setelah stamp file dibuat, perubahan manual Super Admin di menu Kelola Admin tidak akan tertimpa.
     */
    public static function ensureOfficialRolesSynced(): void
    {
        if (self::$officialRolesChecked) {
            return;
        }
        self::$officialRolesChecked = true;

        try {
            $stampPath = storage_path('app/simpati_official_roles_' . self::OFFICIAL_ROLES_STAMP_VERSION . '.lock');
            if (is_file($stampPath)) {
                return;
            }
            if (!Schema::hasTable('simpati_admin_roles')) {
                return;
            }
            self::seedOfficialRoles(true);
        } catch (\Throwable $e) {
            // Abaikan bila DB belum siap saat boot/CLI
        }
    }

    /**
     * Sinkronisasi non-destruktif satu kali untuk menambahkan Masdiana, S.Pd. (340065085)
     * sebagai Sekretaris Pimpinan tanpa mengganggu role admin lain yang sudah ada.
     */
    public static function ensureSekretarisSynced(): void
    {
        if (self::$sekretarisChecked) {
            return;
        }
        self::$sekretarisChecked = true;

        try {
            $stampPath = storage_path('app/simpati_sekretaris_role_' . self::SEKRETARIS_STAMP_VERSION . '.lock');
            if (is_file($stampPath)) {
                return;
            }
            if (!Schema::hasTable('simpati_admin_roles')) {
                return;
            }
            self::seedSekretarisRole();
        } catch (\Throwable $e) {
            // Abaikan bila DB belum siap
        }
    }

    public static function seedSekretarisRole(): bool
    {
        if (!Schema::hasTable('simpati_admin_roles')) {
            return false;
        }

        $user = User::where('niplama', '340065085')->first();
        if (!$user) {
            $user = User::where('nama_lengkap', 'like', '%Masdiana%')->first();
        }
        if ($user) {
            \DB::table('simpati_admin_roles')->updateOrInsert(
                ['user_id' => $user->id, 'role' => 'sekretaris'],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        try {
            $stampPath = storage_path('app/simpati_sekretaris_role_' . self::SEKRETARIS_STAMP_VERSION . '.lock');
            $dir = dirname($stampPath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($stampPath, 'synced_at=' . date('c') . ';user_id=' . ($user ? $user->id : 0) . PHP_EOL);
        } catch (\Throwable $e) {
            // abaikan
        }

        return (bool) $user;
    }

    /**
     * Terapkan daftar resmi pemegang role admin (OFFICIAL_ADMIN_ROLES) ke tabel simpati_admin_roles.
     */
    public static function seedOfficialRoles(bool $resetExisting = true): array
    {
        $result = ['inserted' => 0, 'missing' => []];

        if (!Schema::hasTable('simpati_admin_roles')) {
            return $result;
        }

        if ($resetExisting) {
            \DB::table('simpati_admin_roles')->delete();
        }

        $now = now();
        foreach (self::OFFICIAL_ADMIN_ROLES as $entry) {
            $user = null;

            if (!empty($entry['niplama'])) {
                $user = User::where('niplama', $entry['niplama'])->first();
            }
            if (!$user && !empty($entry['username'])) {
                $user = User::where('username', $entry['username'])->first();
            }
            if (!$user && !empty($entry['nama'])) {
                $user = User::where('nama_lengkap', 'like', '%' . $entry['nama'] . '%')->first();
            }
            if (!$user && !empty($entry['nama']) && method_exists(User::class, 'findByIdentifier')) {
                $user = User::findByIdentifier($entry['nama']);
            }

            if ($user) {
                \DB::table('simpati_admin_roles')->updateOrInsert(
                    ['user_id' => $user->id, 'role' => $entry['role']],
                    ['created_at' => $now, 'updated_at' => $now]
                );
                $result['inserted']++;
            } else {
                $result['missing'][] = $entry;
            }
        }

        try {
            $stampPath = storage_path('app/simpati_official_roles_' . self::OFFICIAL_ROLES_STAMP_VERSION . '.lock');
            $dir = dirname($stampPath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($stampPath, 'synced_at=' . date('c') . ';inserted=' . $result['inserted'] . PHP_EOL);
        } catch (\Throwable $e) {
            // Abaikan bila direktori storage tidak dapat ditulis
        }

        return $result;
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

        self::ensureOfficialRolesSynced();
        self::ensureSekretarisSynced();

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

    /** Cek apakah user memegang role Sekretaris Pimpinan (Masdiana / role sekretaris di DB). */
    public static function isSekretaris(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        $testRole = self::activeTestRole($user);
        if ($testRole !== null) {
            return $testRole === 'sekretaris';
        }
        if (self::hasRole($user, 'sekretaris')) {
            return true;
        }
        $nip = trim((string) ($user->niplama ?? ''));
        return $nip === '340065085';
    }

    /** Pengelolaan Agenda / Jadwal Kepala BPS (Time Schedule Pimpinan): Super Admin, Sekretaris Pimpinan, & Pimpinan. */
    public static function canManageAgendaPimpinan(?User $user): bool
    {
        if ($user === null) {
            return false;
        }
        return self::isSuperAdmin($user)
            || self::isSekretaris($user)
            || (method_exists($user, 'isPimpinan') && $user->isPimpinan());
    }

    /** Pengelolaan role admin hanya untuk Super Admin / Administrator sistem. */
    public static function canManageAdmins(User $user): bool
    {
        return self::isSuperAdmin($user);
    }

    /**
     * Tentukan halaman awal (beranda) Admin sesuai role spesifik yang dipegang,
     * agar setiap Admin langsung masuk ke bidang tugasnya sendiri dan tidak menyentuh bidang lain.
     */
    public static function homeUrlForAdmin(?User $user): string
    {
        if ($user === null) {
            return route('dashboard');
        }
        if (self::isSuperAdmin($user)) {
            return route('simpati.dashboard');
        }
        $manageable = self::manageableGrups($user);
        if (!empty($manageable)) {
            return route('simpati.jadwal.index', ['grup' => $manageable[0]]);
        }
        if (self::canManageSdm($user)) {
            return route('admin.pakaian.index');
        }
        if (self::canManageRuangan($user) || self::canManageZoom($user)) {
            return route('booking-ruangan.index');
        }
        if (self::isSekretaris($user)) {
            return route('time-schedule.index');
        }
        return route('dashboard');
    }
}
