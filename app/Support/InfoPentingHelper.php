<?php

namespace App\Support;

use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pengelolaan Blast Info Penting Pegawai BPS Provinsi Sulawesi Tenggara.
 *
 * Fitur:
 * - Menampilkan daftar info penting terbaru lengkap dengan nama pengirim (siapa yang post),
 *   jabatan/role singkat pengirim, dan waktu posting (tanggal/jam WITA + waktu relatif).
 * - Dual storage: tabel database `info_penting_blasts` (otomatis digunakan jika sudah dimigrasi)
 *   dengan fallback file JSON lokal (`storage/app/info_penting_blasts.json`) agar langsung berjalan
 *   tanpa error bahkan sebelum `php artisan migrate` dijalankan di server hosting.
 */
class InfoPentingHelper
{
    public const TABLE = 'info_penting_blasts';
    public const STORAGE_FILENAME = 'info_penting_blasts.json';

    /**
     * Cek apakah user berhak membuat/blast info penting untuk seluruh pegawai.
     * Diizinkan untuk: Super Admin, Kepala BPS, Pegawai Ahli Madya, Sekretaris Pimpinan,
     * Tim Bagian Umum, Ketua Tim / PJ, dan Admin SDM / PST.
     */
    public static function canPost(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (class_exists(PapanNarasiHelper::class) && PapanNarasiHelper::canEdit($user)) {
            return true;
        }

        if (method_exists($user, 'isKetuaTimOrPj') && $user->isKetuaTimOrPj()) {
            return true;
        }

        if (method_exists($user, 'isAdminPst') && $user->isAdminPst()) {
            return true;
        }

        if (class_exists(SimpatiRoles::class)) {
            $roles = SimpatiRoles::userRoles($user);
            if (!empty(array_intersect($roles, ['super_admin', 'admin_sdm', 'admin_pst', 'admin_ppid', 'sekretaris']))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Label singkat peran pengirim saat memposting info penting.
     */
    public static function posterRoleLabel(?User $user): string
    {
        if (!$user) {
            return 'Pegawai BPS';
        }

        if (class_exists(PapanNarasiHelper::class) && PapanNarasiHelper::canEdit($user)) {
            return PapanNarasiHelper::editRoleLabel($user);
        }

        if (method_exists($user, 'isKetuaTimOrPj') && $user->isKetuaTimOrPj()) {
            return 'Ketua Tim / PJ';
        }

        if (method_exists($user, 'isAdminPst') && $user->isAdminPst()) {
            return 'Admin PST';
        }

        $jab = trim((string) ($user->role_label ?? $user->jabatan ?? ''));
        return $jab !== '' ? $jab : 'Pegawai BPS';
    }

    /**
     * Cek apakah user berhak menghapus postingan tertentu (pembuatnya sendiri atau Super Admin).
     */
    public static function canDelete(?User $user, array $item): bool
    {
        if (!$user) {
            return false;
        }

        $isAdmin = $user->isAdmin() || (class_exists(SimpatiRoles::class) && SimpatiRoles::isSuperAdmin($user));
        if ($isAdmin) {
            return true;
        }

        $ownerId = (int) ($item['posted_by'] ?? 0);
        if ($ownerId > 0 && (int) $user->id === $ownerId) {
            return true;
        }

        return false;
    }

    /**
     * Ambil daftar blast info penting terbaru.
     */
    public static function list(int $limit = 15, ?User $viewer = null): array
    {
        $timezone = config('app.timezone', 'Asia/Makassar');
        $rows = [];

        // 1. Coba baca dari database jika tabel tersedia
        $readFromDb = false;
        try {
            if (Schema::hasTable(self::TABLE)) {
                $dbRows = DB::table(self::TABLE)
                    ->orderByDesc('is_pinned')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get();

                foreach ($dbRows as $r) {
                    $rows[] = [
                        'id'             => (int) $r->id,
                        'judul'          => (string) $r->judul,
                        'isi'            => (string) $r->isi,
                        'kategori'       => (string) ($r->kategori ?: 'Penting'),
                        'is_pinned'      => (bool) $r->is_pinned,
                        'posted_by'      => $r->posted_by ? (int) $r->posted_by : null,
                        'posted_by_name' => (string) ($r->posted_by_name ?: 'Admin BPS'),
                        'posted_by_role' => (string) ($r->posted_by_role ?: ''),
                        'created_at'     => (string) ($r->created_at ?: now()->toIso8601String()),
                    ];
                }
                $readFromDb = true;
            }
        } catch (\Throwable $e) {
            $readFromDb = false;
        }

        // 2. Fallback ke file JSON jika tabel DB belum dibuat
        if (!$readFromDb) {
            $jsonItems = self::readJsonFile();
            usort($jsonItems, function ($a, $b) {
                $pinCmp = ((int) !empty($b['is_pinned'])) <=> ((int) !empty($a['is_pinned']));
                if ($pinCmp !== 0) return $pinCmp;
                return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
            });
            $rows = array_slice($jsonItems, 0, $limit);
        }

        // Format waktu & hak hapus
        return array_values(array_map(function ($item) use ($timezone, $viewer) {
            $createdCarbon = null;
            try {
                $createdCarbon = Carbon::parse($item['created_at'] ?? now(), $timezone)->timezone($timezone);
            } catch (\Throwable $e) {
                $createdCarbon = Carbon::now($timezone);
            }

            $postedAtLabel = $createdCarbon->copy()->locale('id')->translatedFormat('d M Y, H:i') . ' WITA';
            $postedRelative = $createdCarbon->copy()->locale('id')->diffForHumans();

            return [
                'id'              => (int) ($item['id'] ?? 0),
                'judul'           => trim((string) ($item['judul'] ?? '')),
                'isi'             => trim((string) ($item['isi'] ?? '')),
                'kategori'        => trim((string) ($item['kategori'] ?? 'Penting')) ?: 'Penting',
                'is_pinned'       => (bool) ($item['is_pinned'] ?? false),
                'posted_by'       => isset($item['posted_by']) ? (int) $item['posted_by'] : null,
                'posted_by_name'  => trim((string) ($item['posted_by_name'] ?? 'Admin BPS')) ?: 'Admin BPS',
                'posted_by_role'  => trim((string) ($item['posted_by_role'] ?? '')),
                'posted_at'       => $createdCarbon->toIso8601String(),
                'posted_at_label' => $postedAtLabel,
                'posted_relative' => $postedRelative,
                'can_delete'      => self::canDelete($viewer, $item),
            ];
        }, $rows));
    }

    /**
     * Buat & simpan blast info penting baru.
     */
    public static function create(array $input, User $actor): array
    {
        $timezone = config('app.timezone', 'Asia/Makassar');
        $now = Carbon::now($timezone);

        $judul = trim(strip_tags((string) ($input['judul'] ?? '')));
        $isi = trim(strip_tags((string) ($input['isi'] ?? '')));
        $kategori = trim(strip_tags((string) ($input['kategori'] ?? 'Penting')));
        if (!in_array($kategori, ['Penting', 'Mendesak', 'Pengumuman', 'Himbauan'], true)) {
            $kategori = 'Penting';
        }
        $isPinned = !empty($input['is_pinned']);

        $actorName = trim((string) ($actor->nama_lengkap ?: $actor->username ?: 'Pegawai BPS'));
        $actorRole = self::posterRoleLabel($actor);

        $createdId = null;

        // 1. Coba simpan ke DB (auto-create table bila belum ada dan user DB punya izin)
        try {
            if (!Schema::hasTable(self::TABLE)) {
                Schema::create(self::TABLE, function ($table) {
                    $table->id();
                    $table->string('judul', 180);
                    $table->text('isi');
                    $table->string('kategori', 40)->default('Penting');
                    $table->boolean('is_pinned')->default(false);
                    $table->unsignedBigInteger('posted_by')->nullable();
                    $table->string('posted_by_name', 150);
                    $table->string('posted_by_role', 100)->nullable();
                    $table->timestamps();
                });
            }

            if (Schema::hasTable(self::TABLE)) {
                $createdId = (int) DB::table(self::TABLE)->insertGetId([
                    'judul'          => mb_substr($judul, 0, 180),
                    'isi'            => $isi,
                    'kategori'       => $kategori,
                    'is_pinned'      => $isPinned ? 1 : 0,
                    'posted_by'      => (int) $actor->id,
                    'posted_by_name' => mb_substr($actorName, 0, 150),
                    'posted_by_role' => mb_substr($actorRole, 0, 100),
                    'created_at'     => $now->copy()->format('Y-m-d H:i:s'),
                    'updated_at'     => $now->copy()->format('Y-m-d H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            $createdId = null;
        }

        // 2. Sinkronkan juga ke JSON fallback agar tetap bekerja walaupun DB belum bisa CREATE TABLE
        $jsonItems = self::readJsonFile();
        if ($createdId === null) {
            $maxId = 0;
            foreach ($jsonItems as $ji) {
                $maxId = max($maxId, (int) ($ji['id'] ?? 0));
            }
            $createdId = $maxId + 1;
        }

        $record = [
            'id'             => $createdId,
            'judul'          => mb_substr($judul, 0, 180),
            'isi'            => $isi,
            'kategori'       => $kategori,
            'is_pinned'      => $isPinned,
            'posted_by'      => (int) $actor->id,
            'posted_by_name' => mb_substr($actorName, 0, 150),
            'posted_by_role' => mb_substr($actorRole, 0, 100),
            'created_at'     => $now->toIso8601String(),
        ];
        array_unshift($jsonItems, $record);
        self::writeJsonFile(array_slice($jsonItems, 0, 50));

        // 3. Broadcast notifikasi in-app ke pegawai agar muncul di lonceng notifikasi
        try {
            if (Schema::hasTable('notifications')) {
                $recipientNips = DB::table('users')
                    ->whereNotNull('niplama')
                    ->where('niplama', '!=', '')
                    ->where('niplama', '!=', '-')
                    ->pluck('niplama')
                    ->unique()
                    ->values()
                    ->all();

                $notifRows = [];
                $ts = $now->copy()->format('Y-m-d H:i:s');
                $msgBody = mb_substr($isi, 0, 220) . ' — Diposting oleh ' . $actorName;
                foreach ($recipientNips as $nip) {
                    $notifRows[] = [
                        'niplama'    => $nip,
                        'title'      => '[' . strtoupper($kategori) . '] ' . mb_substr($judul, 0, 120),
                        'message'    => $msgBody,
                        'type'       => 'info_penting',
                        'is_read'    => 0,
                        'created_at' => $ts,
                        'updated_at' => $ts,
                    ];
                }
                if (!empty($notifRows)) {
                    foreach (array_chunk($notifRows, 100) as $chunk) {
                        DB::table('notifications')->insert($chunk);
                    }
                }
            }
        } catch (\Throwable $e) {
            // abaikan bila struktur tabel notifications berbeda
        }

        return [
            'id'              => $createdId,
            'judul'           => $record['judul'],
            'isi'             => $record['isi'],
            'kategori'        => $record['kategori'],
            'is_pinned'       => $record['is_pinned'],
            'posted_by'       => $record['posted_by'],
            'posted_by_name'  => $record['posted_by_name'],
            'posted_by_role'  => $record['posted_by_role'],
            'posted_at'       => $record['created_at'],
            'posted_at_label' => $now->copy()->locale('id')->translatedFormat('d M Y, H:i') . ' WITA',
            'posted_relative' => 'Baru saja',
            'can_delete'      => true,
        ];
    }

    /**
     * Hapus blast info penting berdasarkan ID (hanya pembuat atau Super Admin).
     */
    public static function delete(int $id, User $actor): bool
    {
        $deleted = false;

        try {
            if (Schema::hasTable(self::TABLE)) {
                $row = DB::table(self::TABLE)->where('id', $id)->first();
                if ($row) {
                    $asArr = ['posted_by' => $row->posted_by];
                    if (!self::canDelete($actor, $asArr)) {
                        return false;
                    }
                    DB::table(self::TABLE)->where('id', $id)->delete();
                    $deleted = true;
                }
            }
        } catch (\Throwable $e) {
            // lanjut cek JSON fallback
        }

        $jsonItems = self::readJsonFile();
        $filtered = [];
        foreach ($jsonItems as $item) {
            if ((int) ($item['id'] ?? 0) === $id) {
                if (!self::canDelete($actor, $item)) {
                    return false;
                }
                $deleted = true;
                continue;
            }
            $filtered[] = $item;
        }
        if ($deleted) {
            self::writeJsonFile($filtered);
        }

        return $deleted;
    }

    protected static function readJsonFile(): array
    {
        try {
            $path = storage_path('app/' . self::STORAGE_FILENAME);
            if (!is_file($path)) {
                return [];
            }
            $raw = @file_get_contents($path);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    protected static function writeJsonFile(array $items): void
    {
        try {
            $path = storage_path('app/' . self::STORAGE_FILENAME);
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($path, json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            // abaikan
        }
    }
}
