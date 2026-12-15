<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nama_lengkap', 'username', 'email', 'password', 'niplama', 'nipbaru', 'token_google'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function kegiatan()
    {
        return $this->hasMany(kegiatan::class);
    }

    public function users_jabatan()
    {
        return $this->hasMany(users_jabatan::class);
    }
    public function presensi()
    {
        return $this->hasMany(presensi::class, 'niplama', 'niplama');
    }

    public function getTeamNameAttribute()
    {
        $group = \DB::table('groups')
            ->where('niplama', $this->niplama)
            ->first();

        return $group ? $group->grup : null;
    }

    public function getRoleLabelAttribute()
    {
        $username = strtolower(trim($this->username ?? ''));
        $email = strtolower(trim($this->email ?? ''));

        // 1. Check Admin
        if (
            $username === 'admin' ||
            str_contains($email, 'admin') ||
            (isset($this->level) && strtolower($this->level) === 'admin')
        ) {
            return 'Administrator';
        }

        // 1b. Prioritaskan jabatan resmi langsung dari Session SSO BPS jika tersedia
        if (!empty($this->attributes['sso_jabatan'])) {
            return trim((string) $this->attributes['sso_jabatan']);
        }
        $sessionJabatan = session('sso_user.jabatan');
        $sessionNip = session('sso_user.nip');
        if (!empty($sessionJabatan) && !empty($sessionNip) && trim((string) $this->niplama) === trim((string) $sessionNip)) {
            return trim((string) $sessionJabatan);
        }

        // 2. Check Jabatan resmi AKTIF from users_jabatan (misal: Kepala BPS Provinsi, Kepala Bagian Umum, Statistisi Ahli Madya, dll)
        $jabatan = \DB::table('users_jabatan')
            ->where('id_users', $this->id)
            ->where('is_active', 1)
            ->orderBy('id', 'desc')
            ->value('nm_jabatan');

        if (!empty($jabatan)) {
            $jTrim = trim($jabatan);
            if (!empty($jTrim)) {
                return $jTrim;
            }
        }

        // Fallback jika tidak ada record is_active = 1
        $jabatanFallback = \DB::table('users_jabatan')
            ->where('id_users', $this->id)
            ->orderBy('id', 'desc')
            ->value('nm_jabatan');

        if (!empty($jabatanFallback)) {
            $jTrim = trim($jabatanFallback);
            if (!empty($jTrim) && stripos($jTrim, 'purnatugas') === false && stripos($jTrim, 'mantan') === false) {
                return $jTrim;
            }
        }

        // 3. Check Group / Team (misal: Fungsi Neraca, Fungsi IPDS, Tim Nerwilis, Bagian Umum)
        $team = $this->team_name;
        if (!empty($team)) {
            $tTrim = trim($team);
            if (!empty($tTrim)) {
                return $tTrim;
            }
        }

        // Jika tidak diketahui bagian atau jabatannya, KOSONGKAN (jangan tulis Ketua Tim / PJ atau Pegawai BPS)
        return '';
    }

    public function getSelectOptionLabelAttribute()
    {
        $nip = $this->formatted_nip;
        $label = $this->nama_lengkap;
        if (!empty($nip) && $nip !== '-') {
            $label .= " ({$nip})";
        }

        $role = trim($this->role_label ?? '');
        if (!empty($role)) {
            $label .= " - {$role}";
        }

        return $label;
    }

    public function getRoleBadgeVariantAttribute()
    {
        $role = strtolower($this->role_label);
        if ($role === 'administrator') {
            return 'danger';
        } elseif (str_contains($role, 'pimpinan') || str_contains($role, 'kepala')) {
            return 'primary';
        } elseif (str_contains($role, 'ketua') || str_contains($role, 'madya') || str_contains($role, 'koordinator')) {
            return 'warning';
        } elseif (!empty($role)) {
            return 'success';
        }
        return 'neutral';
    }

    public function getFormattedNipAttribute()
    {
        return $this->nipbaru ?: ($this->niplama ?: '-');
    }

    public function isPimpinan()
    {
        $role = strtolower($this->role_label ?? '');
        $nip = $this->niplama;
        $isGroupKepala = \DB::table('groups')
            ->where('niplama', $nip)
            ->where(function($q) {
                $q->where('grup', 'like', '%Kepala%')
                  ->orWhere('grup', 'like', '%Pimpinan%');
            })
            ->exists();

        return $isGroupKepala ||
               str_contains($role, 'kepala') ||
               str_contains($role, 'pimpinan');
    }

    /**
     * Cek apakah akun adalah Kepala BPS (termasuk Akun Pak Hadi / NIP 340012043 / grup Kepala BPS).
     */
    public function isKepalaBps(): bool
    {
        $testRole = \App\Support\SimpatiRoles::activeTestRole($this);
        if ($testRole !== null) {
            return $testRole === 'kepala_bps';
        }
        if ($this->isAdmin()) {
            return false;
        }
        $nip = trim((string)($this->niplama ?? ''));
        $nama = strtolower(trim((string)($this->nama_lengkap ?? '')));
        $role = strtolower(trim((string)($this->role_label ?? '')));

        if (in_array($nip, ['340013332', '340012043'], true)) {
            return true;
        }
        if (str_contains($role, 'kepala bps')) {
            return true;
        }
        if ($nip !== '' && \DB::table('groups')->where('niplama', $nip)->where('grup', 'like', '%Kepala BPS%')->exists()) {
            return true;
        }
        if (str_contains($nama, 'hadi susanto') || str_contains($nama, 'pak hadi')) {
            return true;
        }
        return false;
    }

    /**
     * Cek apakah akun adalah Pegawai Ahli Madya.
     */
    public function isPegawaiMadya(): bool
    {
        $testRole = \App\Support\SimpatiRoles::activeTestRole($this);
        if ($testRole !== null) {
            return $testRole === 'madya';
        }
        if ($this->isAdmin() || $this->isKepalaBps()) {
            return false;
        }
        $role = strtolower(trim((string)($this->role_label ?? '')));
        if (str_contains($role, 'madya')) {
            return true;
        }
        $nip = trim((string)($this->niplama ?? ''));
        if ($nip !== '' && \DB::table('groups')->where('niplama', $nip)->where('grup', 'like', '%Madya%')->exists()) {
            return true;
        }
        $latestJabatan = \DB::table('users_jabatan')
            ->where('id_users', $this->id)
            ->where('is_active', 1)
            ->orderBy('id', 'desc')
            ->value('nm_jabatan');
        return !empty($latestJabatan) && str_contains(strtolower((string)$latestJabatan), 'madya');
    }

    /**
     * Tingkat hak akses Agenda BPS:
     * super_admin | kepala_bps | madya | pj | anggota
     */
    public function getAgendaAccessLevel(): string
    {
        $testRole = \App\Support\SimpatiRoles::activeTestRole($this);
        if ($testRole !== null) {
            if (in_array($testRole, ['super_admin', 'kepala_bps', 'madya', 'pj', 'anggota'], true)) {
                return $testRole;
            }
            return 'anggota';
        }

        if (\App\Support\SimpatiRoles::isSuperAdmin($this)) {
            return 'super_admin';
        }
        if ($this->isKepalaBps()) {
            return 'kepala_bps';
        }
        if ($this->isPegawaiMadya()) {
            return 'madya';
        }
        if ($this->isKetuaTimOrPj()) {
            return 'pj';
        }
        return 'anggota';
    }

    public function getAgendaAccessLabel(): string
    {
        return match ($this->getAgendaAccessLevel()) {
            'super_admin' => 'Super Admin (Semua Agenda BPS)',
            'kepala_bps'  => 'Kepala BPS (Semua Agenda Madya, PJ & Anggota)',
            'madya'       => 'Pegawai Madya (Agenda Kepala BPS, PJ & Anggota)',
            'pj'          => 'Penanggung Jawab / PJ (Jadwal Anda & Anggota Tim)',
            default       => 'Anggota (Jadwal Anda & Info PJ Penunjuk)',
        };
    }

    public function isAdminPst()
    {
        $testRole = \App\Support\SimpatiRoles::activeTestRole($this);
        if ($testRole !== null) {
            return in_array($testRole, ['super_admin', 'admin_pst'], true);
        }

        if ($this->isAdmin() || \App\Support\SimpatiRoles::isSuperAdmin($this) || \App\Support\SimpatiRoles::hasRole($this, 'admin_pst')) {
            return true;
        }

        $nip = $this->niplama;
        return \DB::table('groups')
            ->where('niplama', $nip)
            ->where('grup', 'like', '%Admin PST%')
            ->exists() || stripos($this->role_label ?? '', 'Admin PST') !== false;
    }

    public static function getEligiblePstOfficers()
    {
        return self::bpsStaff()
            ->whereNotNull('users.niplama')
            ->where('users.niplama', '!=', '-')
            ->where('users.niplama', '!=', '')
            ->get()
            ->filter(function ($u) {
                return !$u->isAdmin() && !$u->isPimpinan();
            })
            ->values();
    }

    public function isRawAdmin(): bool
    {
        $username = strtolower(trim($this->username ?? ''));
        $email    = strtolower(trim($this->email ?? ''));
        $nama     = strtolower(trim($this->nama_lengkap ?? ''));

        if (
            $username === 'admin' ||
            str_contains($email, 'admin') ||
            $nama === 'administrator' ||
            (isset($this->level) && strtolower($this->level) === 'admin')
        ) {
            return true;
        }

        try {
            return $this->role_label === 'Administrator';
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function isAdmin()
    {
        $testRole = \App\Support\SimpatiRoles::activeTestRole($this);
        if ($testRole !== null) {
            return $testRole === 'super_admin';
        }

        return $this->isRawAdmin();
    }

    public function isKetuaTimOrPj()
    {
        $testRole = \App\Support\SimpatiRoles::activeTestRole($this);
        if ($testRole !== null) {
            return in_array($testRole, ['kepala_bps', 'madya', 'pj'], true);
        }

        // Admin adalah Superuser/Sistem dan BUKAN Pegawai BPS yang dapat dijadikan PJ/Ketua Tim
        if ($this->isAdmin()) {
            return false;
        }

        // Mantan pimpinan purnatugas (seperti Ibu Agnes Widiastuti) bukan lagi PJ/Ketua Tim aktif
        if (stripos($this->nama_lengkap, 'Agnes') !== false) {
            return false;
        }

        // 1. Cek jabatan AKTIF apakah berposisi pimpinan / ketua tim / madya
        if ($this->isEligiblePJ()) {
            return true;
        }

        // 2. Cek apakah pernah/sedang ditunjuk sebagai PJ / Pemimpin di kegiatan / rapat
        $nama = trim($this->nama_lengkap ?? '');
        if (!empty($nama)) {
            $isPJ = \DB::table('agenda_ketua_tim')
                ->where('pj', 'LIKE', '%' . $nama . '%')
                ->exists();

            if (!$isPJ) {
                $isPJ = \DB::table('tasks')
                    ->where(function($q) use ($nama) {
                        $q->where('penanggung_jawab', 'LIKE', '%' . $nama . '%')
                          ->orWhere('pemimpin', 'LIKE', '%' . $nama . '%');
                    })
                    ->exists();
            }

            if (!$isPJ) {
                $isPJ = \DB::table('sub_kegiatans')
                    ->where('pj', 'LIKE', '%' . $nama . '%')
                    ->exists();
            }

            if ($isPJ) {
                return true;
            }
        }

        return false;
    }

    public function isEligiblePJ()
    {
        if ($this->isAdmin()) {
            return false;
        }

        // Mantan pimpinan purnatugas bukan eligible PJ
        if (stripos($this->nama_lengkap, 'Agnes') !== false) {
            return false;
        }

        // Ambil jabatan AKTIF user dari users_jabatan (bukan histori non-aktif lama)
        $latestJabatan = \DB::table('users_jabatan')
            ->where('id_users', $this->id)
            ->where('is_active', 1)
            ->orderBy('id', 'desc')
            ->value('nm_jabatan');

        if (empty($latestJabatan)) {
            return false;
        }

        $jLower = strtolower($latestJabatan);
        return str_contains($jLower, 'madya') ||
               str_contains($jLower, 'ketua tim') ||
               str_contains($jLower, 'kepala') ||
               str_contains($jLower, 'koordinator');
    }

    public function canAccessSimpati()
    {
        $testRole = \App\Support\SimpatiRoles::activeTestRole($this);
        if ($testRole !== null) {
            return in_array($testRole, \App\Support\SimpatiRoles::ALL, true)
                || in_array($testRole, ['kepala_bps', 'madya', 'pj'], true);
        }

        if ($this->isAdmin() || $this->isKetuaTimOrPj()) {
            return true;
        }

        // Role admin SIMPATI (Admin SDM / PST / PPID / Satpam & CS / Ruangan / Zoom / Super Admin)
        return \App\Support\SimpatiRoles::hasAnyRole($this);
    }

    public function simpatiRoles()
    {
        return $this->hasMany(SimpatiAdminRole::class);
    }

    /** Kode satker resmi BPS Provinsi Sulawesi Tenggara. */
    public const PROVINSI_SATKER_CODE = '7400';

    /** Cache per-request apakah tabel users_jabatan memiliki pegawai aktif satker 7400. */
    protected static ?bool $hasActiveProvinsiJabatan = null;
    protected static ?bool $hasJabatanDeletedAt = null;

    /**
     * Reset cache internal filter satker Provinsi (dipanggil setelah reset/sync SIMPATI).
     */
    public static function clearProvinsiFilterCache(): void
    {
        self::$hasActiveProvinsiJabatan = null;
        self::$hasJabatanDeletedAt = null;
    }

    /**
     * Scope query untuk mengambil seluruh Pegawai BPS (lintas satker, tanpa akun Administrator).
     */
    public function scopeAllBpsStaff($query)
    {
        return $query->whereNotNull('users.nama_lengkap')
                     ->where('users.nama_lengkap', '!=', '')
                     ->where(function ($q) {
                         $q->whereNull('users.username')->orWhere('users.username', '!=', 'admin');
                     })
                     ->where(function ($q) {
                         $q->whereNull('users.nama_lengkap')->orWhere('users.nama_lengkap', '!=', 'Administrator');
                     })
                     ->where(function ($q) {
                         $q->whereNull('users.email')->orWhere('users.email', 'not like', '%admin%');
                     });
    }

    /**
     * Scope query untuk mengambil khusus Pegawai AKTIF BPS Provinsi Sulawesi Tenggara (id_satker = 7400).
     * Otomatis menyaring keluar pegawai Kabupaten/Kota (7401–7472), purnatugas, dan pegawai pindah satker.
     */
    public function scopeBpsStaff($query)
    {
        \App\Support\OfficialProvinsiRoster::ensureSynced();

        $query = $this->scopeAllBpsStaff($query);

        try {
            if (self::$hasActiveProvinsiJabatan === null) {
                self::$hasActiveProvinsiJabatan = \Illuminate\Support\Facades\Schema::hasTable('users_jabatan')
                    && \DB::table('users_jabatan')
                        ->where('id_satker', self::PROVINSI_SATKER_CODE)
                        ->where('is_active', 1)
                        ->exists();
                self::$hasJabatanDeletedAt = self::$hasActiveProvinsiJabatan
                    && \Illuminate\Support\Facades\Schema::hasColumn('users_jabatan', 'deleted_at');
            }

            if (self::$hasActiveProvinsiJabatan) {
                $deletedClause = self::$hasJabatanDeletedAt ? ' AND uj_m.deleted_at IS NULL' : '';
                $query->whereExists(function ($sub) use ($deletedClause) {
                    $sub->select(\DB::raw(1))
                        ->from('users_jabatan as uj_prov')
                        ->whereColumn('uj_prov.id_users', 'users.id')
                        ->where('uj_prov.id_satker', self::PROVINSI_SATKER_CODE)
                        ->where('uj_prov.is_active', 1)
                        ->whereRaw('uj_prov.id = (SELECT MAX(uj_m.id) FROM users_jabatan uj_m WHERE uj_m.id_users = users.id' . $deletedClause . ')');
                });
            }
        } catch (\Throwable $e) {
            // Fallback aman bila tabel users_jabatan belum tersedia
        }

        return $query;
    }

    /**
     * Mengambil daftar seluruh Pegawai BPS resmi (tanpa akun Administrator)
     */
    public static function getPegawaiBps()
    {
        $all = self::bpsStaff()->orderBy('nama_lengkap', 'asc')->get();
        return $all->filter(function ($u) {
            return !$u->isAdmin();
        })->values();
    }

    /**
     * Mengambil daftar seluruh Pejabat / Ketua Tim / Ahli Madya (Eligible PJ) BPS
     */
    public static function getEligiblePJs()
    {
        $all = self::getPegawaiBps();
        return $all->filter(function ($u) {
            return $u->isEligiblePJ();
        })->sortBy(function ($u) {
            $role = strtolower($u->role_label);
            // Prioritas urutan: Kepala BPS Provinsi nomor 1, Kepala Bagian Umum nomor 2, Ahli Madya nomor 3, dsb
            if (str_contains($role, 'kepala bps provinsi')) return '001_' . $u->nama_lengkap;
            if (str_contains($role, 'kepala bagian umum')) return '002_' . $u->nama_lengkap;
            if (str_contains($role, 'ahli madya')) return '003_' . $u->nama_lengkap;
            if (str_contains($role, 'madya')) return '004_' . $u->nama_lengkap;
            if (str_contains($role, 'ketua tim')) return '005_' . $u->nama_lengkap;
            if (str_contains($role, 'kepala')) return '006_' . $u->nama_lengkap;
            return '099_' . $u->nama_lengkap;
        })->values();
    }

    /**
     * Mendapatkan slug nama huruf kecil tanpa gelar untuk pola password default (misal: hadisusanto123)
     */
    public function getDefaultPasswordSlug()
    {
        $clean = explode(',', $this->nama_lengkap ?? '')[0];
        $clean = preg_replace('/^(Dr\.|Drs\.|Ir\.|Prof\.|H\.|Hj\.)\s+/i', '', trim($clean));
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $clean));
        if (empty($slug) && !empty($this->username) && !preg_match('/\.(jpg|jpeg|png|gif)$/i', $this->username)) {
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $this->username));
        }
        return $slug ?: 'user';
    }

    /**
     * Mendapatkan semua variasi slug nama/username/nip yang sah untuk pola password default ("nama + 123" atau NIP)
     */
    public function getAllValidPasswordSlugs()
    {
        $slugs = [];

        // 1. Slug nama lengkap tanpa gelar
        $defaultSlug = $this->getDefaultPasswordSlug();
        if (!empty($defaultSlug)) {
            $slugs[] = $defaultSlug;
        }

        // 2. Setiap kata dari nama lengkap (misal: "Suci", "Safitriani" -> "suci", "safitriani")
        $clean = explode(',', $this->nama_lengkap ?? '')[0];
        $clean = preg_replace('/^(Dr\.|Drs\.|Ir\.|Prof\.|H\.|Hj\.)\s+/i', '', trim($clean));
        $words = preg_split('/[\s,\.\-_]+/', $clean);
        $words = array_filter($words, fn($w) => strlen(trim($w)) >= 2);
        $cleanWords = [];
        foreach ($words as $w) {
            $wClean = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $w));
            if (strlen($wClean) >= 2) {
                $slugs[] = $wClean;
                $cleanWords[] = $wClean;
            }
        }

        // 3. Kombinasi kata berurutan (misal: "la ode" -> "laode", "wa ode" -> "waode", "dyah ayu" -> "dyahayu")
        if (count($cleanWords) >= 2) {
            $slugs[] = $cleanWords[0] . $cleanWords[1];
            if (count($cleanWords) >= 3) {
                $slugs[] = $cleanWords[0] . $cleanWords[1] . $cleanWords[2];
            }
        }

        // 4. Username (kecuali jika nama file gambar seperti .jpg/.png)
        $username = $this->username ?? '';
        if (!empty($username) && !preg_match('/\.(jpg|jpeg|png|gif)$/i', $username)) {
            $uSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $username));
            if (!empty($uSlug)) {
                $slugs[] = $uSlug;
            }
        }

        // 5. Email prefix sebelum '@'
        $email = $this->email ?? '';
        if (!empty($email)) {
            $ePart = explode('@', $email)[0];
            $eSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ePart));
            if (!empty($eSlug)) {
                $slugs[] = $eSlug;
            }
        }

        // 6. NIP Lama & NIP Baru
        $nipLama = preg_replace('/[^0-9]/', '', $this->niplama ?? '');
        if (!empty($nipLama)) {
            $slugs[] = $nipLama;
        }
        $nipBaru = preg_replace('/[^0-9]/', '', $this->nipbaru ?? '');
        if (!empty($nipBaru)) {
            $slugs[] = $nipBaru;
        }

        return array_values(array_unique(array_filter($slugs)));
    }

    public function isPetugasPst()
    {
        $nip = trim($this->niplama ?? '');
        $nipbaru = trim($this->nipbaru ?? '');
        $cleanName = trim(explode(',', $this->nama_lengkap ?? '')[0]);

        // 1. Cek di tabel penugasans
        $inPenugasans = \DB::table('penugasans')
            ->join('tasks', 'tasks.id', '=', 'penugasans.id_kegiatan')
            ->where(function ($q) {
                $q->where('tasks.jenis_kegiatan', 'Pelayanan Statistik Terpadu (PST)')
                  ->orWhere('tasks.text', 'like', '%PST%')
                  ->orWhere('penugasans.keterangan', 'like', '%PST%');
            })
            ->where(function ($q) use ($nip, $nipbaru, $cleanName) {
                if (!empty($nip) && $nip !== '-') {
                    $q->where('penugasans.niplama', $nip);
                }
                if (!empty($nipbaru) && $nipbaru !== '-') {
                    $q->orWhere('penugasans.niplama', $nipbaru);
                }
                if (!empty($cleanName)) {
                    $q->orWhere('penugasans.peserta', 'LIKE', '%' . $cleanName . '%');
                }
            })
            ->exists();

        if ($inPenugasans) {
            return true;
        }

        // 2. Cek di SIMPATI jadwal_layanans
        if (\Illuminate\Support\Facades\Schema::hasTable('jadwal_layanans')) {
            $inJadwal = \DB::table('jadwal_layanans')
                ->where('grup', 'pst')
                ->where(function ($q) use ($nip, $nipbaru, $cleanName) {
                    if (!empty($nip) && $nip !== '-') {
                        $q->where('niplama', $nip);
                    }
                    if (!empty($nipbaru) && $nipbaru !== '-') {
                        $q->orWhere('niplama', $nipbaru);
                    }
                    if (!empty($cleanName)) {
                        $q->orWhere('nama', 'LIKE', '%' . $cleanName . '%');
                    }
                })
                ->exists();

            if ($inJadwal) {
                return true;
            }
        }

        // 3. Cek di master rotasi PstRotationHelper
        if (class_exists(\App\Support\PstRotationHelper::class)) {
            foreach (\App\Support\PstRotationHelper::PST_MASTER as $m) {
                if (!empty($nip) && $m['niplama'] === $nip) {
                    return true;
                }
                if (!empty($cleanName) && stripos($m['nama'], $cleanName) !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    public function canAccessDetailKegiatan($task = null)
    {
        // 1. Super Administrator memiliki akses penuh ke seluruh kegiatan & rapat
        if ($this->isAdmin() || \App\Support\SimpatiRoles::isSuperAdmin($this)) {
            return true;
        }

        if (!$task) {
            return false;
        }

        $nama      = strtolower(trim($this->nama_lengkap ?? ''));
        $cleanName = trim(explode(',', $this->nama_lengkap ?? '')[0]);
        $cleanNameLower = strtolower($cleanName);
        $username  = strtolower(trim($this->username ?? ''));
        $nip       = trim($this->niplama ?? '');
        $nipbaru   = trim($this->nipbaru ?? '');

        // 1.B. Khusus Kegiatan PST (Pelayanan Statistik Terpadu):
        // Setiap Petugas PST berhak login dan mengakses detail kegiatan PST
        $isPst = ($task->jenis_kegiatan === 'Pelayanan Statistik Terpadu (PST)' || 
                  stripos($task->text ?? '', 'PST') !== false || 
                  stripos($task->agenda ?? '', 'PST') !== false);

        if ($isPst) {
            // A. Cek apakah user adalah salah satu petugas di sesi PST ini (di tabel penugasans)
            $isPetugasThisTask = \DB::table('penugasans')
                ->where('id_kegiatan', $task->id)
                ->where(function ($q) use ($nip, $nipbaru, $cleanName, $nama) {
                    if (!empty($nip) && $nip !== '-') $q->where('niplama', $nip);
                    if (!empty($nipbaru) && $nipbaru !== '-') $q->orWhere('niplama', $nipbaru);
                    if (!empty($cleanName)) $q->orWhere('peserta', 'LIKE', '%' . $cleanName . '%');
                    if (!empty($nama)) $q->orWhere('peserta', 'LIKE', '%' . $nama . '%');
                })
                ->exists();

            if ($isPetugasThisTask) {
                return true;
            }

            // B. Cek apakah nama/NIP user ada di penanggung_jawab atau agenda task
            if (!empty($task->penanggung_jawab)) {
                $pjLower = strtolower($task->penanggung_jawab);
                if ((!empty($cleanNameLower) && str_contains($pjLower, $cleanNameLower)) ||
                    (!empty($nip) && $nip !== '-' && str_contains($pjLower, $nip))) {
                    return true;
                }
            }

            if (!empty($task->agenda)) {
                $agendaLower = strtolower($task->agenda);
                if (!empty($cleanNameLower) && str_contains($agendaLower, $cleanNameLower)) {
                    return true;
                }
            }

            // C. Petugas PST BPS (terdaftar di penugasan sesi PST manapun) atau Ketua Tim / PJ berhak melihat jadwal & detail PST
            if ($this->isPetugasPst() || $this->isKetuaTimOrPj()) {
                return true;
            }
        }

        // Cek penugasan di Sub Kegiatan untuk kegiatan ini
        $isSubMember = \DB::table('sub_kegiatans')
            ->where('task_id', $task->id)
            ->where(function ($q) use ($nama, $cleanName, $nip, $username) {
                if (!empty($nama)) {
                    $q->where('pj', 'LIKE', '%' . $nama . '%')->orWhere('anggota', 'LIKE', '%' . $nama . '%');
                }
                if (!empty($cleanName)) {
                    $q->orWhere('pj', 'LIKE', '%' . $cleanName . '%')->orWhere('anggota', 'LIKE', '%' . $cleanName . '%');
                }
                if (!empty($nip) && $nip !== '-') {
                    $q->orWhere('pj', 'LIKE', '%' . $nip . '%')->orWhere('anggota', 'LIKE', '%' . $nip . '%');
                }
                if (!empty($username)) {
                    $q->orWhere('pj', 'LIKE', '%' . $username . '%')->orWhere('anggota', 'LIKE', '%' . $username . '%');
                }
            })->exists();

        if ($isSubMember) {
            return true;
        }

        // 2. Cek apakah user secara spesifik DITUNJUK pada kegiatan / rapat ini:
        // A. Ditunjuk sebagai Penanggung Jawab (PJ)
        $pj = strtolower(trim($task->penanggung_jawab ?? ''));
        if (!empty($pj)) {
            if (
                (!empty($nama) && (str_contains($pj, $nama) || str_contains($nama, $pj))) ||
                (!empty($cleanNameLower) && str_contains($pj, $cleanNameLower)) ||
                (!empty($username) && str_contains($pj, $username)) ||
                (!empty($nip) && $nip !== '-' && str_contains($pj, $nip)) ||
                (!empty($nipbaru) && $nipbaru !== '-' && str_contains($pj, $nipbaru))
            ) {
                return true;
            }
        }

        // Cek juga di agenda_ketua_tim jika ada
        $isPjAgenda = \DB::table('agenda_ketua_tim')
            ->where('id', $task->id)
            ->where(function ($q) use ($nama, $nip, $nipbaru, $username) {
                if (!empty($nama)) $q->where('pj', 'LIKE', '%' . $nama . '%');
                if (!empty($nip) && $nip !== '-') $q->orWhere('pj', 'LIKE', '%' . $nip . '%');
                if (!empty($nipbaru) && $nipbaru !== '-') $q->orWhere('pj', 'LIKE', '%' . $nipbaru . '%');
                if (!empty($username)) $q->orWhere('pj', 'LIKE', '%' . $username . '%');
            })
            ->exists();
        if ($isPjAgenda) {
            return true;
        }

        // B. Ditunjuk sebagai Pemimpin Rapat
        $pemimpin = strtolower(trim($task->pemimpin ?? ''));
        if (!empty($pemimpin)) {
            if (
                (!empty($nama) && (str_contains($pemimpin, $nama) || str_contains($nama, $pemimpin))) ||
                (!empty($username) && str_contains($pemimpin, $username)) ||
                (!empty($nip) && $nip !== '-' && str_contains($pemimpin, $nip)) ||
                (!empty($nipbaru) && $nipbaru !== '-' && str_contains($pemimpin, $nipbaru))
            ) {
                return true;
            }
        }

        // C. Ditunjuk sebagai Notulis
        $notulis = strtolower(trim($task->notulis ?? ''));
        if (!empty($notulis)) {
            if (
                (!empty($nama) && (str_contains($notulis, $nama) || str_contains($nama, $notulis))) ||
                (!empty($username) && str_contains($notulis, $username)) ||
                (!empty($nip) && $nip !== '-' && str_contains($notulis, $nip)) ||
                (!empty($nipbaru) && $nipbaru !== '-' && str_contains($notulis, $nipbaru))
            ) {
                return true;
            }
        }

        // D. Ditunjuk sebagai Tim Dokumentasi
        $timDok = strtolower(trim($task->tim_dokumentasi ?? ''));
        if (!empty($timDok)) {
            if (
                (!empty($nama) && (str_contains($timDok, $nama) || str_contains($nama, $timDok))) ||
                (!empty($username) && str_contains($timDok, $username)) ||
                (!empty($nip) && $nip !== '-' && str_contains($timDok, $nip)) ||
                (!empty($nipbaru) && $nipbaru !== '-' && str_contains($timDok, $nipbaru))
            ) {
                return true;
            }
        }

        // E. Ditunjuk sebagai Peserta / Anggota (di tabel penugasans)
        $isPesertaPenugasan = \DB::table('penugasans')
            ->where('id_kegiatan', $task->id)
            ->where(function ($q) use ($nip, $nipbaru, $nama, $cleanName) {
                if (!empty($nip) && $nip !== '-') {
                    $q->where('niplama', $nip);
                }
                if (!empty($nipbaru) && $nipbaru !== '-') {
                    $q->orWhere('niplama', $nipbaru);
                }
                if (!empty($nama)) {
                    $q->orWhere('peserta', $this->nama_lengkap);
                    $q->orWhere('peserta', 'LIKE', '%' . $nama . '%');
                }
                if (!empty($cleanName)) {
                    $q->orWhere('peserta', 'LIKE', '%' . $cleanName . '%');
                }
            })
            ->exists();
        if ($isPesertaPenugasan) {
            return true;
        }

        // F. Ditunjuk di field owners (JSON / CSV / Array / Single Value)
        $rawOwners = $task->owners;
        if (!empty($rawOwners)) {
            $ownersList = [];
            if (is_array($rawOwners)) {
                $ownersList = $rawOwners;
            } elseif (is_string($rawOwners)) {
                $decoded = json_decode($rawOwners, true);
                if (is_array($decoded)) {
                    $ownersList = $decoded;
                } else {
                    $ownersList = array_filter(array_map('trim', explode(',', $rawOwners)));
                }
            } elseif (is_numeric($rawOwners)) {
                $ownersList = [(string) $rawOwners];
            }

            if (is_array($ownersList)) {
                foreach ($ownersList as $owner) {
                    if (is_array($owner) || is_object($owner)) {
                        $ownerStr = json_encode($owner);
                    } else {
                        $ownerStr = (string) $owner;
                    }
                    $ownClean = strtolower(trim($ownerStr));
                    if (
                        (!empty($nip) && $ownClean === strtolower($nip)) ||
                        (!empty($nipbaru) && $ownClean === strtolower($nipbaru)) ||
                        (!empty($nama) && (str_contains($ownClean, $nama) || str_contains($nama, $ownClean))) ||
                        (!empty($username) && $ownClean === $username) ||
                        (!empty($this->id) && $ownClean === (string)$this->id)
                    ) {
                        return true;
                    }
                }
            }
        }

        // 3. Jika kegiatan/rapat ini adalah kegiatan dari TIM KERJA user sendiri (bukan tim lain):
        if (!empty($task->tim) && $task->tim !== 'Umum') {
            $userTims = \DB::table('groups')
                ->where(function ($q) use ($nip, $nipbaru) {
                    if (!empty($nip) && $nip !== '-') {
                        $q->where('niplama', $nip);
                    }
                    if (!empty($nipbaru) && $nipbaru !== '-') {
                        $q->orWhere('niplama', $nipbaru);
                    }
                })
                ->pluck('grup')
                ->filter()
                ->map(fn($t) => strtolower(trim($t)))
                ->toArray();

            $taskTimLower = strtolower(trim($task->tim));
            foreach ($userTims as $userTim) {
                if (!empty($userTim) && (str_contains($taskTimLower, $userTim) || str_contains($userTim, $taskTimLower))) {
                    return true;
                }
            }
        }

        // Jika dari tim lain dan TIDAK DITUNJUK, maka akses ditolak
        return false;
    }

    /**
     * Normalisasi nama pegawai (hapus gelar depan/belakang & tanda baca agar
     * "Muhammad Rizal Karim, S.ST." selalu cocok dengan "Muhammad Rizal Karim, SST" atau "Muhammad Rizal Karim").
     */
    public static function normalizePersonName(?string $raw): string
    {
        $s = trim((string) $raw);
        if ($s === '' || $s === '-') {
            return '';
        }
        // Ambil bagian sebelum koma pertama (gelar belakang biasanya setelah koma)
        $beforeComma = explode(',', $s)[0];
        // Hapus gelar depan umum (Dr., Ir., H., Hj., Prof.)
        $beforeComma = preg_replace('/^(?:prof\.?|dr\.?|ir\.?|h\.?|hj\.?)\s+/i', '', trim($beforeComma));
        // Hapus gelar belakang yang tidak dipisah koma (S.ST, SST, S.Tr.Stat, S.Stat, S.Si, M.Si, S.E, SE, S.P, S.Ikom, ST, dll.)
        $beforeComma = preg_replace('/\b(?:s\.?tr\.?stat\.?|s\.?stat\.?|s\.?st\.?|sst|s\.?si\.?|m\.?si\.?|m\.?ec\.?dev\.?|m\.?e\.?k\.?k\.?|m\.?e\.?|m\.?a\.?|m\.?p\.?p\.?|m\.?s\.?e\.?|s\.?e\.?|s\.?p\.?|s\.?pd\.?|s\.?psi\.?|s\.?h\.?|s\.?t\.?|s\.?ikom\.?|a\.?md\.?(?:kom)?\.?)\b/i', '', $beforeComma);
        $clean = preg_replace('/[^a-z0-9\s]/i', ' ', $beforeComma);
        $clean = preg_replace('/\s+/', ' ', strtolower(trim($clean)));
        return $clean;
    }

    /**
     * Cek apakah user login ini cocok dengan string nama / NIP / username target (mendukung variasi gelar & sesi SSO).
     */
    public function matchesPersonIdentifier(?string $target): bool
    {
        $tRaw = trim((string) $target);
        if ($tRaw === '' || $tRaw === '-') {
            return false;
        }

        $tLower = strtolower($tRaw);
        $tNorm  = self::normalizePersonName($tRaw);

        $myNips = array_filter([
            trim((string) ($this->niplama ?? '')),
            trim((string) ($this->nipbaru ?? '')),
            trim((string) session('sso_user.nip', '')),
            trim((string) session('sso_user.nipbaru', '')),
        ], fn ($v) => $v !== '' && $v !== '-');

        foreach ($myNips as $nip) {
            if ($tRaw === $nip || str_contains($tRaw, $nip)) {
                return true;
            }
        }

        $myUsernames = array_filter([
            strtolower(trim((string) ($this->username ?? ''))),
            strtolower(trim((string) session('sso_user.username', ''))),
        ], fn ($v) => $v !== '');

        foreach ($myUsernames as $uname) {
            if ($tLower === $uname) {
                return true;
            }
        }

        $myNamesRaw = array_filter([
            trim((string) ($this->nama_lengkap ?? '')),
            trim((string) ($this->name ?? '')),
            trim((string) session('sso_user.nama', '')),
        ], fn ($v) => $v !== '');

        foreach ($myNamesRaw as $mRaw) {
            if (strcasecmp($mRaw, $tRaw) === 0) {
                return true;
            }
            $mNorm = self::normalizePersonName($mRaw);
            if ($mNorm !== '' && $tNorm !== '') {
                if ($mNorm === $tNorm) {
                    return true;
                }
                // Cocokkan bila salah satu mengandung nama penuh lainnya (minimal 2 kata / >= 6 karakter)
                if (strlen($mNorm) >= 6 && strlen($tNorm) >= 6 && (str_contains($mNorm, $tNorm) || str_contains($tNorm, $mNorm))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Cek apakah user login berhak menyetujui / menolak rapat atau kegiatan ini:
     * Super Admin / Admin, Pemimpin Rapat, atau Ketua Tim / Penanggung Jawab (PJ).
     */
    public function canApproveTask($task): bool
    {
        if (!$task) {
            return false;
        }
        if ($this->isAdmin() || \App\Support\SimpatiRoles::isSuperAdmin($this)) {
            return true;
        }
        $pemimpin = is_object($task) ? ($task->pemimpin ?? null) : ($task['pemimpin'] ?? null);
        $pj       = is_object($task) ? ($task->penanggung_jawab ?? null) : ($task['penanggung_jawab'] ?? null);

        return $this->matchesPersonIdentifier($pemimpin)
            || $this->matchesPersonIdentifier($pj);
    }

    /**
     * Cari User di database berdasarkan NIP lama, NIP baru, username, nama lengkap, atau variasi nama/gelar.
     */
    public static function findByIdentifier(?string $identifier, $allUsers = null): ?self
    {
        $raw = trim((string) $identifier);
        if ($raw === '' || $raw === '-') {
            return null;
        }

        $users = $allUsers ?? self::all();
        $rawLower = strtolower($raw);
        $rawNorm  = self::normalizePersonName($raw);

        // 1. Cocokkan persis berdasarkan NIP / username / nama_lengkap
        foreach ($users as $u) {
            if (!empty($u->niplama) && trim((string) $u->niplama) === $raw) {
                return $u;
            }
            if (!empty($u->nipbaru) && trim((string) $u->nipbaru) === $raw) {
                return $u;
            }
            if (!empty($u->username) && strtolower(trim((string) $u->username)) === $rawLower) {
                return $u;
            }
            if (!empty($u->nama_lengkap) && strcasecmp(trim((string) $u->nama_lengkap), $raw) === 0) {
                return $u;
            }
        }

        // 2. Cocokkan berdasarkan nama yang sudah dinormalisasi (abaikan variasi gelar S.ST. vs SST)
        if ($rawNorm !== '') {
            foreach ($users as $u) {
                $uNorm = self::normalizePersonName($u->nama_lengkap ?? '');
                if ($uNorm !== '' && $uNorm === $rawNorm) {
                    return $u;
                }
            }
            if (strlen($rawNorm) >= 6) {
                foreach ($users as $u) {
                    $uNorm = self::normalizePersonName($u->nama_lengkap ?? '');
                    if ($uNorm !== '' && strlen($uNorm) >= 6 && (str_contains($uNorm, $rawNorm) || str_contains($rawNorm, $uNorm))) {
                        return $u;
                    }
                }
            }
        }

        return null;
    }
}
