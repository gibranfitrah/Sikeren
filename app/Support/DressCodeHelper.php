<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class DressCodeHelper
{
    /**
     * Jadwal Baku Pakaian Dinas BPS Sepekan (Fallback Default)
     */
    public const WEEKLY_RULES = [
        1 => [
            'hari'          => 'Senin',
            'atasan'        => 'Kemeja Navy',
            'bawahan'       => 'Celana Cream / Khaki',
            'deskripsi'     => 'Atasan kemeja navy dan bawahan celana cream/khaki',
            'color_theme'   => 'blue',
            'logo'          => 'bps',
            'atasan_hex'    => '#1e3a8a',
            'bawahan_hex'   => '#c2b280',
            'badge_bg'      => 'bg-blue-900 text-white',
            'border_color'  => 'border-blue-200',
            'bg_light'      => 'bg-blue-50/70',
            'catatan'       => 'Pakaian dinas hari Senin: Atasan kemeja navy dan celana cream/khaki rapi.',
        ],
        2 => [
            'hari'          => 'Selasa',
            'atasan'        => 'Kemeja Putih',
            'bawahan'       => 'Celana Hitam',
            'deskripsi'     => 'Atasan kemeja putih dan bawahan celana hitam',
            'color_theme'   => 'slate',
            'logo'          => 'bps',
            'atasan_hex'    => '#ffffff',
            'bawahan_hex'   => '#0f172a',
            'badge_bg'      => 'bg-slate-800 text-white',
            'border_color'  => 'border-slate-200',
            'bg_light'      => 'bg-slate-50/80',
            'catatan'       => 'Pakaian dinas hari Selasa: Atasan kemeja putih dan bawahan celana hitam formal.',
        ],
        3 => [
            'hari'          => 'Rabu',
            'atasan'        => 'Kemeja Orange',
            'bawahan'       => 'Celana Hitam',
            'deskripsi'     => 'Atasan kemeja orange ciri khas BPS dan celana hitam',
            'color_theme'   => 'orange',
            'logo'          => 'bps',
            'atasan_hex'    => '#ea580c',
            'bawahan_hex'   => '#0f172a',
            'badge_bg'      => 'bg-orange-600 text-white',
            'border_color'  => 'border-orange-200',
            'bg_light'      => 'bg-orange-50/70',
            'catatan'       => 'Pakaian dinas hari Rabu: Atasan kemeja orange ciri khas BPS dan bawahan celana hitam.',
        ],
        4 => [
            'hari'          => 'Kamis',
            'atasan'        => 'Batik Nusantara',
            'bawahan'       => 'Celana Hitam',
            'deskripsi'     => 'Atasan batik nusantara dan celana hitam',
            'color_theme'   => 'amber',
            'logo'          => 'batik',
            'atasan_hex'    => '#92400e',
            'bawahan_hex'   => '#0f172a',
            'badge_bg'      => 'bg-amber-800 text-white',
            'border_color'  => 'border-amber-200',
            'bg_light'      => 'bg-amber-50/70',
            'catatan'       => 'Pakaian dinas hari Kamis: Atasan batik nusantara dan bawahan celana hitam.',
        ],
        5 => [
            'hari'          => 'Jumat',
            'atasan'        => 'Batik Nusantara (Pagi Olahraga)',
            'bawahan'       => 'Celana Hitam',
            'deskripsi'     => 'Atasan batik dan celana hitam (Pagi 07.30 - 10.00 bebas berolahraga)',
            'color_theme'   => 'emerald',
            'logo'          => 'olahraga',
            'atasan_hex'    => '#047857',
            'bawahan_hex'   => '#0f172a',
            'badge_bg'      => 'bg-emerald-700 text-white',
            'border_color'  => 'border-emerald-200',
            'bg_light'      => 'bg-emerald-50/70',
            'catatan'       => 'Pagi pukul 07.30 s.d. 10.00 WITA bebas berolahraga (pakaian olahraga). Setelah pukul 10.00 WITA mengenakan seragam atasan batik dan celana hitam.',
            'jam_olahraga'  => '07.30 - 10.00 WITA',
        ],
    ];

    /**
     * Dapatkan informasi lengkap pakaian dinas untuk tanggal tertentu (default: hari ini)
     */
    public static function getTodayDressCode($date = null): array
    {
        $carbonDate = $date ? Carbon::parse($date) : Carbon::now('Asia/Makassar');
        $dayOfWeek = (int) $carbonDate->dayOfWeek; // 0 (Minggu) s.d 6 (Sabtu)
        $dayOfMonth = (int) $carbonDate->format('j');
        $dateStr = $carbonDate->format('m-d'); // MM-DD
        $dateFull = $carbonDate->format('Y-m-d'); // YYYY-MM-DD

        // Cek database Hari Besar jika tabel tersedia
        $hariBesarDb = null;
        try {
            if (Schema::hasTable('hari_besars')) {
                $hariBesarDb = DB::table('hari_besars')
                    ->where('is_aktif', true)
                    ->where(function ($q) use ($dateStr, $dateFull, $dayOfMonth) {
                        $q->where('tanggal_format', $dateStr)
                          ->orWhere('tanggal_format', $dateFull);
                        if ($dayOfMonth === 17) {
                            $q->orWhere('is_recurring_monthly', true)
                              ->orWhere('tanggal_format', 'tanggal_17');
                        }
                    })
                    ->first();
            }
        } catch (\Throwable $e) {
            $hariBesarDb = null;
        }

        // Daftar Hari Peringatan Nasional Default jika DB kosong
        $hariKorpriNasional = [
            '10-28' => 'Peringatan Hari Sumpah Pemuda',
            '11-10' => 'Peringatan Hari Pahlawan Nasional',
            '11-29' => 'Peringatan HUT KORPRI',
            '08-17' => 'Peringatan HUT Proklamasi Kemerdekaan RI',
            '06-01' => 'Peringatan Hari Lahir Pancasila',
            '10-01' => 'Peringatan Hari Kesaktian Pancasila',
            '05-20' => 'Peringatan Hari Kebangkitan Nasional',
            '05-02' => 'Peringatan Hari Pendidikan Nasional',
            '09-26' => 'Peringatan Hari Statistik Nasional (HSN)',
            '04-27' => 'Peringatan HUT Provinsi Sulawesi Tenggara',
        ];

        $isHariNasionalKorpri = isset($hariKorpriNasional[$dateStr]);
        $namaHariNasional = $hariBesarDb ? $hariBesarDb->nama_peringatan : ($hariKorpriNasional[$dateStr] ?? null);

        $isTanggal17 = ($dayOfMonth === 17);
        $isKorpriEvent = ($hariBesarDb !== null) || $isTanggal17 || $isHariNasionalKorpri;

        $namaHari = self::getNamaHariIndonesia($dayOfWeek);
        $tanggalFormatted = $carbonDate->translatedFormat('l, d F Y');

        // Sabtu (6) & Minggu (0): Hari Libur / Akhir Pekan — tidak ada jadwal seragam dinas (berlaku Senin s.d. Jumat)
        if ($dayOfWeek === 0 || $dayOfWeek === 6) {
            return [
                'today'        => [
                    'is_weekend'        => true,
                    'has_schedule'      => false,
                    'is_korpri'         => false,
                    'is_adat'           => false,
                    'hari'              => $namaHari,
                    'hari_kode'         => $dayOfWeek,
                    'tanggal_formatted' => $tanggalFormatted,
                    'atasan'            => '',
                    'bawahan'           => '',
                    'logo'              => 'none',
                    'deskripsi'         => '',
                    'badge_label'       => 'Tidak Ada Pakaian Dinas',
                    'theme'             => 'gray',
                    'catatan'           => 'Hari Libur / Akhir Pekan (' . $namaHari . ') — Pakaian dinas hanya berlaku hari Senin s.d. Jumat.',
                    'is_jumat'          => false,
                    'is_olahraga_now'   => false,
                ],
                'weekly_rules' => self::getWeeklySummary(),
            ];
        }

        // Pengecekan Khusus Hari Jumat (Olahraga Pagi 07.30 - 10.00 WITA)
        $isJumat = ($dayOfWeek === 5);
        $currentTime = $carbonDate->format('H:i');
        $isJamOlahragaJumat = ($isJumat && $currentTime >= '07:30' && $currentTime <= '10:00');

        if ($isKorpriEvent) {
            $badgeEventLabel = $namaHariNasional ?: 'Peringatan Hari Besar BPS';
            $jenisPakaian = $hariBesarDb ? ($hariBesarDb->jenis_pakaian ?: 'Baju Batik KORPRI') : 'Baju Batik KORPRI';
            $logo = $hariBesarDb ? ($hariBesarDb->logo ?: 'korpri') : 'korpri';

            $bawahan = 'Celana Hitam / Rok Hitam';
            $atribut = 'Peci Hitam Nasional';
            if (stripos($jenisPakaian, 'adat') !== false) {
                $bawahan = 'Bawahan Adat Lengkap';
                $atribut = 'Kampurui (Ikat Kepala Adat Sultra)';
                $logo = 'adat';
            }

            $today = [
                'is_korpri'           => stripos($jenisPakaian, 'adat') === false,
                'is_adat'             => stripos($jenisPakaian, 'adat') !== false,
                'hari'                => $namaHari,
                'tanggal_formatted'   => $tanggalFormatted,
                'atasan'              => $jenisPakaian,
                'bawahan'             => $bawahan,
                'atribut'             => $atribut,
                'logo'                => $logo,
                'deskripsi'           => 'Pakaian Seragam Resmi: ' . $jenisPakaian . ' + ' . $atribut,
                'badge_label'         => $badgeEventLabel,
                'badge_bg'            => (stripos($jenisPakaian, 'adat') !== false) ? 'bg-amber-900 text-amber-200 border border-amber-500/40' : 'bg-blue-900 text-yellow-300 border border-yellow-400/40',
                'theme'               => (stripos($jenisPakaian, 'adat') !== false) ? 'adat' : 'korpri',
                'catatan'             => ($namaHariNasional ? $namaHariNasional . ': ' : '') . ($hariBesarDb->keterangan ?? 'Seluruh pegawai diwajibkan mengenakan pakaian seragam lengkap beserta atribut (' . $atribut . ').'),
                'is_jumat'            => $isJumat,
                'is_olahraga_now'     => false,
            ];
        } else {
            // Ambil dari DB Pakaian Dinas jika ada (cari berdasarkan hari_kode, atau fallback nama_hari bila hari_kode pernah ter-reset)
            $pakaianDb = null;
            try {
                if (Schema::hasTable('pakaian_dinas')) {
                    $pakaianDb = DB::table('pakaian_dinas')
                        ->where('hari_kode', $dayOfWeek)
                        ->where('is_aktif', true)
                        ->first();
                    if (!$pakaianDb) {
                        $pakaianDb = DB::table('pakaian_dinas')
                            ->whereRaw('LOWER(TRIM(nama_hari)) = ?', [strtolower($namaHari)])
                            ->where('is_aktif', true)
                            ->first();
                        // Pulihkan hari_kode secara otomatis agar konsisten ke depannya
                        if ($pakaianDb && $pakaianDb->hari_kode === null) {
                            DB::table('pakaian_dinas')
                                ->where('id', $pakaianDb->id)
                                ->update(['hari_kode' => $dayOfWeek, 'kategori' => 'harian']);
                        }
                    }
                }
            } catch (\Throwable $e) {
                $pakaianDb = null;
            }

            $rule = self::WEEKLY_RULES[$dayOfWeek] ?? self::WEEKLY_RULES[1];
            $atasan = $pakaianDb ? $pakaianDb->atasan : $rule['atasan'];
            $bawahan = $pakaianDb ? $pakaianDb->bawahan : $rule['bawahan'];
            $deskripsi = $pakaianDb ? $pakaianDb->deskripsi : $rule['deskripsi'];
            $logo = $pakaianDb ? ($pakaianDb->logo ?: $rule['logo']) : ($rule['logo'] ?? 'bps');

            $today = [
                'is_korpri'           => stripos($atasan, 'korpri') !== false,
                'is_adat'             => self::isAdatDressCode(['atasan' => $atasan, 'bawahan' => $bawahan, 'logo' => $logo]),
                'hari'                => $namaHari,
                'hari_kode'           => $dayOfWeek,
                'tanggal_formatted'   => $tanggalFormatted,
                'atasan'              => $atasan,
                'bawahan'             => $bawahan,
                'logo'                => $logo,
                'deskripsi'           => $deskripsi,
                'badge_label'         => 'Pakaian Dinas ' . $namaHari,
                'badge_bg'            => $rule['badge_bg'],
                'theme'               => $rule['color_theme'],
                'border_color'        => $rule['border_color'],
                'bg_light'            => $rule['bg_light'],
                'catatan'             => $deskripsi ?: $rule['catatan'],
                'is_jumat'            => $isJumat,
                'is_olahraga_now'     => $isJamOlahragaJumat,
            ];
        }

        return [
            'today'        => $today,
            'weekly_rules' => self::getWeeklySummary(),
        ];
    }

    /**
     * Dapatkan ringkasan sepekan untuk modal pop-up jadwal lengkap
     */
    public static function getWeeklySummary(): array
    {
        // Jika ada di DB, ambil dari DB
        $dbRules = null;
        try {
            if (Schema::hasTable('pakaian_dinas')) {
                $dbRules = DB::table('pakaian_dinas')
                    ->where('is_aktif', true)
                    ->orderByRaw('CASE 
                        WHEN hari_kode = 1 THEN 1
                        WHEN hari_kode = 2 THEN 2
                        WHEN hari_kode = 3 THEN 3
                        WHEN hari_kode = 4 THEN 4
                        WHEN hari_kode = 5 THEN 5
                        WHEN hari_kode = 6 THEN 6
                        WHEN hari_kode = 0 THEN 7
                        WHEN hari_kode = 17 THEN 8
                        ELSE 99 
                    END ASC, id ASC')
                    ->get();
            }
        } catch (\Throwable $e) {
            $dbRules = null;
        }

        if ($dbRules && $dbRules->isNotEmpty()) {
            $resolveSortOrder = function ($r): int {
                $name = strtolower(trim((string) ($r->nama_hari ?? '')));
                $hk   = $r->hari_kode;

                if ($name === 'senin' || str_starts_with($name, 'senin ') || (int)$hk === 1 && !str_contains($name, 'korpri')) {
                    return 1;
                }
                if ($name === 'selasa' || str_starts_with($name, 'selasa ') || (int)$hk === 2) {
                    return 2;
                }
                if ($name === 'rabu' || str_starts_with($name, 'rabu ') || (int)$hk === 3) {
                    return 3;
                }
                if ($name === 'kamis' || str_starts_with($name, 'kamis ') || (int)$hk === 4) {
                    return 4;
                }
                if ($name === 'jumat' || str_starts_with($name, 'jumat ') || (int)$hk === 5) {
                    return 5;
                }
                if ($name === 'sabtu' || str_starts_with($name, 'sabtu ') || (int)$hk === 6) {
                    return 6;
                }
                if ($name === 'minggu' || str_starts_with($name, 'minggu ') || ($hk !== null && (int)$hk === 0)) {
                    return 7;
                }
                if (str_contains($name, 'korpri') || (int)$hk === 17) {
                    return 10;
                }
                if (str_contains($name, 'adat')) {
                    return 11;
                }
                if (str_contains($name, 'khusus') || str_contains($name, 'lapangan')) {
                    return 12;
                }
                return 50;
            };

            $weekdayCodeByName = [
                'minggu' => 0, 'senin' => 1, 'selasa' => 2,
                'rabu' => 3, 'kamis' => 4, 'jumat' => 5, 'sabtu' => 6,
            ];

            $sortedRules = $dbRules->sortBy(function ($r) use ($resolveSortOrder) {
                return sprintf('%02d_%06d', $resolveSortOrder($r), (int)($r->id ?? 0));
            })->values();

            $summary = [];
            foreach ($sortedRules as $r) {
                $hk = $r->hari_kode;
                $nameLower = strtolower(trim((string) ($r->nama_hari ?? '')));
                // Hapus Sabtu & Minggu dari daftar jadwal seragam (akhir pekan libur)
                if ($nameLower === 'sabtu' || str_starts_with($nameLower, 'sabtu ')
                    || $nameLower === 'minggu' || str_starts_with($nameLower, 'minggu ')
                    || ($hk !== null && ((int)$hk === 0 || (int)$hk === 6))) {
                    continue;
                }
                // Pulihkan hari_kode otomatis bila sebelumnya sempat ter-reset NULL
                if ($hk === null) {
                    foreach ($weekdayCodeByName as $dayName => $code) {
                        if ($nameLower === $dayName || str_starts_with($nameLower, $dayName . ' ')) {
                            $hk = $code;
                            try {
                                DB::table('pakaian_dinas')->where('id', $r->id)->update(['hari_kode' => $code, 'kategori' => 'harian']);
                            } catch (\Throwable $e) {}
                            break;
                        }
                    }
                    if ($hk === null && str_contains($nameLower, 'korpri')) {
                        $hk = 17;
                        try {
                            DB::table('pakaian_dinas')->where('id', $r->id)->update(['hari_kode' => 17]);
                        } catch (\Throwable $e) {}
                    }
                }

                $summary[] = [
                    'id'          => $r->id,
                    'hari'        => $r->nama_hari,
                    'hari_kode'   => $hk,
                    'kategori'    => $r->kategori,
                    'atasan'      => $r->atasan,
                    'bawahan'     => $r->bawahan,
                    'deskripsi'   => $r->deskripsi,
                    'logo'        => $r->logo ?: 'bps',
                    'badge_class' => $r->badge_class ?: 'bg-blue-900 text-white',
                    'dot_color'   => $r->color_hex ?: '#1e3a8a',
                ];
            }
            return $summary;
        }

        // Fallback array default
        return [
            [
                'hari'        => 'Senin',
                'hari_kode'   => 1,
                'atasan'      => 'Kemeja Navy',
                'bawahan'     => 'Celana Cream / Khaki',
                'deskripsi'   => 'Atasan kemeja navy dan bawahan celana cream/khaki',
                'logo'        => 'bps',
                'badge_class' => 'bg-blue-900 text-white',
                'dot_color'   => 'bg-blue-900',
            ],
            [
                'hari'        => 'Selasa',
                'hari_kode'   => 2,
                'atasan'      => 'Kemeja Putih',
                'bawahan'     => 'Celana Hitam',
                'deskripsi'   => 'Atasan kemeja putih dan bawahan celana hitam',
                'logo'        => 'bps',
                'badge_class' => 'bg-slate-800 text-white',
                'dot_color'   => 'bg-slate-700',
            ],
            [
                'hari'        => 'Rabu',
                'hari_kode'   => 3,
                'atasan'      => 'Kemeja Orange',
                'bawahan'     => 'Celana Hitam',
                'deskripsi'   => 'Atasan kemeja orange ciri khas BPS dan celana hitam',
                'logo'        => 'bps',
                'badge_class' => 'bg-orange-600 text-white',
                'dot_color'   => 'bg-orange-500',
            ],
            [
                'hari'        => 'Kamis',
                'hari_kode'   => 4,
                'atasan'      => 'Batik Nusantara',
                'bawahan'     => 'Celana Hitam',
                'deskripsi'   => 'Atasan batik nusantara dan celana hitam',
                'logo'        => 'batik',
                'badge_class' => 'bg-amber-800 text-white',
                'dot_color'   => 'bg-amber-700',
            ],
            [
                'hari'        => 'Jumat',
                'hari_kode'   => 5,
                'atasan'      => 'Batik Nusantara (Pagi Olahraga)',
                'bawahan'     => 'Celana Hitam',
                'deskripsi'   => 'Atasan batik dan celana hitam (Pagi 07.30 - 10.00 bebas berolahraga)',
                'logo'        => 'olahraga',
                'badge_class' => 'bg-emerald-700 text-white',
                'dot_color'   => 'bg-emerald-600',
                'keterangan'  => 'Pagi 07.30 - 10.00 WITA olahraga; lanjut atasan batik dan celana hitam',
            ],
            [
                'hari'        => 'Hari KORPRI / Hari Besar',
                'hari_kode'   => 17,
                'atasan'      => 'Baju Batik KORPRI + Peci Hitam',
                'bawahan'     => 'Celana Hitam / Rok Hitam',
                'atribut'     => 'Peci Hitam Nasional',
                'deskripsi'   => 'Pakaian seragam resmi Batik KORPRI lengkap dengan Peci Hitam',
                'logo'        => 'korpri',
                'badge_class' => 'bg-blue-900 text-yellow-300 border border-yellow-400/30',
                'dot_color'   => 'bg-yellow-400',
                'keterangan'  => 'Tanggal 17, Hari Pahlawan (10 Nov), HUT KORPRI (29 Nov) & Hari Besar Nasional (wajib Peci Hitam)',
            ],
            [
                'hari'        => 'Baju Adat Tradisional',
                'hari_kode'   => 99,
                'atasan'      => 'Pakaian Adat Sultra',
                'bawahan'     => 'Bawahan Adat Lengkap',
                'atribut'     => 'Kampurui',
                'deskripsi'   => 'Pakaian adat daerah Sulawesi Tenggara lengkap dengan atribut Kampurui',
                'logo'        => 'adat',
                'badge_class' => 'bg-amber-900 text-amber-200 border border-amber-600/40',
                'dot_color'   => 'bg-amber-800',
                'keterangan'  => 'Dikenakan saat peringatan HUT Daerah atau festival kebudayaan — dilengkapi atribut Kampurui',
            ],
        ];
    }

    public static function getNamaHariIndonesia(int $dayOfWeek): string
    {
        $map = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];
        return $map[$dayOfWeek] ?? 'Hari Ini';
    }

    /**
     * Dapatkan path gambar icon baju (atasan) dan celana (bawahan)
     */
    public static function getImagesForDressCode(array $dc): array
    {
        // Hari Sabtu & Minggu (akhir pekan) tidak memiliki pakaian dinas
        if (!empty($dc['is_weekend']) || (isset($dc['has_schedule']) && !$dc['has_schedule']) || trim((string) ($dc['atasan'] ?? '')) === '') {
            return [
                'atasan'  => null,
                'bawahan' => null,
            ];
        }

        $atasan = $dc['gambar_atasan'] ?? null;
        $bawahan = $dc['gambar_bawahan'] ?? null;

        if (!$atasan) {
            $namaAtasan = strtolower($dc['atasan'] ?? '');
            if (strpos($namaAtasan, 'korpri') !== false) {
                $atasan = 'assets/img/dresscode/baju-korpri.png';
            } elseif (strpos($namaAtasan, 'orange') !== false) {
                $atasan = 'assets/img/dresscode/kemeja-orange.png';
            } elseif (strpos($namaAtasan, 'navy') !== false) {
                $atasan = 'assets/img/dresscode/kemeja-navy.png';
            } elseif (strpos($namaAtasan, 'putih') !== false) {
                $atasan = 'assets/img/dresscode/kemeja-putih.png';
            } elseif (strpos($namaAtasan, 'batik') !== false) {
                $atasan = 'assets/img/dresscode/baju-batik.png';
            } else {
                $atasan = 'assets/img/dresscode/kemeja-orange.png';
            }
        }

        if (!$bawahan) {
            $namaBawahan = strtolower($dc['bawahan'] ?? '');
            if (strpos($namaBawahan, 'khaki') !== false || strpos($namaBawahan, 'cream') !== false) {
                $bawahan = 'assets/img/dresscode/celana-khaki.png';
            } else {
                $bawahan = 'assets/img/dresscode/celana-hitam.png';
            }
        }

        return [
            'atasan' => $atasan,
            'bawahan' => $bawahan,
        ];
    }

    /**
     * Cek apakah ketentuan pakaian termasuk Pakaian Adat Tradisional (wajib atribut Kampurui)
     */
    public static function isAdatDressCode(array $dc): bool
    {
        if (!empty($dc['is_adat'])) {
            return true;
        }
        $hay = strtolower(
            ($dc['atasan'] ?? '') . ' ' .
            ($dc['bawahan'] ?? '') . ' ' .
            ($dc['hari'] ?? '') . ' ' .
            ($dc['nama_hari'] ?? '') . ' ' .
            ($dc['logo'] ?? '') . ' ' .
            ($dc['kategori'] ?? '') . ' ' .
            ($dc['theme'] ?? '')
        );
        return str_contains($hay, 'adat') || str_contains($hay, 'kampurui');
    }

    /**
     * Render SVG Icon Atribut Kampurui (Ikat Kepala / Destar Adat Khas Sulawesi Tenggara)
     */
    public static function renderKampuruiSvg(string $sizeClass = 'w-10 h-10 sm:w-11 sm:h-11'): string
    {
        return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
            // Lipatan ujung atas khas Kampurui Buton/Sultra (sayap runcing elegan kanan & kiri)
            . '<path d="M16 34L11 16L27 25L32 10L39 24L53 14L48 34H16Z" fill="#9f1239" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
            // Lipatan dalam destar (lapisan tenun emas-maroon)
            . '<path d="M20 34L25 18L34 28L44 17L47 34H20Z" fill="#be123c" stroke="#0f172a" stroke-width="1.2" stroke-linejoin="round"/>'
            // Aksen benang emas lipatan atas
            . '<path d="M14 21L26 27M32 13L34 26M50 19L41 27" stroke="#fbbf24" stroke-width="1.6" stroke-linecap="round"/>'
            // Ikat kepala / lingkar dasar Kampurui dengan tenun songket emas
            . '<path d="M12 34C12 31.8 13.8 30 16 30H48C50.2 30 52 31.8 52 34V45C52 48.5 43 51 32 51C21 51 12 48.5 12 45V34Z" fill="#881337" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
            // Pita tenun emas melingkar
            . '<path d="M13 38.5C20 40.5 44 40.5 51 38.5" stroke="#fbbf24" stroke-width="2.4"/>'
            . '<path d="M13 43.5C20 45.5 44 45.5 51 43.5" stroke="#f59e0b" stroke-width="1.4"/>'
            // Ornamen belah ketupat tenun khas Sultra di tengah dahi
            . '<path d="M32 33L37 38.5L32 44L27 38.5Z" fill="#fbbf24" stroke="#78350f" stroke-width="1.2"/>'
            . '<circle cx="32" cy="38.5" r="1.8" fill="#881337"/>'
            // Titik ornamen samping
            . '<circle cx="20" cy="39" r="1.4" fill="#fde047"/>'
            . '<circle cx="44" cy="39" r="1.4" fill="#fde047"/>'
            . '</svg>';
    }

    /**
     * Deteksi warna pakaian otomatis dari teks bebas (kustom/manual) yang ditulis admin
     */
    public static function detectGarmentColor(string $text, string $defaultHex = '#2563eb'): array
    {
        $t = strtolower(trim($text));
        $palette = [
            // Warna spesifik multi-kata dulu
            ['keys' => ['merah marun', 'merah maroon', 'maroon', 'marun', 'burgundy'], 'fill' => '#881337', 'accent' => '#be123c', 'light' => false],
            ['keys' => ['merah muda', 'pink', 'magenta', 'fusia', 'fuschia'], 'fill' => '#ec4899', 'accent' => '#be185d', 'light' => false],
            ['keys' => ['biru dongker', 'dongker', 'navy', 'biru tua'], 'fill' => '#1e3a8a', 'accent' => '#172554', 'light' => false],
            ['keys' => ['biru muda', 'biru langit', 'sky', 'telur asin', 'baby blue'], 'fill' => '#38bdf8', 'accent' => '#0284c7', 'light' => false],
            ['keys' => ['hijau tua', 'hijau army', 'army', 'hijau lumut', 'lumut', 'hijau botol'], 'fill' => '#166534', 'accent' => '#14532d', 'light' => false],
            ['keys' => ['hijau toska', 'hijau tosca', 'toska', 'tosca', 'teal', 'cyan', 'turquoise'], 'fill' => '#0d9488', 'accent' => '#115e59', 'light' => false],
            ['keys' => ['hijau muda', 'mint', 'sage', 'hijau pupus'], 'fill' => '#34d399', 'accent' => '#059669', 'light' => false],
            ['keys' => ['coklat tua', 'cokelat tua', 'moka', 'mocca', 'espresso'], 'fill' => '#78350f', 'accent' => '#451a03', 'light' => false],
            ['keys' => ['coklat muda', 'cokelat muda', 'khaki', 'krem', 'cream', 'beige', 'sand', 'susu'], 'fill' => '#c2b280', 'accent' => '#998a5e', 'light' => true],
            ['keys' => ['ungu muda', 'lilac', 'lavender'], 'fill' => '#a78bfa', 'accent' => '#7c3aed', 'light' => false],
            ['keys' => ['abu muda', 'silver', 'perak'], 'fill' => '#94a3b8', 'accent' => '#64748b', 'light' => true],
            // Warna dasar satu kata
            ['keys' => ['putih', 'white'], 'fill' => '#f8fafc', 'accent' => '#cbd5e1', 'light' => true],
            ['keys' => ['hitam', 'black', 'gelap'], 'fill' => '#111827', 'accent' => '#374151', 'light' => false, 'dark' => true],
            ['keys' => ['orange', 'oranye', 'oren', 'jingga', 'peach', 'coral'], 'fill' => '#ea580c', 'accent' => '#c2410c', 'light' => false],
            ['keys' => ['merah', 'red', 'bata', 'terakota', 'terracotta'], 'fill' => '#dc2626', 'accent' => '#991b1b', 'light' => false],
            ['keys' => ['kuning', 'yellow', 'emas', 'gold', 'mustard', 'kunyit'], 'fill' => '#eab308', 'accent' => '#a16207', 'light' => true],
            ['keys' => ['hijau', 'green', 'emerald', 'zamrud', 'olive'], 'fill' => '#16a34a', 'accent' => '#15803d', 'light' => false],
            ['keys' => ['jeans', 'denim'], 'fill' => '#2b5b84', 'accent' => '#1e3a5f', 'light' => false],
            ['keys' => ['biru', 'blue', 'indigo'], 'fill' => '#2563eb', 'accent' => '#1d4ed8', 'light' => false],
            ['keys' => ['ungu', 'purple', 'violet'], 'fill' => '#7c3aed', 'accent' => '#5b21b6', 'light' => false],
            ['keys' => ['coklat', 'cokelat', 'brown', 'tan', 'karamel', 'caramel'], 'fill' => '#92400e', 'accent' => '#78350f', 'light' => false],
            ['keys' => ['abu', 'grey', 'gray', 'charcoal'], 'fill' => '#64748b', 'accent' => '#475569', 'light' => false],
            ['keys' => ['bebas', 'rapi', 'casual', 'kasual', 'sopan'], 'fill' => '#475569', 'accent' => '#94a3b8', 'light' => false, 'neutral_label' => true],
        ];

        foreach ($palette as $item) {
            foreach ($item['keys'] as $kw) {
                if (strpos($t, $kw) !== false) {
                    return $item;
                }
            }
        }

        return ['fill' => $defaultHex, 'accent' => '#334155', 'light' => ($defaultHex === '#f8fafc'), 'dark' => ($defaultHex === '#111827')];
    }

    /**
     * Render SVG Icon Baju (Atasan) Sesuai Warna & Jenis Pakaian (termasuk input Kustom/Manual)
     * Mendukung: KORPRI + Peci, Adat, Batik/Tenun, Kaos/Olahraga, Polo, Jaket/Jas/Blazer, Rompi, dan Kemeja aneka warna.
     */
    public static function renderShirtSvg(array $dc, string $sizeClass = 'w-10 h-10 sm:w-11 sm:h-11'): string
    {
        $namaAtasan = strtolower(trim($dc['atasan'] ?? ''));
        $isAdat = self::isAdatDressCode($dc);
        $isKorpri = !$isAdat && (strpos($namaAtasan, 'korpri') !== false || (!empty($dc['is_korpri']) && $namaAtasan === ''));
        $isBatik = strpos($namaAtasan, 'batik') !== false || strpos($namaAtasan, 'tenun') !== false || strpos($namaAtasan, 'lurik') !== false;
        $isLapangan = strpos($namaAtasan, 'rompi') !== false || strpos($namaAtasan, 'lapangan') !== false;
        $isJacket = strpos($namaAtasan, 'jaket') !== false || strpos($namaAtasan, 'jacket') !== false || strpos($namaAtasan, 'jas') !== false || strpos($namaAtasan, 'blazer') !== false || strpos($namaAtasan, 'hoodie') !== false || strpos($namaAtasan, 'almamater') !== false;
        $isTshirt = strpos($namaAtasan, 'kaos') !== false || strpos($namaAtasan, 'kaus') !== false || strpos($namaAtasan, 't-shirt') !== false || strpos($namaAtasan, 'tshirt') !== false || strpos($namaAtasan, 'jersey') !== false || (strpos($namaAtasan, 'olahraga') !== false && !$isBatik);
        $isPolo = strpos($namaAtasan, 'polo') !== false;

        // 1. Khusus Batik KORPRI: tampilkan ikon Peci Hitam Nasional di atas ikon baju KORPRI
        if ($isKorpri) {
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M21 13L22.5 5.5C22.8 4.1 24 3 25.5 3H38.5C40 3 41.2 4.1 41.5 5.5L43 13C38 14.5 26 14.5 21 13Z" fill="#0f172a" stroke="#020617" stroke-width="1.5" stroke-linejoin="round"/>'
                . '<path d="M24 6.5H40" stroke="#334155" stroke-width="1.2" stroke-linecap="round"/>'
                . '<path d="M21.5 12.2C26.5 13.6 37.5 13.6 42.5 12.2" stroke="#fbbf24" stroke-width="1.3" stroke-linecap="round"/>'
                . '<path d="M20 20L8 28L13.5 35L19 30.5V59H45V30.5L50.5 35L56 28L44 20H37C37 23 35 25.2 32 25.2C29 25.2 27 23 27 20H20Z" fill="#1e3a8a" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<circle cx="24" cy="36" r="2" fill="#fbbf24" opacity="0.85"/>'
                . '<circle cx="40" cy="36" r="2" fill="#fbbf24" opacity="0.85"/>'
                . '<circle cx="32" cy="51" r="2.4" fill="#fbbf24" opacity="0.85"/>'
                . '<path d="M22 44L26 40L30 44" stroke="#fbbf24" stroke-width="1.5" fill="none"/>'
                . '<path d="M34 44L38 40L42 44" stroke="#fbbf24" stroke-width="1.5" fill="none"/>'
                . '<path d="M27 20C27 23.5 29 26 32 26C35 26 37 23.5 37 20L34 16.5H30L27 20Z" fill="#fbbf24" stroke="#0f172a" stroke-width="1.1"/>'
                . '<line x1="32" y1="26" x2="32" y2="59" stroke="#0f172a" stroke-width="1.4" stroke-dasharray="1 3"/>'
                . '<circle cx="32" cy="31" r="1.2" fill="#ffffff" stroke="#0f172a" stroke-width="0.8"/>'
                . '<circle cx="32" cy="38.5" r="1.2" fill="#ffffff" stroke="#0f172a" stroke-width="0.8"/>'
                . '<circle cx="32" cy="46" r="1.2" fill="#ffffff" stroke="#0f172a" stroke-width="0.8"/>'
                . '<rect x="36" y="30" width="6" height="6.5" rx="1" fill="#ffffff22" stroke="#0f172a" stroke-width="1"/>'
                . '</svg>';
        }

        // 1b. Batik Nusantara / Batik standar: gunakan ikon gambar baju batik PNG kustom (kecuali admin menuliskan warna khusus seperti "Batik Biru")
        if ($isBatik && !$isAdat && !$isKorpri) {
            $batikColorCheck = self::detectGarmentColor($namaAtasan, '__BATIK_IMG__');
            if ($batikColorCheck['fill'] === '__BATIK_IMG__' || !empty($batikColorCheck['neutral_label'])) {
                $batikUrl = function_exists('asset')
                    ? asset('assets/img/dresscode/baju-batik.png') . '?v=4'
                    : '/assets/img/dresscode/baju-batik.png?v=4';

                return '<img src="' . htmlspecialchars($batikUrl, ENT_QUOTES, 'UTF-8') . '" alt="Batik" class="' . $sizeClass . ' shrink-0 object-contain drop-shadow-sm" />';
            }
        }

        // Deteksi warna otomatis dari teks input admin (default Batik warna kustom = merah maroon #991b1b, Kemeja umum = biru netral)
        $defaultColor = $isAdat ? '#881337' : ($isBatik ? '#991b1b' : ($isLapangan ? '#0284c7' : ($isTshirt ? '#059669' : ($isJacket ? '#111827' : '#3b82f6'))));
        $cInfo = self::detectGarmentColor($namaAtasan, $defaultColor);
        $color = $cInfo['fill'];
        $accent = ($isBatik && $color === '#991b1b') ? '#7f1d1d' : $cInfo['accent'];
        $isDark = !empty($cInfo['dark']);
        $lineStroke = $isDark ? '#94a3b8' : '#0f172a';

        // 2. Bentuk Kaos / T-Shirt / Jersey / Olahraga
        if ($isTshirt) {
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M21 12L7 21L13 30L19 25V54H45V25L51 30L57 21L43 12H38C36.8 15.8 34.6 17.8 32 17.8C29.4 17.8 27.2 15.8 26 12H21Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<path d="M25.5 12C27 16.5 29.3 18.5 32 18.5C34.7 18.5 37 16.5 38.5 12" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>'
                . '<path d="M19 32H45" stroke="#ffffff" stroke-opacity="0.45" stroke-width="3"/>'
                . '<path d="M19 37H45" stroke="' . $accent . '" stroke-opacity="0.7" stroke-width="2"/>'
                . '</svg>';
        }

        // 3. Bentuk Jaket / Jas / Blazer
        if ($isJacket) {
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M20 12L8 20L12 31L18 27V55H46V27L52 31L56 20L44 12H37L32 28L27 12H20Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<path d="M27 12L32 28L37 12H27Z" fill="#f8fafc" stroke="#0f172a" stroke-width="1.2"/>'
                . '<path d="M23 14L27 29L32 28L27 12Z" fill="' . $accent . '" stroke="#0f172a" stroke-width="1.1"/>'
                . '<path d="M41 14L37 29L32 28L37 12Z" fill="' . $accent . '" stroke="#0f172a" stroke-width="1.1"/>'
                . '<line x1="32" y1="28" x2="32" y2="55" stroke="#0f172a" stroke-width="1.6"/>'
                . '<rect x="21" y="38" width="7" height="8" rx="1.5" fill="#ffffff18" stroke="#0f172a" stroke-width="1.1"/>'
                . '<rect x="36" y="38" width="7" height="8" rx="1.5" fill="#ffffff18" stroke="#0f172a" stroke-width="1.1"/>'
                . '</svg>';
        }

        // 4. Bentuk Rompi Lapangan / Sensus (tanpa lengan + 2 saku besar)
        if ($isLapangan) {
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M20 11H27L32 22L37 11H44L47 22C45 25 45 29 46 33V54H18V33C19 29 19 25 17 22L20 11Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<line x1="32" y1="22" x2="32" y2="54" stroke="#0f172a" stroke-width="1.6"/>'
                . '<rect x="21" y="29" width="8" height="9" rx="1.5" fill="#ffffff28" stroke="#0f172a" stroke-width="1.1"/>'
                . '<rect x="35" y="29" width="8" height="9" rx="1.5" fill="#ffffff28" stroke="#0f172a" stroke-width="1.1"/>'
                . '<rect x="21" y="42" width="8" height="8" rx="1.5" fill="#ffffff20" stroke="#0f172a" stroke-width="1.1"/>'
                . '<rect x="35" y="42" width="8" height="8" rx="1.5" fill="#ffffff20" stroke="#0f172a" stroke-width="1.1"/>'
                . '</svg>';
        }

        // 5. Bentuk Baju Polo (berkerah + plaket pendek 2 kancing)
        if ($isPolo) {
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M20 12L7 21L13 29L19 24V54H45V24L51 29L57 21L44 12H37C37 15.5 35 18 32 18C29 18 27 15.5 27 12H20Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<path d="M27 12C27 16 29 19 32 19C35 19 37 16 37 12L34 8H30L27 12Z" fill="' . $accent . '" stroke="#0f172a" stroke-width="1.2"/>'
                . '<rect x="30" y="18" width="4" height="12" rx="1" fill="' . $accent . '" stroke="#0f172a" stroke-width="1"/>'
                . '<circle cx="32" cy="22" r="1.1" fill="#ffffff"/>'
                . '<circle cx="32" cy="27" r="1.1" fill="#ffffff"/>'
                . '</svg>';
        }

        // 6. Kemeja / Batik / Adat (warna dan motif menyesuaikan teks kustom!)
        $collarFill = $cInfo['light'] ? '#e2e8f0' : $accent;
        $pattern = '';

        if ($isAdat) {
            $collarFill = '#fbbf24';
            $pattern = '<path d="M26 26L32 20L38 26L32 32Z" fill="#fbbf24" opacity="0.85"/>'
                     . '<line x1="20" y1="48" x2="44" y2="48" stroke="#fbbf24" stroke-width="2"/>';
        } elseif ($isBatik) {
            $motifCol = $cInfo['light'] ? '#b91c1c' : '#fde047';
            $collarFill = $cInfo['light'] ? '#fecaca' : $accent;
            $pattern = '<circle cx="24.5" cy="28" r="2.6" fill="' . $motifCol . '" opacity="0.85"/>'
                     . '<circle cx="39.5" cy="28" r="2.6" fill="' . $motifCol . '" opacity="0.85"/>'
                     . '<circle cx="24.5" cy="45" r="2.6" fill="' . $motifCol . '" opacity="0.85"/>'
                     . '<circle cx="39.5" cy="45" r="2.6" fill="' . $motifCol . '" opacity="0.85"/>'
                     . '<path d="M27.5 36.5L32 32L36.5 36.5L32 41Z" fill="' . $motifCol . '" opacity="0.92"/>'
                     . '<path d="M21 36.5L24.5 33.5L28 36.5" stroke="' . $motifCol . '" stroke-width="1.3" opacity="0.8"/>'
                     . '<path d="M36 36.5L39.5 33.5L43 36.5" stroke="' . $motifCol . '" stroke-width="1.3" opacity="0.8"/>';
        }

        return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
            . '<path d="M20 12L7 21L13 29L19 24V54H45V24L51 29L57 21L44 12H37C37 15.5 35 18 32 18C29 18 27 15.5 27 12H20Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
            . $pattern
            . '<path d="M27 12C27 16 29 19 32 19C35 19 37 16 37 12L34 8H30L27 12Z" fill="' . $collarFill . '" stroke="' . $lineStroke . '" stroke-width="1.2"/>'
            . '<line x1="32" y1="19" x2="32" y2="54" stroke="' . $lineStroke . '" stroke-width="1.5" stroke-dasharray="1 3"/>'
            . '<circle cx="32" cy="25" r="1.3" fill="#ffffff" stroke="' . $lineStroke . '" stroke-width="0.8"/>'
            . '<circle cx="32" cy="33" r="1.3" fill="#ffffff" stroke="' . $lineStroke . '" stroke-width="0.8"/>'
            . '<circle cx="32" cy="41" r="1.3" fill="#ffffff" stroke="' . $lineStroke . '" stroke-width="0.8"/>'
            . '<circle cx="32" cy="49" r="1.3" fill="#ffffff" stroke="' . $lineStroke . '" stroke-width="0.8"/>'
            . '<rect x="36" y="24" width="6" height="7" rx="1" fill="#ffffff22" stroke="' . $lineStroke . '" stroke-width="1"/>'
            . '</svg>';
    }

    /**
     * Render SVG Icon Bawahan (Celana / Rok / Jeans / Training / Adat) Sesuai Warna & Jenis Kustom
     */
    public static function renderPantsSvg(array $dc, string $sizeClass = 'w-10 h-10 sm:w-11 sm:h-11'): string
    {
        $namaBawahan = strtolower(trim($dc['bawahan'] ?? ''));
        $isAdat = strpos($namaBawahan, 'adat') !== false || strpos($namaBawahan, 'sarung') !== false || strpos($namaBawahan, 'tenun') !== false;
        $isRok = strpos($namaBawahan, 'rok') !== false || strpos($namaBawahan, 'skirt') !== false;
        $isJeans = strpos($namaBawahan, 'jeans') !== false || strpos($namaBawahan, 'denim') !== false;
        $isSport = strpos($namaBawahan, 'olahraga') !== false || strpos($namaBawahan, 'training') !== false || strpos($namaBawahan, 'jogger') !== false || strpos($namaBawahan, 'pendek') !== false;

        $defaultHex = $isAdat ? '#4c1d95' : ($isJeans ? '#2b5b84' : '#334155');
        $cInfo = self::detectGarmentColor($namaBawahan, $defaultHex);
        $color = $cInfo['fill'];
        $beltFill = $isAdat ? '#fbbf24' : $cInfo['accent'];
        $pantsLine = !empty($cInfo['dark']) ? '#64748b' : '#0f172a';

        // 1. Bentuk Rok / Kain / Bawahan Adat
        if ($isRok || $isAdat) {
            $trim = $isAdat ? '<path d="M15 47H49" stroke="#fbbf24" stroke-width="3"/><path d="M16 42H48" stroke="#f59e0b" stroke-width="1.5"/>' : '';
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M21 14H43L50 53H14L21 14Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<rect x="20" y="13" width="24" height="5" rx="1" fill="' . $beltFill . '" stroke="#0f172a" stroke-width="1.2"/>'
                . '<line x1="28" y1="18" x2="25" y2="52" stroke="#ffffff22" stroke-width="1.2"/>'
                . '<line x1="36" y1="18" x2="39" y2="52" stroke="#ffffff22" stroke-width="1.2"/>'
                . $trim
                . '</svg>';
        }

        // 2. Bentuk Celana Olahraga / Training (tali pinggang + strip samping)
        if ($isSport) {
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M18 13H46L44 54H34L32 28L30 54H20L18 13Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<path d="M18 13H46V18H18V13Z" fill="' . $beltFill . '" stroke="#0f172a" stroke-width="1.2"/>'
                . '<path d="M30 18L28 24M34 18L36 24" stroke="#ffffff" stroke-width="1.5" stroke-linecap="round"/>'
                . '<line x1="20.5" y1="18" x2="22" y2="53" stroke="#ffffff" stroke-width="2" stroke-opacity="0.8"/>'
                . '<line x1="43.5" y1="18" x2="42" y2="53" stroke="#ffffff" stroke-width="2" stroke-opacity="0.8"/>'
                . '</svg>';
        }

        // 3. Bentuk Celana Jeans / Denim (saku lengkung + jahitan emas kontras)
        if ($isJeans) {
            return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M18 13H46L44 54H34L32 28L30 54H20L18 13Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<path d="M18 13H46V18H18V13Z" fill="' . $beltFill . '" stroke="#0f172a" stroke-width="1.2"/>'
                . '<circle cx="32" cy="15.5" r="1.4" fill="#f59e0b"/>'
                . '<path d="M19 23C22 23 24 21 25 18" stroke="#fbbf24" stroke-width="1.3" fill="none"/>'
                . '<path d="M45 23C42 23 40 21 39 18" stroke="#fbbf24" stroke-width="1.3" fill="none"/>'
                . '<line x1="32" y1="18" x2="32" y2="28" stroke="#fbbf24" stroke-width="1.2" stroke-dasharray="2 1.5"/>'
                . '</svg>';
        }

        // 4. Celana Panjang Formal / Chino / Khaki / Warna Kustom
        return '<svg viewBox="0 0 64 64" class="' . $sizeClass . ' shrink-0 drop-shadow-sm" fill="none" xmlns="http://www.w3.org/2000/svg">'
            . '<path d="M18 13H46L44 54H34L32 28L30 54H20L18 13Z" fill="' . $color . '" stroke="#0f172a" stroke-width="1.8" stroke-linejoin="round"/>'
            . '<path d="M18 13H46V18H18V13Z" fill="' . $beltFill . '" stroke="#0f172a" stroke-width="1.2"/>'
            . '<rect x="29" y="14" width="6" height="3" rx="0.8" fill="#fbbf24" stroke="#0f172a" stroke-width="0.8"/>'
            . '<line x1="32" y1="18" x2="32" y2="28" stroke="#0f172a" stroke-width="1.2"/>'
            . '<line x1="24" y1="22" x2="24" y2="52" stroke="#ffffff20" stroke-width="1"/>'
            . '<line x1="40" y1="22" x2="40" y2="52" stroke="#ffffff20" stroke-width="1"/>'
            . '</svg>';
    }

    /**
     * Render SVG Logo Pakaian Dinas
     */
    public static function renderLogoSvg(string $logo, string $sizeClass = 'w-6 h-6'): string
    {
        $l = strtolower(trim($logo));
        if ($l === 'bps') {
            return '<svg class="' . $sizeClass . ' drop-shadow-xs shrink-0" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
              <g transform="translate(10, 10) scale(0.8)">
                <path d="M 20,4 C 12,12 8,24 8,36 C 8,48 14,58 24,64 L 32,54 C 26,49 22,43 22,35 C 22,27 25,20 31,15 Z" fill="#1C8ADB"/>
                <path d="M 31,15 L 42,2 L 31,2 Z" fill="#1572B6"/>
                <path d="M 36,96 C 24,96 14,88 8,76 L 20,68 C 24,75 30,80 38,80 C 48,80 56,72 58,62 L 72,66 C 68,84 54,96 36,96 Z" fill="#75B547"/>
                <path d="M 22,35 L 36,22 L 48,34 L 34,47 Z" fill="#28A745"/>
                <path d="M 42,42 L 56,28 L 68,40 L 54,54 Z" fill="#6CB736"/>
                <path d="M 64,4 L 78,16 C 86,24 92,34 92,46 C 92,58 86,68 76,74 L 68,62 C 73,58 77,52 77,45 C 77,37 73,30 67,25 Z" fill="#E88327"/>
                <path d="M 52,14 L 64,4 L 64,16 Z" fill="#D97217"/>
                <path d="M 54,54 L 66,42 L 78,54 L 66,66 Z" fill="#F39C12"/>
                <path d="M 34,47 L 46,35 L 58,47 L 46,59 Z" fill="#58BA47"/>
              </g>
            </svg>';
        } elseif ($l === 'korpri') {
            return '<svg class="' . $sizeClass . ' drop-shadow-xs shrink-0" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <circle cx="32" cy="32" r="30" fill="#1E3A8A" stroke="#F59E0B" stroke-width="2.5"/>
              <path d="M32 10C24 10 18 16 18 24C18 27.5 19.5 30.5 22 32.5V36H42V32.5C44.5 30.5 46 27.5 46 24C46 16 40 10 32 10Z" fill="#FBBF24"/>
              <path d="M32 18L24 26H28V38H36V26H40L32 18Z" fill="#B45309"/>
              <rect x="30" y="28" width="4" height="10" fill="#FDE047"/>
              <path d="M14 26C16 34 22 39 30 42C23 41 17 36 14 26Z" fill="#F59E0B"/>
              <path d="M50 26C48 34 42 39 34 42C41 41 47 36 50 26Z" fill="#F59E0B"/>
              <path d="M10 32C13 42 22 48 32 50C21 47 14 41 10 32Z" fill="#D97706"/>
              <path d="M54 32C51 42 42 48 32 50C43 47 50 41 54 32Z" fill="#D97706"/>
              <path d="M22 50C26 53 38 53 42 50C38 52 26 52 22 50Z" fill="#FDE047"/>
            </svg>';
        } elseif ($l === 'batik') {
            return '<svg class="' . $sizeClass . ' drop-shadow-xs shrink-0" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="14" fill="#FEF3C7" stroke="#FDE68A" stroke-width="1.5"/>
              <path d="M32 12C26 22 26 26 32 32C38 26 38 22 32 12Z" fill="#92400E"/>
              <path d="M32 52C26 42 26 38 32 32C38 38 38 42 32 52Z" fill="#92400E"/>
              <path d="M12 32C22 26 26 26 32 32C26 38 22 38 12 32Z" fill="#B45309"/>
              <path d="M52 32C42 26 38 26 32 32C38 38 42 38 52 32Z" fill="#B45309"/>
              <circle cx="32" cy="32" r="6" fill="#F59E0B"/>
              <circle cx="32" cy="32" r="3" fill="#FFFBEB"/>
              <circle cx="14" cy="14" r="4.5" fill="#D97706" opacity="0.65"/>
              <circle cx="50" cy="14" r="4.5" fill="#D97706" opacity="0.65"/>
              <circle cx="14" cy="50" r="4.5" fill="#D97706" opacity="0.65"/>
              <circle cx="50" cy="50" r="4.5" fill="#D97706" opacity="0.65"/>
            </svg>';
        } elseif ($l === 'olahraga') {
            return '<svg class="' . $sizeClass . ' drop-shadow-xs shrink-0" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="14" fill="#D1FAE5" stroke="#A7F3D0" stroke-width="1.5"/>
              <circle cx="36" cy="16" r="6" fill="#047857"/>
              <path d="M22 30L30 24L38 28L46 22" stroke="#059669" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M30 24L26 36L34 42L30 52" stroke="#047857" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M34 42L44 46" stroke="#059669" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M26 36L18 34" stroke="#10B981" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>';
        } elseif ($l === 'adat') {
            return '<svg class="' . $sizeClass . ' drop-shadow-xs shrink-0" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="14" fill="#FEF2F2" stroke="#FECACA" stroke-width="1.5"/>
              <path d="M12 44L18 22L28 32L32 16L36 32L46 22L52 44H12Z" fill="#D97706" stroke="#92400E" stroke-width="2"/>
              <circle cx="32" cy="16" r="3" fill="#DC2626"/>
              <circle cx="18" cy="22" r="2.5" fill="#DC2626"/>
              <circle cx="46" cy="22" r="2.5" fill="#DC2626"/>
              <rect x="12" y="44" width="40" height="6" rx="2" fill="#92400E"/>
              <circle cx="32" cy="47" r="2" fill="#FDE047"/>
              <circle cx="22" cy="47" r="1.5" fill="#FDE047"/>
              <circle cx="42" cy="47" r="1.5" fill="#FDE047"/>
            </svg>';
        } elseif ($l === 'khusus') {
            return '<svg class="' . $sizeClass . ' drop-shadow-xs shrink-0" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="14" fill="#EEF2FF" stroke="#C7D2FE" stroke-width="1.5"/>
              <path d="M32 10L16 17V30C16 41 23 50 32 54C41 50 48 41 48 30V17L32 10Z" fill="#3B82F6" stroke="#1D4ED8" stroke-width="2"/>
              <path d="M32 20L35 27H42L36 32L38 39L32 35L26 39L28 32L22 27H29L32 20Z" fill="#FBBF24"/>
            </svg>';
        }

        // Default: Logo BPS (Tiga Pita Resmi BPS)
        return '<svg class="' . $sizeClass . ' drop-shadow-xs shrink-0" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
          <g transform="translate(10, 10) scale(0.8)">
            <path d="M 20,4 C 12,12 8,24 8,36 C 8,48 14,58 24,64 L 32,54 C 26,49 22,43 22,35 C 22,27 25,20 31,15 Z" fill="#1C8ADB"/>
            <path d="M 31,15 L 42,2 L 31,2 Z" fill="#1572B6"/>
            <path d="M 36,96 C 24,96 14,88 8,76 L 20,68 C 24,75 30,80 38,80 C 48,80 56,72 58,62 L 72,66 C 68,84 54,96 36,96 Z" fill="#75B547"/>
            <path d="M 22,35 L 36,22 L 48,34 L 34,47 Z" fill="#28A745"/>
            <path d="M 42,42 L 56,28 L 68,40 L 54,54 Z" fill="#6CB736"/>
            <path d="M 64,4 L 78,16 C 86,24 92,34 92,46 C 92,58 86,68 76,74 L 68,62 C 73,58 77,52 77,45 C 77,37 73,30 67,25 Z" fill="#E88327"/>
            <path d="M 52,14 L 64,4 L 64,16 Z" fill="#D97217"/>
            <path d="M 54,54 L 66,42 L 78,54 L 66,66 Z" fill="#F39C12"/>
            <path d="M 34,47 L 46,35 L 58,47 L 46,59 Z" fill="#58BA47"/>
          </g>
        </svg>';
    }
}
