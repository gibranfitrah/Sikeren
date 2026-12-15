<?php

namespace App\Support;

use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengelolaan konten & hak akses edit Papan Narasi & Maklumat Pelayanan
 * pada Dashboard SIKEREN BPS Provinsi Sulawesi Tenggara.
 *
 * Hak akses edit:
 * - Super Admin / Admin Sistem
 * - Kepala BPS Provinsi Sulawesi Tenggara
 * - Pegawai Ahli Madya
 * - Pegawai Tim Bagian Umum (berdasarkan grup `Bagian Umum`, daftar resmi Provinsi, atau jabatan Bagian Umum)
 * - Sekretaris Pimpinan
 */
class PapanNarasiHelper
{
    public const TABLE = 'papan_narasis';
    public const STORAGE_FILENAME = 'papan_narasi.json';

    /**
     * Konten bawaan Papan Narasi & Maklumat Pelayanan (fallback default).
     */
    public static function defaultContent(): array
    {
        return [
            'judul_papan'    => 'Papan Narasi & Maklumat Pelayanan',
            'subjudul_papan' => 'BPS Provinsi Sulawesi Tenggara',

            // Tab 1: Narasi Kinerja
            'visi_badge'    => 'Visi BPS',
            'visi_judul'    => '"Penyedia Data Statistik Berkualitas untuk Indonesia Maju."',
            'visi_teks'     => 'Seluruh tim kerja BPS Provinsi Sulawesi Tenggara diimbau untuk senantiasa mengawal integritas metodologi sensus/survei, ketepatan waktu pengumpulan data lapangan, serta percepatan penyelesaian notulen rapat dan administrasi penugasan via SIKEREN.',
            'kartu_1_label' => 'Fokus Layanan',
            'kartu_1_judul' => 'PST Terpadu',
            'kartu_1_teks'  => '8 petugas/hari bersiaga melayani konsultasi statistik, rekomendasi data, dan perpustakaan digital.',
            'kartu_2_label' => 'Satu Data Indonesia',
            'kartu_2_judul' => 'Metadata & Sektoral',
            'kartu_2_teks'  => 'Memperkuat pembinaan statistik sektoral bagi OPD/instansi di seluruh Sulawesi Tenggara.',
            'kartu_3_label' => 'Disiplin Administrasi',
            'kartu_3_judul' => 'Notulen & SPJ Tepat',
            'kartu_3_teks'  => 'Agenda rapat & kegiatan selesai wajib diunggah notulen, presensi QR, dan laporan kegiatan.',

            // Tab 2: Maklumat Pelayanan
            'maklumat_judul'  => 'Maklumat Pelayanan BPS Prov. Sultra:',
            'maklumat_teks'   => '"Dengan ini, kami seluruh pimpinan dan pegawai BPS Provinsi Sulawesi Tenggara menyatakan sanggup menyelenggarakan pelayanan statistik sesuai standar pelayanan yang telah ditetapkan, dan apabila tidak menepati janji ini, kami siap menerima sanksi sesuai ketentuan peraturan perundang-undangan yang berlaku."',
            'maklumat_lokasi' => 'Ruang Pelayanan Statistik Terpadu (PST) Lantai 1 BPS Prov Sultra',

            // Tab 3: Core Values
            'nilai_badge'     => 'Nilai Inti',
            'nilai_teks'      => 'Insan BPS memegang teguh nilai inti PIA (Profesional, Integritas, Amanah) serta berorientasi pada ASN BerAKHLAK:',
            'berakhlak_items' => [
                'Berorientasi Pelayanan',
                'Akuntabel',
                'Kompeten',
                'Harmonis',
                'Loyal',
                'Adaptif',
                'Kolaboratif',
            ],

            'updated_by_name'  => null,
            'updated_at_label' => null,
        ];
    }

