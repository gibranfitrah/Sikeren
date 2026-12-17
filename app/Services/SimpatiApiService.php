<?php

namespace App\Services;

use App\User;
use App\users_jabatan;
use App\group;
use App\master_group;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Exception;

class SimpatiApiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = self::normalizeBaseUrl(config('services.simpati.base_url', 'http://127.0.0.1:3000'));
        $this->apiKey  = config('services.simpati.api_key', 'si-ke-ren74_K9xM2pL8vR5wQ1zY4tN7bC0jF3hG6dS8aE1uW4iO9qX2zV5mP0');
        $this->timeout = (int) config('services.simpati.timeout', 15);
    }

    /**
     * Normalisasi Base URL agar tidak gagal hanya karena trailing slash,
     * spasi, atau perbedaan localhost vs 127.0.0.1.
     * "localhost" dinormalkan ke "127.0.0.1" agar stabil di Windows
     * (menghindari masalah resolusi IPv6 ::1 vs IPv4).
     */
    public static function normalizeBaseUrl(?string $baseUrl): string
    {
        $baseUrl = trim((string) $baseUrl);
        if ($baseUrl === '') {
            return 'http://127.0.0.1:3000';
        }
        $baseUrl = rtrim($baseUrl, '/');
        // Normalkan host localhost -> 127.0.0.1 (port & path dipertahankan)
        $parts = parse_url($baseUrl);
        if (!empty($parts['host']) && strtolower($parts['host']) === 'localhost') {
            $parts['host'] = '127.0.0.1';
            $scheme = ($parts['scheme'] ?? 'http') . '://';
            $auth = '';
            if (!empty($parts['user'])) {
                $auth = $parts['user'];
                if (!empty($parts['pass'])) {
                    $auth .= ':' . $parts['pass'];
                }
                $auth .= '@';
            }
            $port = isset($parts['port']) ? ':' . $parts['port'] : '';
            $path = $parts['path'] ?? '';
            $query = isset($parts['query']) ? '?' . $parts['query'] : '';
            $baseUrl = $scheme . $auth . $parts['host'] . $port . $path . $query;
        }
        return $baseUrl;
    }

    public function setConfig(string $baseUrl, string $apiKey, int $timeout = 15): self
    {
        $this->baseUrl = self::normalizeBaseUrl($baseUrl);
        $this->apiKey  = trim($apiKey);
        $this->timeout = $timeout > 0 ? $timeout : 15;
        return $this;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    /**
     * Get pre-configured HTTP client with SIMPATI API key header.
     */
    protected function client()
    {
        return Http::withHeaders([
            'x-api-key' => $this->apiKey,
            'Accept'    => 'application/json',
        ])->connectTimeout(5)->timeout($this->timeout)->retry(1, 300);
    }

    /**
     * Format friendly error message for users.
     */
    protected function formatErrorMessage(Exception $e, string $endpoint): string
    {
        $msg = $e->getMessage();
        if (str_contains($msg, 'Failed to connect') || str_contains($msg, 'cURL error 7') || str_contains($msg, 'Connection refused') || str_contains($msg, 'Couldn\'t connect to server')) {
            return "Tidak dapat menjangkau server SIMPATI di ({$this->baseUrl}). Jalankan dulu mock server dengan 'npm run simpati' (atau 'node simpati-server.js') di terminal terpisah, lalu pastikan SIMPATI_API_BASE_URL di .env sudah benar.";
        }
        if (str_contains($msg, 'timed out') || str_contains($msg, 'cURL error 28')) {
            return "Koneksi ke SIMPATI timeout setelah {$this->timeout} detik di {$this->baseUrl}{$endpoint}. Pastikan server SIMPATI tidak sedang mengalami kendala / port tidak diblokir firewall.";
        }
        if (str_contains($msg, '401') || str_contains($msg, 'Unauthorized')) {
            return "Akses ditolak (401 Unauthorized). Pastikan API Key valid dan memiliki hak akses 'read:pegawai'.";
        }
        if (str_contains($msg, '404') || str_contains($msg, 'Not Found')) {
            return "Endpoint {$endpoint} tidak ditemukan di server SIMPATI (404 Not Found).";
        }
        return "Error saat mengakses {$endpoint}: " . $msg;
    }

    /**
     * Test connection to SIMPATI API.
     */
    public function testConnection(): array
    {
        try {
            // 0) Probe cepat tanpa auth: pastikan host/port bisa dijangkau.
            // Membedakan "server mati" vs "API key salah".
            try {
                $health = Http::acceptJson()->connectTimeout(3)->timeout(5)->get("{$this->baseUrl}/health");
                // Jika health 200 tapi endpoint auth gagal nanti, berarti server hidup.
                // Jika health gagal koneksi, langsung kembalikan pesan jelas tanpa retry lama.
            } catch (Exception $healthEx) {
                $hmsg = $healthEx->getMessage();
                if (str_contains($hmsg, 'Failed to connect') || str_contains($hmsg, 'cURL error 7') || str_contains($hmsg, 'Connection refused') || str_contains($hmsg, 'Couldn\'t connect')) {
                    return [
                        'success' => false,
                        'status'  => 503,
                        'message' => "Tidak dapat menjangkau server SIMPATI di ({$this->baseUrl}). Jalankan dulu 'npm run simpati' di terminal terpisah, lalu uji lagi. Detail: server tidak merespon /health.",
                        'raw'     => null,
                    ];
                }
                // Selain connection-refused, lanjut ke tes auth resmi.
            }

            $url = "{$this->baseUrl}/api/public/pegawai";
            $response = $this->client()->get($url);

            if ($response->successful()) {
                $json = $response->json();
                $data = $json['data'] ?? [];
                return [
                    'success'    => true,
                    'status'     => $response->status(),
                    'message'    => 'Berhasil terhubung ke SIMPATI API.',
                    'data_count' => is_array($data) ? count($data) : 0,
                    'raw'        => $json,
                ];
            }

            $errMsg = $response->json('error') ?? $response->body() ?? 'HTTP ' . $response->status();
            return [
                'success' => false,
                'status'  => $response->status(),
                'message' => 'SIMPATI API merespon: ' . $errMsg,
                'raw'     => $response->json() ?? $response->body(),
            ];
        } catch (Exception $e) {
            Log::error('SIMPATI API connection test error: ' . $e->getMessage());
            return [
                'success' => false,
                'status'  => 500,
                'message' => $this->formatErrorMessage($e, '/api/public/pegawai'),
                'raw'     => null,
            ];
        }
    }

    /**
     * 1) GET /api/public/pegawai
     */
    public function getPegawai(?string $idSatker = null): array
    {
        $url = "{$this->baseUrl}/api/public/pegawai";
        $params = [];
        if ($idSatker !== null) {
            $params['id_satker'] = $idSatker;
        }

        try {
            $response = $this->client()->get($url, $params);

            if (!$response->successful()) {
                $err = $response->json('error') ?? $response->body() ?? 'HTTP ' . $response->status();
                throw new Exception($err);
            }

            $json = $response->json();
            if (isset($json['data']) && is_array($json['data'])) {
                return $json['data'];
            }
            if (isset($json['pegawai']) && is_array($json['pegawai'])) {
                return $json['pegawai'];
            }
            if (is_array($json) && array_is_list($json)) {
                return $json;
            }
            return [];
        } catch (Exception $e) {
            throw new Exception($this->formatErrorMessage($e, '/api/public/pegawai'));
        }
    }

    /**
     * 2) GET /api/public/pegawai/{niplama}
     */
    public function getPegawaiByNip(string $niplama): ?array
    {
        $url = "{$this->baseUrl}/api/public/pegawai/" . urlencode($niplama);
        try {
            $response = $this->client()->get($url);

            if ($response->status() === 404) {
                return null;
            }

            if (!$response->successful()) {
                $err = $response->json('error') ?? $response->body() ?? 'HTTP ' . $response->status();
                throw new Exception($err);
            }

            $json = $response->json();
            return $json['data'] ?? null;
        } catch (Exception $e) {
            throw new Exception($this->formatErrorMessage($e, '/api/public/pegawai/' . $niplama));
        }
    }

    /**
     * 3) GET /api/public/tim-kerja
     */
    public function getTimKerja(?string $idSatker = null, ?string $nmTim = null): array
    {
        $url = "{$this->baseUrl}/api/public/tim-kerja";
        $params = [];
        if ($idSatker !== null) {
            $params['id_satker'] = $idSatker;
        }
        if ($nmTim !== null) {
            $params['nm_tim'] = $nmTim;
        }

        try {
            $response = $this->client()->get($url, $params);

            if (!$response->successful()) {
                $err = $response->json('error') ?? $response->body() ?? 'HTTP ' . $response->status();
                throw new Exception($err);
            }

            $json = $response->json();
            if (isset($json['tims']) && is_array($json['tims'])) {
                return $json['tims'];
            }
            if (isset($json['data']) && is_array($json['data'])) {
                return $json['data'];
            }
            if (is_array($json) && array_is_list($json)) {
                return $json;
            }
            return [];
        } catch (Exception $e) {
            throw new Exception($this->formatErrorMessage($e, '/api/public/tim-kerja'));
        }
    }

    /**
     * Core Sync Processing dari array data pegawai dan tim
     */
    public function syncFromPayload(array $pegawaiList, array $timList, ?string $targetSatker = null): array
    {
        // 0. Filter per SATKER jika parameter spesifik diberikan dan bukan 'all'
        if ($targetSatker !== null && $targetSatker !== '' && $targetSatker !== 'all') {
            $pegawaiList = array_values(array_filter($pegawaiList, function ($p) use ($targetSatker) {
                return (string)($p['id_satker'] ?? '') === (string)$targetSatker;
            }));

            $timList = array_values(array_filter($timList, function ($t) use ($targetSatker) {
                return empty($t['id_satker']) || (string)$t['id_satker'] === (string)$targetSatker;
            }));
        }

        $summary = [
            'success'              => false,
            'pegawai_created'      => 0,
            'pegawai_updated'      => 0,
            'pegawai_total'        => count($pegawaiList),
            'pindah_satker_count'  => 0,
            'pindah_satker_list'   => [],
            'tim_created'          => 0,
            'tim_total'            => count($timList),
            'anggota_synced'       => 0,
            'multi_tim_members'    => 0,
            'target_satker'        => $targetSatker ?: 'Semua Satker',
            'errors'               => [],
        ];

        // Cache column lists to prevent SQL Column not found errors
        $userJabatanCols = Schema::getColumnListing('users_jabatan');
        $masterGroupCols = Schema::getColumnListing('master_groups');
        $groupCols       = Schema::getColumnListing('groups');

        // 1. Sinkronisasi Data Pegawai -> users & users_jabatan (dengan deteksi Pindah SATKER)
        foreach ($pegawaiList as $item) {
            try {
                $niplama  = trim((string) ($item['niplama'] ?? $item['nip_lama'] ?? $item['nip'] ?? ''));
                $nipbaru  = trim((string) ($item['nipbaru'] ?? $item['nip_baru'] ?? ''));
                $email    = trim((string) ($item['email'] ?? ''));
                $nama     = trim((string) ($item['nama_lengkap'] ?? $item['nama'] ?? $item['name'] ?? ''));
                $jabatan  = trim((string) ($item['nm_jabatan'] ?? $item['jabatan'] ?? ''));
                $idSatker = $item['id_satker'] ?? $item['satker_id'] ?? $item['kode_satker'] ?? null;
                $nmSatker = $item['nm_satker'] ?? $item['nama_satker'] ?? null;
                if ($idSatker === null && $targetSatker !== null && $targetSatker !== '' && $targetSatker !== 'all') {
                    $idSatker = $targetSatker;
                }

                if (empty($niplama) && empty($email) && empty($nama)) {
                    continue;
                }

                // Cari user yang sudah ada
                $user = null;
                if (!empty($niplama)) {
                    $user = User::where('niplama', $niplama)->first();
                }
                if (!$user && !empty($nipbaru)) {
                    $user = User::where('nipbaru', $nipbaru)->first();
                }
                if (!$user && !empty($email)) {
                    $user = User::where('email', $email)->first();
                }

                // Cek status Pindah SATKER
                $isPindahSatker = false;
                $oldSatker = null;

                if ($user) {
                    $existingJabatan = DB::table('users_jabatan')
                        ->where('id_users', $user->id)
                        ->orderBy('id', 'desc')
                        ->first();

                    if ($existingJabatan && !empty($existingJabatan->id_satker)) {
                        $oldSatker = $existingJabatan->id_satker;
                        if (!empty($idSatker) && (string)$oldSatker !== (string)$idSatker) {
                            $isPindahSatker = true;
                        }
                    }

                    if (!$user->isAdmin()) {
                        $user->nama_lengkap = $nama ?: $user->nama_lengkap;
                        if (!empty($niplama) && $user->niplama !== $niplama) {
                            $dupLama = User::where('niplama', $niplama)->where('id', '!=', $user->id)->first();
                            if ($dupLama) {
                                DB::table('users')->where('id', $dupLama->id)->update(['niplama' => 'D' . $dupLama->id]);
                            }
                            $user->niplama = $niplama;
                        }
                        if (!empty($nipbaru) && $user->nipbaru !== $nipbaru) {
                            $dupBaru = User::where('nipbaru', $nipbaru)->where('id', '!=', $user->id)->first();
                            if ($dupBaru) {
                                DB::table('users')->where('id', $dupBaru->id)->update(['nipbaru' => 'DUP_' . $dupBaru->id]);
                            }
                            $user->nipbaru = $nipbaru;
                        }
                        if (!empty($email) && $user->email !== $email && !User::where('email', $email)->where('id', '!=', $user->id)->exists()) {
                            $user->email = $email;
                        }
                        if (empty($user->token_id)) {
                            $user->token_id = md5($niplama . time() . Str::random(10));
                        }
                        $user->save();
                        $summary['pegawai_updated']++;
                    }
                } else {
                    $username = !empty($niplama) ? $niplama : (explode('@', $email)[0] ?? 'user_' . time());
                    
                    $user = new User();
                    $user->nama_lengkap = $nama;
                    $user->username     = $username;
                    $user->niplama      = $niplama;
                    $user->nipbaru      = $nipbaru;
                    $user->email        = $email ?: ($niplama ? $niplama . '@bps.go.id' : 'user_' . time() . '@bps.go.id');
                    $user->password     = Hash::make($niplama ?: 'password');
                    $user->token_id     = md5($niplama . time() . Str::random(10));
                    $user->save();
                    $summary['pegawai_created']++;
                }

                // Jika dari payload SIMPATI ditandai is_pindahsatker = 1
                if (!empty($item['is_pindahsatker']) && $item['is_pindahsatker'] == 1) {
                    $isPindahSatker = true;
                    if (empty($oldSatker) && !empty($item['satker_asal'])) {
                        $oldSatker = $item['satker_asal'];
                    }
                }

                // Handle Peringatan Pindah Satker -> Notifikasi Admin
                if ($isPindahSatker) {
                    $summary['pindah_satker_count']++;
                    $summary['pindah_satker_list'][] = [
                        'nama'        => $nama,
                        'niplama'     => $niplama,
                        'satker_asal' => $oldSatker ?: ($item['satker_asal'] ?? 'Satker Sebelumnya'),
                        'satker_baru' => $idSatker ?: 'Satker Baru',
                        'catatan'     => $item['catatan_mutasi'] ?? 'Terdeteksi mutasi/pindah satker dari SIMPATI.',
                    ];

                    // Buat Notifikasi Error/Peringatan ke Admin Sistem
                    $admins = User::where('username', 'admin')
                        ->orWhere('email', 'LIKE', '%admin%')
                        ->get();

                    foreach ($admins as $admin) {
                        // Hindari notifikasi ganda unread untuk pegawai yang sama dalam 24 jam
                        $alreadyNotified = DB::table('notifications')
                            ->where('notifiable_id', $admin->id)
                            ->whereNull('read_at')
                            ->where('data', 'LIKE', '%' . $niplama . '%')
                            ->where('data', 'LIKE', '%Pindah SATKER%')
                            ->exists();

                        if (!$alreadyNotified) {
                            DB::table('notifications')->insert([
                                'id'              => (string) Str::uuid(),
                                'type'            => 'App\Notifications\PegawaiStatusNotification',
                                'notifiable_type' => 'App\User',
                                'notifiable_id'   => $admin->id,
                                'data'            => json_encode([
                                    'judul'       => 'Peringatan: Status Pegawai Pindah SATKER',
                                    'pesan'       => "Pegawai {$nama} (NIP: {$niplama}) terdeteksi Pindah SATKER (dari " . ($oldSatker ?: 'Satker Lama') . " ke " . ($idSatker ?: 'Satker Baru') . "). Status kepegawaian memerlukan verifikasi.",
                                    'url'         => '/admin/simpati',
                                    'id_satker'   => $idSatker,
                                    'niplama'     => $niplama,
                                    'status'      => 'error_pindah_satker',
                                ]),
                                'read_at'         => null,
                                'created_at'      => now(),
                                'updated_at'      => now(),
                            ]);
                        }
                    }
                }

                // Update users_jabatan (hanya kolom yang ada di database)
                if ($user && (!empty($jabatan) || !empty($idSatker))) {
                    $jabatanData = [];
                    if (in_array('id_users', $userJabatanCols)) {
                        $jabatanData['id_users'] = $user->id;
                    }
                    if (in_array('nm_jabatan', $userJabatanCols)) {
                        $jabatanData['nm_jabatan'] = $jabatan;
                    }
                    if (in_array('id_satker', $userJabatanCols)) {
                        $jabatanData['id_satker'] = $idSatker;
                    }
                    if (in_array('nm_satker', $userJabatanCols)) {
                        $jabatanData['nm_satker'] = $nmSatker;
                    }
                    if (in_array('is_pindahsatker', $userJabatanCols)) {
                        $jabatanData['is_pindahsatker'] = $isPindahSatker ? 1 : 0;
                    }
                    if (in_array('is_active', $userJabatanCols)) {
                        $jabatanData['is_active'] = 1;
                    }
                    if (in_array('updated_at', $userJabatanCols)) {
                        $jabatanData['updated_at'] = now();
                    }

                    if (!empty($jabatanData)) {
                        $existingJabatan = DB::table('users_jabatan')
                            ->where('id_users', $user->id)
                            ->orderBy('id', 'desc')
                            ->first();

                        if ($existingJabatan) {
                            DB::table('users_jabatan')
                                ->where('id', $existingJabatan->id)
                                ->update($jabatanData);
                        } else {
                            if (in_array('created_at', $userJabatanCols)) {
                                $jabatanData['created_at'] = now();
                            }
                            DB::table('users_jabatan')->insert($jabatanData);
                        }
                    }
                }
            } catch (Exception $e) {
                $summary['errors'][] = "Error data pegawai ({$item['nama_lengkap']}): " . $e->getMessage();
            }
        }

        // 2. Sinkronisasi Tim Kerja -> master_groups & groups (Mendukung Anggota Punya Lebih dari 1 Tim)
        foreach ($timList as $tim) {
            try {
                $nmTim = trim($tim['nm_tim'] ?? '');
                if (empty($nmTim)) {
                    continue;
                }

                // Cek apakah tim sudah ada di master_groups
                $existingGroup = DB::table('master_groups')->where('grup', $nmTim)->first();
                if (!$existingGroup) {
                    $insertGroup = ['grup' => $nmTim];
                    if (in_array('created_at', $masterGroupCols)) {
                        $insertGroup['created_at'] = now();
                    }
                    if (in_array('updated_at', $masterGroupCols)) {
                        $insertGroup['updated_at'] = now();
                    }
                    DB::table('master_groups')->insert($insertGroup);
                    $summary['tim_created']++;
                }

                $anggotaList = $tim['anggota'] ?? [];
                foreach ($anggotaList as $agt) {
                    $nipAgt = trim($agt['niplama'] ?? '');
                    if (empty($nipAgt)) {
                        continue;
                    }

                    // Tambahkan anggota ke grup ini jika belum ada (multi-tim safe)
                    $groupRel = DB::table('groups')
                        ->where('niplama', $nipAgt)
                        ->where('grup', $nmTim)
                        ->first();

                    if (!$groupRel) {
                        $insertAgt = [
                            'niplama' => $nipAgt,
                            'grup'    => $nmTim,
                        ];
                        if (in_array('created_at', $groupCols)) {
                            $insertAgt['created_at'] = now();
                        }
                        if (in_array('updated_at', $groupCols)) {
                            $insertAgt['updated_at'] = now();
                        }
                        DB::table('groups')->insert($insertAgt);
                    }
                    $summary['anggota_synced']++;
                }
            } catch (Exception $e) {
                $summary['errors'][] = "Error tim ({$tim['nm_tim']}): " . $e->getMessage();
            }
        }

        // Hitung jumlah pegawai yang memiliki lebih dari 1 tim
        $multiTimUsers = DB::table('groups')
            ->select('niplama', DB::raw('count(grup) as total_tim'))
            ->groupBy('niplama')
            ->having('total_tim', '>', 1)
            ->get();
        $summary['multi_tim_members'] = $multiTimUsers->count();

        $summary['success'] = true;
        return $summary;
    }

    /**
     * Sinkronisasi live dari SIMPATI API ke database SIKEREN
     */
    public function syncAll(?string $idSatker = null): array
    {
        try {
            $pegawaiList = $this->getPegawai($idSatker && $idSatker !== 'all' ? $idSatker : null);
            $timList     = $this->getTimKerja($idSatker && $idSatker !== 'all' ? $idSatker : null);

            return $this->syncFromPayload($pegawaiList, $timList, $idSatker);
        } catch (Exception $e) {
            Log::error('SIMPATI live sync failed: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors'  => [$e->getMessage()],
            ];
        }
    }

    /**
     * RESET & SINKRONISASI PENUH PEGAWAI PROVINSI (7400) DARI API SIMPATI.
     * - Menarik daftar pegawai resmi Satker Provinsi (7400) & Tim Kerja dari SIMPATI API.
     * - Membatalkan operasi secara aman jika API gagal / mengembalikan data kosong.
     * - Memastikan seluruh pegawai non-Provinsi / Kab-Kota / pegawai lama yang tidak ada di API SIMPATI 7400
     *   dinonaktifkan (is_active = 0) dan dibersihkan dari daftar pegawai aktif Provinsi, tim kerja, serta tabel users (bila aman).
     */
    public function resetAndSyncFromSimpati(string $targetSatker = '7400', bool $pruneNonMatchingUsers = true): array
    {
        $targetSatker = trim($targetSatker) ?: User::PROVINSI_SATKER_CODE;

        try {
            $rawPegawai = $this->getPegawai($targetSatker);
            $rawTims    = [];
            try {
                $rawTims = $this->getTimKerja($targetSatker);
            } catch (Exception $e) {
                Log::warning('SIMPATI resetAndSync: tim-kerja endpoint skipped: ' . $e->getMessage());
            }

            // Filter ketat hanya pegawai dengan id_satker == $targetSatker (jika field id_satker tersedia)
            $pegawaiList = array_values(array_filter($rawPegawai, function ($p) use ($targetSatker) {
                $sat = trim((string) ($p['id_satker'] ?? $p['satker_id'] ?? $p['kode_satker'] ?? ''));
                return $sat === '' || $sat === $targetSatker;
            }));

            if (count($pegawaiList) === 0) {
                return [
                    'success' => false,
                    'message' => "API SIMPATI tidak mengembalikan data pegawai untuk Satker {$targetSatker} (0 data). Reset dibatalkan demi keamanan data yang sudah ada.",
                    'errors'  => ["0 data pegawai dari API SIMPATI ({$this->baseUrl})."],
                ];
            }

            // Pastikan tiap item memiliki id_satker = $targetSatker
            foreach ($pegawaiList as &$pItem) {
                $pItem['id_satker'] = $targetSatker;
                if (empty($pItem['nm_satker']) && $targetSatker === '7400') {
                    $pItem['nm_satker'] = 'BPS Provinsi Sulawesi Tenggara';
                }
            }
            unset($pItem);

            // Reset tim kerja sebelum mengisi ulang jika payload tim dari SIMPATI tersedia
            $timList = array_values(array_filter($rawTims, function ($t) use ($targetSatker) {
                $sat = trim((string) ($t['id_satker'] ?? $t['satker_id'] ?? ''));
                return $sat === '' || $sat === $targetSatker;
            }));
            if (count($timList) > 0 && Schema::hasTable('groups')) {
                DB::table('groups')->delete();
            }

            // 1. Sinkronkan seluruh pegawai & tim resmi dari API SIMPATI
            $summary = $this->syncFromPayload($pegawaiList, $timList, $targetSatker);
            if (empty($summary['success'])) {
                return $summary;
            }

            // 2. Kumpulkan seluruh ID & NIP pegawai resmi yang berasal dari API SIMPATI Satker 7400
            $syncedNips = [];
            $syncedNipBarus = [];
            $syncedEmails = [];
            foreach ($pegawaiList as $p) {
                $n1 = trim((string) ($p['niplama'] ?? $p['nip_lama'] ?? $p['nip'] ?? ''));
                $n2 = trim((string) ($p['nipbaru'] ?? $p['nip_baru'] ?? ''));
                $em = strtolower(trim((string) ($p['email'] ?? '')));
                if ($n1 !== '') $syncedNips[] = $n1;
                if ($n2 !== '') $syncedNipBarus[] = $n2;
                if ($em !== '') $syncedEmails[] = $em;
            }

            $syncedUsers = User::where(function ($q) use ($syncedNips, $syncedNipBarus, $syncedEmails) {
                if (!empty($syncedNips)) {
                    $q->orWhereIn('niplama', $syncedNips);
                }
                if (!empty($syncedNipBarus)) {
                    $q->orWhereIn('nipbaru', $syncedNipBarus);
                }
                if (!empty($syncedEmails)) {
                    $q->orWhereIn(DB::raw('LOWER(email)'), $syncedEmails);
                }
            })->get(['id', 'niplama']);

            $syncedUserIds = $syncedUsers->pluck('id')->map(fn ($id) => (int) $id)->all();
            $syncedAllNips = array_values(array_unique(array_filter(array_merge(
                $syncedNips,
                $syncedUsers->pluck('niplama')->all()
            ))));

            // Pastikan seluruh pegawai hasil sync 7400 memiliki tepat 1 jabatan aktif (terbaru) = 7400
            $ujCols = Schema::hasTable('users_jabatan') ? Schema::getColumnListing('users_jabatan') : [];
            if (!empty($syncedUserIds) && !empty($ujCols)) {
                foreach ($syncedUserIds as $uid) {
                    $latestId = DB::table('users_jabatan')
                        ->where('id_users', $uid)
                        ->orderBy('id', 'desc')
                        ->value('id');
                    if ($latestId) {
                        if (in_array('is_active', $ujCols)) {
                            DB::table('users_jabatan')
                                ->where('id_users', $uid)
                                ->where('id', '!=', $latestId)
                                ->update(['is_active' => 0]);
                        }
                        $upd = ['id_satker' => $targetSatker];
                        if (in_array('is_active', $ujCols)) $upd['is_active'] = 1;
                        if (in_array('is_pindahsatker', $ujCols)) $upd['is_pindahsatker'] = 0;
                        DB::table('users_jabatan')->where('id', $latestId)->update($upd);
                    }
                }
            }

            // 3. Cari seluruh user lama / Kab-Kota yang TIDAK termasuk pegawai Provinsi dari API SIMPATI
            $nonProvUsers = User::allBpsStaff()
                ->when(!empty($syncedUserIds), fn ($q) => $q->whereNotIn('users.id', $syncedUserIds))
                ->get(['users.id', 'users.niplama', 'users.nama_lengkap']);

            $nonProvIds  = $nonProvUsers->pluck('id')->map(fn ($id) => (int) $id)->all();
            $nonProvNips = $nonProvUsers->pluck('niplama')->filter()->values()->all();

            $deactivatedCount = 0;
            $deletedCount     = 0;

            if (!empty($nonProvIds)) {
                // Nonaktifkan seluruh users_jabatan milik pegawai non-Provinsi agar 100% tidak muncul di Provinsi
                if (!empty($ujCols)) {
                    $deactPayload = [];
                    if (in_array('is_active', $ujCols)) {
                        $deactPayload['is_active'] = 0;
                    }
                    if (in_array('updated_at', $ujCols)) {
                        $deactPayload['updated_at'] = now();
                    }
                    if (!empty($deactPayload)) {
                        DB::table('users_jabatan')
                            ->whereIn('id_users', $nonProvIds)
                            ->update($deactPayload);
                    }
                    if (in_array('is_pindahsatker', $ujCols)) {
                        DB::table('users_jabatan')
                            ->whereIn('id_users', $nonProvIds)
                            ->where('id_satker', $targetSatker)
                            ->update(['is_pindahsatker' => 1]);
                    }
                }
                $deactivatedCount = count($nonProvIds);

                // Bersihkan keanggotaan tim kerja (groups) milik pegawai non-Provinsi
                if (!empty($nonProvNips) && Schema::hasTable('groups')) {
                    DB::table('groups')->whereIn('niplama', $nonProvNips)->delete();
                }

                // Pertahankan penuh seluruh data Petugas Layanan (PST, PPID, Satpam, CS) & Role Admin!
                // Opsional: hapus baris users Kab/Kota yang tidak memegang role admin / petugas layanan dan tidak terikat FK aktif
                if ($pruneNonMatchingUsers) {
                    $protectedAdminIds = Schema::hasTable('simpati_admin_roles')
                        ? DB::table('simpati_admin_roles')->pluck('user_id')->map(fn ($id) => (int) $id)->all()
                        : [];
                    $protectedPetugasIds = Schema::hasTable('petugas_layanans')
                        ? DB::table('petugas_layanans')->whereNotNull('user_id')->pluck('user_id')->map(fn ($id) => (int) $id)->all()
                        : [];
                    $protectedIds = array_values(array_unique(array_merge($protectedAdminIds, $protectedPetugasIds)));

                    foreach ($nonProvIds as $npId) {
                        if (in_array($npId, $protectedIds, true)) {
                            continue;
                        }
                        try {
                            if (Schema::hasTable('users_jabatan')) {
                                DB::table('users_jabatan')->where('id_users', $npId)->delete();
                            }
                            DB::table('users')->where('id', $npId)->delete();
                            $deletedCount++;
                        } catch (\Throwable $e) {
                            // Jika masih terikat data historis (presensi/penugasan), tetap aman tersimpan sebagai non-aktif (is_active = 0)
                        }
                    }
                }
            }

            User::clearProvinsiFilterCache();

            $summary['reset_mode']           = true;
            $summary['non_prov_deactivated'] = $deactivatedCount;
            $summary['non_prov_deleted']     = $deletedCount;
            $summary['active_prov_total']    = count($syncedUserIds);
            $summary['message'] = "Reset & sinkronisasi Provinsi ({$targetSatker}) dari API SIMPATI selesai! "
                . count($syncedUserIds) . " pegawai Provinsi aktif disinkronkan, "
                . "{$deactivatedCount} pegawai non-Provinsi/Kab-Kota dibersihkan ({$deletedCount} dihapus permanen, sisanya dinonaktifkan aman).";

            return $summary;
        } catch (Exception $e) {
            Log::error('SIMPATI reset & sync failed: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'errors'  => [$e->getMessage()],
            ];
        }
    }

    /**
     * Sinkronisasi data contoh / simulasi SIMPATI (Mock Data) untuk pengujian
     */
    public function syncDummyData(?string $idSatker = null): array
    {
        $mockPegawai = [
            [
                'id'           => 1,
                'nama_lengkap' => 'A. Ranuwirawan Rahim, S.Si., M.Si.',
                'niplama'      => '19750101',
                'nipbaru'      => '197501011998031001',
                'email'        => 'ranuwirawan@bps.go.id',
                'nm_jabatan'   => 'Kepala Bagian Umum',
                'id_satker'    => '7400',
                'nm_satker'    => 'BPS Provinsi Sulawesi Tenggara',
                'is_pindahsatker' => 0,
            ],
            [
                'id'           => 2,
                'nama_lengkap' => 'Budi Santoso, S.Stat.',
                'niplama'      => '19880202',
                'nipbaru'      => '198802022010121002',
                'email'        => 'budi.santoso@bps.go.id',
                'nm_jabatan'   => 'Statistisi Ahli Madya / Ketua Tim IPDS',
                'id_satker'    => '7400',
                'nm_satker'    => 'BPS Provinsi Sulawesi Tenggara',
                'is_pindahsatker' => 0,
            ],
            [
                'id'           => 3,
                'nama_lengkap' => 'Siti Aminah, S.Tr.Stat.',
                'niplama'      => '19920303',
                'nipbaru'      => '199203032015022001',
                'email'        => 'siti.aminah@bps.go.id',
                'nm_jabatan'   => 'Statistisi Ahli Muda / Ketua Tim Nerwilis',
                'id_satker'    => '7400',
                'nm_satker'    => 'BPS Provinsi Sulawesi Tenggara',
                'is_pindahsatker' => 0,
            ],
            [
                'id'           => 5,
                'nama_lengkap' => 'Dewi Sartika, S.E.',
                'niplama'      => '19950505',
                'nipbaru'      => '199505052018012002',
                'email'        => 'dewi.sartika@bps.go.id',
                'nm_jabatan'   => 'Pranata Keuangan APBN',
                'id_satker'    => '7400',
                'nm_satker'    => 'BPS Provinsi Sulawesi Tenggara',
                'is_pindahsatker' => 0,
            ],
            [
                'id'           => 6,
                'nama_lengkap' => 'Ahmad Fauzi, S.Si.',
                'niplama'      => '19900606',
                'nipbaru'      => '199006062014031001',
                'email'        => 'ahmad.fauzi@bps.go.id',
                'nm_jabatan'   => 'Statistisi Ahli Pertama',
                'id_satker'    => '7400',
                'nm_satker'    => 'BPS Provinsi Sulawesi Tenggara',
                'is_pindahsatker' => 0,
            ],
            [
                'id'           => 7,
                'nama_lengkap' => 'Hendra Wijaya, S.E.',
                'niplama'      => '19910707',
                'nipbaru'      => '199107072016011002',
                'email'        => 'hendra.w@bps.go.id',
                'nm_jabatan'   => 'Statistisi Ahli Pertama',
                'id_satker'    => '7471',
                'nm_satker'    => 'BPS Kota Kendari',
                'satker_asal'  => '7400',
                'is_pindahsatker' => 1,
                'catatan_mutasi'  => 'Pindah SATKER dari BPS Provinsi Sulawesi Tenggara (7400) ke BPS Kota Kendari (7471)',
            ]
        ];

        $mockTims = [
            [
                'id'        => 101,
                'id_satker' => '7400',
                'nm_satker' => 'BPS Provinsi Sulawesi Tenggara',
                'nm_tim'    => 'Integrasi Pengolahan dan Diseminasi Statistik (IPDS)',
                'deskripsi' => 'Pengelolaan infrastruktur TI, integrasi data, dan diseminasi informasi statistik',
                'anggota'   => [
                    [
                        'id'                => 2,
                        'nama_lengkap'      => 'Budi Santoso, S.Stat.',
                        'niplama'           => '19880202',
                        'nipbaru'           => '198802022010121002',
                        'email'             => 'budi.santoso@bps.go.id',
                        'nm_jabatan'        => 'Statistisi Ahli Madya',
                        'jabatan_dalam_tim' => 'Ketua Tim',
                    ],
                ],
            ],
            [
                'id'        => 102,
                'id_satker' => '7400',
                'nm_satker' => 'BPS Provinsi Sulawesi Tenggara',
                'nm_tim'    => 'Neraca Wilayah dan Analisis Statistik (Nerwilis)',
                'deskripsi' => 'Penyusunan PDRB dan analisis statistik makro ekonomi wilayah',
                'anggota'   => [
                    [
                        'id'                => 3,
                        'nama_lengkap'      => 'Siti Aminah, S.Tr.Stat.',
                        'niplama'           => '19920303',
                        'nipbaru'           => '199203032015022001',
                        'email'             => 'siti.aminah@bps.go.id',
                        'nm_jabatan'        => 'Statistisi Ahli Muda',
                        'jabatan_dalam_tim' => 'Ketua Tim',
                    ],
                    [
                        'id'                => 6,
                        'nama_lengkap'      => 'Ahmad Fauzi, S.Si.',
                        'niplama'           => '19900606',
                        'nipbaru'           => '199006062014031001',
                        'email'             => 'ahmad.fauzi@bps.go.id',
                        'nm_jabatan'        => 'Statistisi Ahli Pertama',
                        'jabatan_dalam_tim' => 'Anggota',
                    ],
                ],
            ],
        ];

        return $this->syncFromPayload($mockPegawai, $mockTims, $idSatker);
    }

    /**
     * Generate QR Nametag SVG/Code untuk Pegawai (mengenkode Link QR Permanen /pegawai/{kode})
     */
    public function generateQrCodeString(User $user, int $size = 200): string
    {
        $kode = \App\Http\Controllers\PegawaiQrController::resolveKode($user);
        $payload = $kode !== ''
            ? \App\Http\Controllers\PegawaiQrController::buildEmployeeUrl($kode)
            : ($user->niplama ?: ($user->nipbaru ?: $user->username));
        return (string) QrCode::size($size)->margin(1)->errorCorrection('M')->generate($payload);
    }
}