    /**
     * Cek apakah pegawai merupakan anggota Tim Bagian Umum.
     */
    public static function isTimBagianUmum(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $niplama = trim((string) ($user->niplama ?? ''));
        $nipbaru = trim((string) ($user->nipbaru ?? ''));

        // 1. Cek pada daftar resmi pegawai Provinsi unit 'Bagian Umum'
        if (class_exists(OfficialProvinsiRoster::class)) {
            foreach (OfficialProvinsiRoster::EMPLOYEES as $emp) {
                if (($emp['unit'] ?? '') !== 'Bagian Umum') {
                    continue;
                }
                if (($niplama !== '' && ($emp['niplama'] ?? '') === $niplama)
                    || ($nipbaru !== '' && ($emp['nipbaru'] ?? '') === $nipbaru)) {
                    return true;
                }
            }
        }

        // 2. Cek tabel `groups` (grup mengandung kata 'Umum', mis. 'Bagian Umum')
        try {
            if ($niplama !== '' && Schema::hasTable('groups')) {
                $inGroup = DB::table('groups')
                    ->where('niplama', $niplama)
                    ->where('grup', 'like', '%Umum%')
                    ->exists();
                if ($inGroup) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        // 3. Cek jabatan aktif di `users_jabatan` atau `role_label`
        try {
            $roleLower = strtolower(trim((string) ($user->role_label ?? '')));
            if (str_contains($roleLower, 'bagian umum')) {
                return true;
            }

            if (!empty($user->id) && Schema::hasTable('users_jabatan')) {
                $jabRow = DB::table('users_jabatan')
                    ->where('id_users', $user->id)
                    ->where('is_active', 1)
                    ->orderByDesc('id')
                    ->first();

                if ($jabRow) {
                    $nmJab = strtolower(trim((string) ($jabRow->nm_jabatan ?? '')));
                    $idOrg = trim((string) ($jabRow->id_organisasi ?? ''));
                    if (str_contains($nmJab, 'bagian umum') || $idOrg === '92100') {
                        return true;
                    }
                }
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        return false;
    }

    /**
     * Cek apakah user berhak mengedit Papan Narasi & Maklumat Pelayanan.
     */
    public static function canEdit(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        // Hormati mode uji role bila sedang aktif
        if (class_exists(SimpatiRoles::class)) {
            $testRole = SimpatiRoles::activeTestRole($user);
            if ($testRole !== null) {
                return in_array($testRole, ['super_admin', 'kepala_bps', 'madya', 'sekretaris', 'admin_sdm'], true);
            }
        }

        if ($user->isAdmin() || (class_exists(SimpatiRoles::class) && SimpatiRoles::isSuperAdmin($user))) {
            return true;
        }

        if (method_exists($user, 'isKepalaBps') && $user->isKepalaBps()) {
            return true;
        }

        if (method_exists($user, 'isPegawaiMadya') && $user->isPegawaiMadya()) {
            return true;
        }

        // Cek fallback roster jabatan Ahli Madya
        $niplama = trim((string) ($user->niplama ?? ''));
        if ($niplama !== '' && class_exists(OfficialProvinsiRoster::class)) {
            foreach (OfficialProvinsiRoster::EMPLOYEES as $emp) {
                if (($emp['niplama'] ?? '') === $niplama && str_contains(strtolower((string) ($emp['jabatan'] ?? '')), 'madya')) {
                    return true;
                }
            }
        }

        if (class_exists(SimpatiRoles::class) && SimpatiRoles::isSekretaris($user)) {
            return true;
        }

        if (self::isTimBagianUmum($user)) {
            return true;
        }

        return false;
    }

    /**
     * Label singkat alasan hak akses edit untuk ditampilkan di modal editor.
     */
    public static function editRoleLabel(?User $user): string
    {
        if (!$user) {
            return '';
        }
        if ($user->isAdmin() || (class_exists(SimpatiRoles::class) && SimpatiRoles::isSuperAdmin($user))) {
            return 'Super Admin';
        }
        if (method_exists($user, 'isKepalaBps') && $user->isKepalaBps()) {
            return 'Kepala BPS';
        }
        if (method_exists($user, 'isPegawaiMadya') && $user->isPegawaiMadya()) {
            return 'Pegawai Madya';
        }
        if (self::isTimBagianUmum($user)) {
            return 'Tim Bagian Umum';
        }
        if (class_exists(SimpatiRoles::class) && SimpatiRoles::isSekretaris($user)) {
            return 'Sekretaris Pimpinan';
        }
        return 'Admin';
    }

    /**
     * Ambil konten Papan Narasi aktif (DB -> fallback JSON -> default).
     */
    public static function get(): array
    {
        $defaults = self::defaultContent();
        $stored = null;

        // 1. Coba baca dari tabel database
        try {
            if (Schema::hasTable(self::TABLE)) {
                $row = DB::table(self::TABLE)->orderByDesc('id')->first();
                if ($row && !empty($row->payload)) {
                    $decoded = json_decode((string) $row->payload, true);
                    if (is_array($decoded)) {
                        $stored = $decoded;
                        if (empty($stored['updated_by_name']) && !empty($row->updated_by_name)) {
                            $stored['updated_by_name'] = $row->updated_by_name;
                        }
                        if (empty($stored['updated_at_label']) && !empty($row->updated_at)) {
                            $stored['updated_at_label'] = Carbon::parse($row->updated_at)
                                ->timezone('Asia/Makassar')
                                ->locale('id')
                                ->translatedFormat('d M Y, H:i') . ' WITA';
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            // fallback ke file JSON
        }

        // 2. Fallback file JSON lokal (bekerja langsung sebelum migrate dijalankan)
        if ($stored === null) {
            $jsonPath = storage_path('app/' . self::STORAGE_FILENAME);
            if (is_file($jsonPath)) {
                $raw = @file_get_contents($jsonPath);
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                if (is_array($decoded)) {
                    $stored = $decoded;
                }
            }
        }

        if (!is_array($stored)) {
            return $defaults;
        }

        return self::normalizePayload($stored, $defaults);
    }

    /**
     * Simpan perubahan konten Papan Narasi ke DB (jika tabel ada) dan JSON fallback.
     */
    public static function save(array $input, ?User $actor = null): array
    {
        $defaults = self::defaultContent();
        $normalized = self::normalizePayload($input, $defaults);

        $nowWita = Carbon::now('Asia/Makassar');
        $actorName = $actor
            ? trim((string) ($actor->nama_lengkap ?: $actor->username ?: 'Pegawai'))
            : 'Admin';

        $normalized['updated_by_name']  = $actorName;
        $normalized['updated_at_label'] = $nowWita->copy()->locale('id')->translatedFormat('d M Y, H:i') . ' WITA';

        $encoded = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        // 1. Simpan ke database jika tabel sudah ada
        try {
            if (Schema::hasTable(self::TABLE)) {
                $now = now();
                $exists = DB::table(self::TABLE)->where('id', 1)->exists();
                $record = [
                    'payload'         => $encoded,
                    'updated_by'      => $actor ? (int) $actor->id : null,
                    'updated_by_name' => $actorName,
                    'updated_at'      => $now,
                ];
                if ($exists) {
                    DB::table(self::TABLE)->where('id', 1)->update($record);
                } else {
                    $record['id'] = 1;
                    $record['created_at'] = $now;
                    DB::table(self::TABLE)->insert($record);
                }
            }
        } catch (\Throwable $e) {
            // lanjut simpan fallback JSON
        }

        // 2. Simpan juga ke storage JSON fallback agar selalu tersinkronisasi
        try {
            $jsonPath = storage_path('app/' . self::STORAGE_FILENAME);
            $dir = dirname($jsonPath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($jsonPath, $encoded);
        } catch (\Throwable $e) {
            // abaikan jika storage read-only
        }

        return $normalized;
    }

    /**
     * Reset konten Papan Narasi kembali ke bawaan default.
     */
    public static function reset(): array
    {
        try {
            if (Schema::hasTable(self::TABLE)) {
                DB::table(self::TABLE)->delete();
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        try {
            $jsonPath = storage_path('app/' . self::STORAGE_FILENAME);
            if (is_file($jsonPath)) {
                @unlink($jsonPath);
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        return self::defaultContent();
    }

    /**
     * Normalisasi seluruh field input agar aman dan konsisten.
     */
    protected static function normalizePayload(array $input, array $defaults): array
    {
        $textKeys = [
            'judul_papan',
            'subjudul_papan',
            'visi_badge',
            'visi_judul',
            'visi_teks',
            'kartu_1_label',
            'kartu_1_judul',
            'kartu_1_teks',
            'kartu_2_label',
            'kartu_2_judul',
            'kartu_2_teks',
            'kartu_3_label',
            'kartu_3_judul',
            'kartu_3_teks',
            'maklumat_judul',
            'maklumat_teks',
            'maklumat_lokasi',
            'nilai_badge',
            'nilai_teks',
        ];

        $result = $defaults;
        foreach ($textKeys as $k) {
            if (array_key_exists($k, $input)) {
                $val = trim(strip_tags((string) $input[$k]));
                $result[$k] = $val !== '' ? $val : $defaults[$k];
            }
        }

        // Normalisasi daftar Core Values (bisa array atau string pisah baris/koma)
        if (array_key_exists('berakhlak_items', $input)) {
            $rawItems = $input['berakhlak_items'];
            if (is_string($rawItems)) {
                $rawItems = preg_split('/[\r\n,]+/', $rawItems) ?: [];
            }
            if (is_array($rawItems)) {
                $cleanItems = [];
                foreach ($rawItems as $item) {
                    $s = trim(strip_tags((string) $item));
                    if ($s !== '') {
                        $cleanItems[] = $s;
                    }
                }
                $result['berakhlak_items'] = !empty($cleanItems) ? array_values(array_slice($cleanItems, 0, 14)) : $defaults['berakhlak_items'];
            }
        }

        $result['updated_by_name']  = !empty($input['updated_by_name']) ? trim((string) $input['updated_by_name']) : null;
        $result['updated_at_label'] = !empty($input['updated_at_label']) ? trim((string) $input['updated_at_label']) : null;

        return $result;
    }
}
