<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\PetugasLayanan;
use App\JadwalLayanan;
use App\User;

class PstRotationHelper
{
    /**
     * 10 Frontliner Resmi PST BPS Prov Sultra (Hanya 10 nama ini yang menjadi Frontliner di Baris 1)
     */
    public const FRONTLINER_NIPS = [
        '340057141', // Ipung (Muh. Arifiansyah Ayub)
        '340058386', // Rizal (Muhammad Rizal Karim, SST)
        '340060763', // Wildan (Mochamad Wildan Maulana / Wildan)
        '340060221', // Haidar (Muhammad Haidar Fikri Januar S.Tr.Stat.)
        '340056221', // Arizka (Arizka Selviana)
        '340056900', // Suci (Suci Safitriani)
        '340053916', // Hendri (Hendry Pramudia Putra S.Stat.)
        '340054412', // Ridwan (Ridwan Kun Satria, S.Si., M.Si.)
        '340055818', // Juned (Junedi)
        '340062017', // Rian (Rian Alfa Nurfalah S.Tr.Stat.) - NIP resmi di tabel users
        '340060479', // Alias legacy NIP Rian
    ];

    /**
     * Daftar Resmi 6 Petugas Cleaning Service (CS) BPS Prov Sultra + Area Penempatan Tetap & Kontak WhatsApp
     */
    public const OFFICIAL_CS = [
        ['nama' => 'Yonang',            'panggilan' => 'Yonang',   'no_wa' => '0895371465040', 'urutan' => 1, 'area_tugas' => 'Lantai 1'],
        ['nama' => 'Wa Ode Sarliana',   'panggilan' => 'Liana',    'no_wa' => '083165811954',  'urutan' => 2, 'area_tugas' => 'Lantai 2'],
        ['nama' => 'Nentalea Nurqadah', 'panggilan' => 'Idang',    'no_wa' => '087712957919',  'urutan' => 3, 'area_tugas' => 'Lantai 3'],
        ['nama' => 'Reswan',            'panggilan' => 'Reswan',   'no_wa' => '089514264487',  'urutan' => 4, 'area_tugas' => 'Lantai 2 & 3'],
        ['nama' => 'Putu Saweda',       'panggilan' => 'Putu',     'no_wa' => '082261072349',  'urutan' => 5, 'area_tugas' => 'Lantai 4'],
        ['nama' => 'Mat Asdi',          'panggilan' => 'Mat Asdi', 'no_wa' => '082345612811',  'urutan' => 6, 'area_tugas' => 'Halaman & Taman'],
    ];

    /**
     * Penempatan Tetap 6 Area Cleaning Service (sesuai daftar resmi BPS Prov Sultra)
     */
    public const CS_FIXED_ASSIGNMENTS = [
        'Lantai 1'        => 'Yonang',
        'Lantai 2'        => 'Wa Ode Sarliana',
        'Lantai 3'        => 'Nentalea Nurqadah',
        'Lantai 2 & 3'    => 'Reswan',
        'Lantai 4'        => 'Putu Saweda',
        'Halaman & Taman' => 'Mat Asdi',
    ];

    /**
     * 6 Area Standby Harian Cleaning Service (Lantai 1-4, Lantai 2 & 3, & Halaman & Taman)
     */
    public const CS_AREAS = [
        'Lantai 1',
        'Lantai 2',
        'Lantai 3',
        'Lantai 2 & 3',
        'Lantai 4',
        'Halaman & Taman',
    ];

    /**
     * Daftar Resmi 7 Petugas Keamanan (Satpam) BPS Prov Sultra + Kontak WhatsApp
     */
    public const OFFICIAL_SATPAM = [
        ['nama' => 'Abdul Djalil',         'no_wa' => '085298991350', 'urutan' => 1],
        ['nama' => 'Sirnan Setiawan',      'no_wa' => '082343682843', 'urutan' => 2],
        ['nama' => 'Iksan Djuku',          'no_wa' => '082114734432', 'urutan' => 3],
        ['nama' => 'Muhammad Yusril',      'no_wa' => '082335677465', 'urutan' => 4],
        ['nama' => 'Tamzir',               'no_wa' => '081244887867', 'urutan' => 5],
        ['nama' => 'Untung Surapati Ado',  'no_wa' => '085256201100', 'urutan' => 6],
        ['nama' => 'Muhammad Hafif Fudin', 'no_wa' => '082393850546', 'urutan' => 7],
    ];

    /**
     * Daftar Resmi 8 Petugas PPID BPS Prov Sultra (sesuai master resmi)
     */
    public const OFFICIAL_PPID = [
        ['niplama' => '340064231', 'nama' => 'Arby, ST.',                 'panggilan' => 'Arby',  'image_path' => '340064231.jpg', 'urutan' => 1],
        ['niplama' => '340065663', 'nama' => 'Siti Nurrahmawati A., SE.', 'panggilan' => 'Nur',   'image_path' => '340065663.jpg', 'urutan' => 2],
        ['niplama' => '340064240', 'nama' => 'Ardin Jani, S.Si.',         'panggilan' => 'Ardin', 'image_path' => '340064240.jpg', 'urutan' => 3],
        ['niplama' => '340019879', 'nama' => 'Yunus Samuel Tandi Bua',    'panggilan' => 'Yunus', 'image_path' => '340019879.jpg', 'urutan' => 4],
        ['niplama' => '340019013', 'nama' => 'Predi Siampa',              'panggilan' => 'Predi', 'image_path' => '340019013.jpg', 'urutan' => 5],
        ['niplama' => '340013322', 'nama' => 'Darul, S.Ikom',             'panggilan' => 'Darul', 'image_path' => '340013322.jpg', 'urutan' => 6],
        ['niplama' => '340012427', 'nama' => 'Manggoa Joni',              'panggilan' => 'Joni',  'image_path' => '340012427.jpg', 'urutan' => 7],
        ['niplama' => '340020529', 'nama' => 'Khaidir',                   'panggilan' => 'Budi',  'image_path' => '340020529.jpg', 'urutan' => 8],
    ];

    /**
     * Jadwal Resmi Petugas PPID Desember 2026 (1 orang Sesi 1, 1 orang Sesi 2 per hari kerja)
     * Format: 'YYYY-MM-DD' => [1 => niplama_sesi_1, 2 => niplama_sesi_2]
     */
    public const OFFICIAL_PPID_SCHEDULE = [
        '2026-12-01' => [1 => '340013322', 2 => '340012427'], // Darul, S.Ikom | Manggoa Joni
        '2026-12-02' => [1 => '340019879', 2 => '340020529'], // Yunus Samuel Tandi Bua | Khaidir
        '2026-12-03' => [1 => '340019013', 2 => '340064231'], // Predi Siampa | Arby, ST.
        '2026-12-04' => [1 => '340012427', 2 => '340019879'], // Manggoa Joni | Yunus Samuel Tandi Bua
        '2026-12-07' => [1 => '340020529', 2 => '340013322'], // Khaidir | Darul, S.Ikom
        '2026-12-08' => [1 => '340012427', 2 => '340019013'], // Manggoa Joni | Predi Siampa
        '2026-12-09' => [1 => '340019879', 2 => '340064240'], // Yunus Samuel Tandi Bua | Ardin Jani, S.Si.
        '2026-12-10' => [1 => '340064231', 2 => '340013322'], // Arby, ST. | Darul, S.Ikom
        '2026-12-11' => [1 => '340019013', 2 => '340020529'], // Predi Siampa | Khaidir
        '2026-12-14' => [1 => '340012427', 2 => '340064240'], // Manggoa Joni | Ardin Jani, S.Si.
        '2026-12-15' => [1 => '340019879', 2 => '340064231'], // Yunus Samuel Tandi Bua | Arby, ST.
        '2026-12-16' => [1 => '340013322', 2 => '340019013'], // Darul, S.Ikom | Predi Siampa
        '2026-12-17' => [1 => '340020529', 2 => '340012427'], // Khaidir | Manggoa Joni
        '2026-12-18' => [1 => '340019879', 2 => '340064240'], // Yunus Samuel Tandi Bua | Ardin Jani, S.Si.
        '2026-12-21' => [1 => '340019013', 2 => '340064231'], // Predi Siampa | Arby, ST.
        '2026-12-22' => [1 => '340012427', 2 => '340019879'], // Manggoa Joni | Yunus Samuel Tandi Bua
        '2026-12-23' => [1 => '340020529', 2 => '340013322'], // Khaidir | Darul, S.Ikom
        '2026-12-28' => [1 => '340064240', 2 => '340064231'], // Ardin Jani, S.Si. | Arby, ST.
        '2026-12-29' => [1 => '340020529', 2 => '340013322'], // Khaidir | Darul, S.Ikom
        '2026-12-30' => [1 => '340019013', 2 => '340064240'], // Predi Siampa | Ardin Jani, S.Si.
        '2026-12-31' => [1 => '340064231', 2 => '340064240'], // Arby, ST. | Ardin Jani, S.Si.
    ];

    /**
     * Cek apakah seseorang adalah Frontliner resmi (hanya 10 nama di atas)
     */
    public static function isOfficialFrontliner($nip = null, $nama = null): bool
    {
        if (!empty($nip)) {
            $cleanNip = trim((string)$nip);
            if (in_array($cleanNip, self::FRONTLINER_NIPS, true)) {
                return true;
            }
        }
        if (!empty($nama)) {
            $cleanName = strtolower(trim((string)$nama));
            $keywords = [
                'arifiansyah', 'ipung',
                'rizal karim',
                'wildan',
                'haidar fikri', 'haidar',
                'arizka',
                'suci safitriani',
                'hendry pramudia',
                'ridwan kun',
                'junedi',
                'rian alfa',
            ];
            foreach ($keywords as $kw) {
                if (strpos($cleanName, $kw) !== false) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * 53 Pegawai PST & Frontliner BPS Prov Sultra beserta pembagian kelompok 1-13
     */
    public const OFFICIAL_PST_SCHEDULE = [
        // Format: 'YYYY-MM-DD' => [1 => [frontliner_ipds, petugas1, petugas2, petugas3], 2 => [...]]
        // Sesuai Jadwal Resmi PST Desember 2026 (Frontliner dari IPDS selalu di posisi 1 / Baris 1)
        '2026-12-01' => [
            1 => ['340055818', '340018482', '340054307', '340059507'], // juned (FL) | Mula, wulan, Erni
            2 => ['340062017', '340056946', '340060106', '340057915'], // Rian (FL)  | Ayu, Firda, Aci
        ],
        '2026-12-02' => [
            1 => ['340057141', '340053923', '340057916', '340055487'], // Ipung (FL) | Parlindungan, Tito, Adiman
            2 => ['340058386', '340060478', '340055840', '340059787'], // Rizal (FL) | Agri, Miftah, Tino
        ],
        '2026-12-03' => [
            1 => ['340060763', '340057562', '340056847', '340056827'], // Wildan (FL) | ika, jaka, Fani
            2 => ['340060221', '340056478', '340054309', '340066522'], // Haidar (FL) | Vianey, Zaima, mala
        ],
        '2026-12-04' => [
            1 => ['340056900', '340055950', '340058507', '340016400'], // Suci (FL)   | Rahmina, Syifa, Tia
            2 => ['340053916', '340017760', '340017375', '340017755'], // Hendri (FL) | Vitria, Sasa, Farha
        ],
        '2026-12-07' => [
            1 => ['340054412', '340019247', '340017759', '340017751'], // Ridwan (FL) | Azwar, Irna, Uli
            2 => ['340055818', '340050091', '340050193', '340053226'], // juned (FL)  | Imet, Lya, Titin
        ],
        '2026-12-08' => [
            1 => ['340062017', '340056681', '340060193', '340017268'], // Rian (FL)  | Haris, Maudy, La Emi
            2 => ['340057141', '340058670', '340060478', '340054307'], // Ipung (FL) | Denny, Agri, wulan
        ],
        '2026-12-09' => [
            1 => ['340058386', '340059507', '340055950', '340060106'], // Rizal (FL)  | Erni, Rahmina, Firda
            2 => ['340060763', '340057915', '340053923', '340057916'], // Wildan (FL) | Aci, Parlindungan, Tito
        ],
        '2026-12-10' => [
            1 => ['340060221', '340059787', '340055487', '340055840'], // Haidar (FL) | Tino, Adiman, Miftah
            2 => ['340053916', '340017760', '340057562', '340056847'], // Hendri (FL) | Vitria, ika, jaka
        ],
        '2026-12-11' => [
            1 => ['340056900', '340056827', '340056478', '340054309'], // Suci (FL)   | Fani, Vianey, Zaima
            2 => ['340054412', '340066522', '340056946', '340058507'], // Ridwan (FL) | mala, Ayu, Syifa
        ],
        '2026-12-14' => [
            1 => ['340055818', '340016400', '340018482', '340017375'], // juned (FL) | Tia, Mula, Sasa
            2 => ['340062017', '340017755', '340019247', '340017759'], // Rian (FL)  | Farha, Azwar, Irna
        ],
        '2026-12-15' => [
            1 => ['340057141', '340017751', '340055487', '340050193'], // Ipung (FL) | Uli, Adiman, Lya
            2 => ['340058386', '340056478', '340056681', '340060193'], // Rizal (FL) | Vianey, Haris, Maudy
        ],
        '2026-12-16' => [
            1 => ['340060763', '340017268', '340058670', '340060478'], // Wildan (FL) | La Emi, Denny, Agri
            2 => ['340060221', '340054307', '340056847', '340056946'], // Haidar (FL) | wulan, jaka, Ayu
        ],
        '2026-12-17' => [
            1 => ['340054412', '340060106', '340057915', '340053923'], // Ridwan (FL) | Firda, Aci, Parlindungan
            2 => ['340053916', '340057916', '340059787', '340017760'], // Hendri (FL) | Tito, Tino, Vitria
        ],
        '2026-12-18' => [
            1 => ['340056900', '340055840', '340050091', '340057562'], // Suci (FL)  | Miftah, Imet, ika
            2 => ['340055818', '340059507', '340056827', '340053226'], // juned (FL) | Erni, Fani, Titin
        ],
        '2026-12-21' => [
            1 => ['340062017', '340054309', '340066522', '340018482'], // Rian (FL)  | Zaima, mala, Mula
            2 => ['340057141', '340058507', '340016400', '340055950'], // Ipung (FL) | Syifa, Tia, Rahmina
        ],
        '2026-12-22' => [
            1 => ['340058386', '340017375', '340017755', '340019247'], // Rizal (FL)  | Sasa, Farha, Azwar
            2 => ['340060763', '340017759', '340017751', '340050091'], // Wildan (FL) | Irna, Uli, Imet
        ],
        '2026-12-23' => [
            1 => ['340060221', '340050193', '340053226', '340056681'], // Haidar (FL) | Lya, Titin, Haris
            2 => ['340056900', '340060193', '340017268', '340058670'], // Suci (FL)   | Maudy, La Emi, Denny
        ],
        '2026-12-28' => [
            1 => ['340053916', '340060478', '340054307', '340059507'], // Hendri (FL) | Agri, wulan, Erni
            2 => ['340054412', '340056946', '340060106', '340057915'], // Ridwan (FL) | Ayu, Firda, Aci
        ],
        '2026-12-29' => [
            1 => ['340055818', '340053923', '340055487', '340059787'], // juned (FL) | Parlindungan, Adiman, Tino
            2 => ['340062017', '340017760', '340055840', '340057916'], // Rian (FL)  | Vitria, Miftah, Tito
        ],
        '2026-12-30' => [
            1 => ['340057141', '340057562', '340056847', '340056827'], // Ipung (FL) | ika, jaka, Fani
            2 => ['340058386', '340056478', '340054309', '340066522'], // Rizal (FL) | Vianey, Zaima, mala
        ],
        '2026-12-31' => [
            1 => ['340060763', '340018482', '340058507', '340016400'], // Wildan (FL) | Mula, Syifa, Tia
            2 => ['340060221', '340055950', '340017375', '340017755'], // Haidar (FL) | Rahmina, Sasa, Farha
        ],
    ];

    public const PST_MASTER = [
        // Kelompok 1
        ['kelompok' => 1, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Ipung', 'niplama' => '340057141', 'nama' => 'Muh. Arifiansyah Ayub', 'image_path' => '340057141.jpg'],
        ['kelompok' => 1, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Azwar', 'niplama' => '340019247', 'nama' => 'Azwar Surahman SST., MA', 'image_path' => '340019247.jpg'],
        ['kelompok' => 1, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Irna',  'niplama' => '340017759', 'nama' => 'Irna Octaviana Latif, SE', 'image_path' => '340017759.jpg'],
        ['kelompok' => 1, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Uli',   'niplama' => '340017751', 'nama' => 'Maulida, S.P', 'image_path' => '340017751.jpg'],

        // Kelompok 2
        ['kelompok' => 2, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Rizal', 'niplama' => '340058386', 'nama' => 'Muhammad Rizal Karim, SST', 'image_path' => '340058386.jpg'],
        ['kelompok' => 2, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Imet',  'niplama' => '340050091', 'nama' => 'Fatimatuz Zahro, SST', 'image_path' => '340050091.jpg'],
        ['kelompok' => 2, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Lya',   'niplama' => '340050193', 'nama' => 'Nurlyah', 'image_path' => '340050193.jpg'],
        ['kelompok' => 2, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Titin', 'niplama' => '340053226', 'nama' => 'Titin Yuniarty S.ST', 'image_path' => '340053226.jpg'],

        // Kelompok 3
        ['kelompok' => 3, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Wildan', 'niplama' => '340060763', 'nama' => 'Wildan', 'image_path' => '340060763.jpg'],
        ['kelompok' => 3, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Haris',  'niplama' => '340056681', 'nama' => 'Muhammad Haris La Ode, SST, M.E.K.K.', 'image_path' => '340056681.jpg'],
        ['kelompok' => 3, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Maudy',  'niplama' => '340060193', 'nama' => 'Maudy Fitri Liani S.Tr.Stat.', 'image_path' => '340060193.jpg'],
        ['kelompok' => 3, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'La Emi', 'niplama' => '340017268', 'nama' => 'La Emi', 'image_path' => '340017268.jpg'],

        // Kelompok 4
        ['kelompok' => 4, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Haidar', 'niplama' => '340060221', 'nama' => 'Muhammad Haidar Fikri Januar S.Tr.Stat.', 'image_path' => '340060221.jpg'],
        ['kelompok' => 4, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Denny',  'niplama' => '340058670', 'nama' => 'Denny Rizky Firmansyah, S.Tr.Stat.', 'image_path' => '340058670.jpg'],
        ['kelompok' => 4, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Agri',   'niplama' => '340060478', 'nama' => 'Agriyandi Rizaldi S.Tr.Stat.', 'image_path' => '340060478.jpg'],
        ['kelompok' => 4, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'wulan',  'niplama' => '340054307', 'nama' => 'Dr. Wulan Isfah Jamil SST, M.S.E', 'image_path' => '340054307.jpg'],

        // Kelompok 5
        ['kelompok' => 5, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Arizka', 'niplama' => '340056221', 'nama' => 'Arizka Selviana', 'image_path' => '340056221.jpg'],
        ['kelompok' => 5, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Erni',   'niplama' => '340059507', 'nama' => 'Erni Octaviani S.Tr.Stat', 'image_path' => '340059507.jpg'],
        ['kelompok' => 5, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Ayu',    'niplama' => '340056946', 'nama' => 'Dyah Ayu Ratna Nurmalinda, SST', 'image_path' => '340056946.jpg'],
        ['kelompok' => 5, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Firda',  'niplama' => '340060106', 'nama' => 'Firda Agil Al Rasyid S.Tr.Stat.', 'image_path' => '340060106.jpg'],

        // Kelompok 6
        ['kelompok' => 6, 'role' => 'frontliner',   'urutan' => 1, 'panggilan' => 'Suci',         'niplama' => '340056900', 'nama' => 'Suci Safitriani', 'image_path' => '340056900.jpg'],
        ['kelompok' => 6, 'role' => 'petugas',      'urutan' => 2, 'panggilan' => 'Aci',          'niplama' => '340057915', 'nama' => 'Moh. Hardiansyah Mashar, SST', 'image_path' => '340057915.jpg'],
        ['kelompok' => 6, 'role' => 'petugas',      'urutan' => 3, 'panggilan' => 'Parlindungan', 'niplama' => '340053923', 'nama' => 'Parlindungan Siregar S.Stat.', 'image_path' => '340053923.jpg'],
        ['kelompok' => 6, 'role' => 'petugas',      'urutan' => 4, 'panggilan' => 'Tito',         'niplama' => '340057916', 'nama' => 'Muhammad Ahnan Prastito, SST', 'image_path' => '340057916.jpg'],

        // Kelompok 7
        ['kelompok' => 7, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Hendri', 'niplama' => '340053916', 'nama' => 'Hendry Pramudia Putra S.Stat.', 'image_path' => '340053916.jpg'],
        ['kelompok' => 7, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Tino',   'niplama' => '340059787', 'nama' => 'Tino Aprilian S.Tr.Stat.', 'image_path' => '340059787.jpg'],
        ['kelompok' => 7, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Vitria', 'niplama' => '340017760', 'nama' => 'Wa Ode Vitria Astika Sari S.Si, M.Ec.Dev', 'image_path' => '340017760.jpg'],
        ['kelompok' => 7, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Miftah', 'niplama' => '340055840', 'nama' => 'Miftahtul Khair Anwar, SST, M.E.', 'image_path' => '340055840.jpg'],

        // Kelompok 8
        ['kelompok' => 8, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Ridwan', 'niplama' => '340054412', 'nama' => 'Ridwan Kun Satria, S.Si., M.Si.', 'image_path' => '340054412.jpg'],
        ['kelompok' => 8, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Adiman', 'niplama' => '340055487', 'nama' => 'Adiman Suriawan, SE, M.E.', 'image_path' => '340055487.jpg'],
        ['kelompok' => 8, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'ika',    'niplama' => '340057562', 'nama' => 'Ristama Ika Pretty Manurung SST', 'image_path' => '340057562.jpg'],
        ['kelompok' => 8, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'jaka',   'niplama' => '340056847', 'nama' => 'Jaka Pratama SST, M.Stat.', 'image_path' => '340056847.jpg'],

        // Kelompok 9
        ['kelompok' => 9, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'juned',  'niplama' => '340055818', 'nama' => 'Junedi', 'image_path' => '340055818.jpg'],
        ['kelompok' => 9, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Fani',   'niplama' => '340056827', 'nama' => 'Fani Dewi Astuti, SST', 'image_path' => '340056827.jpg'],
        ['kelompok' => 9, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Vianey', 'niplama' => '340056478', 'nama' => 'Vianey Weda Rahesti SST, M.E.K.K.', 'image_path' => '340056478.jpg'],
        ['kelompok' => 9, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Zaima',  'niplama' => '340054309', 'nama' => 'Zaima Nurrusydah, SST, M.Si.', 'image_path' => '340054309.jpg'],

        // Kelompok 10
        ['kelompok' => 10, 'role' => 'frontliner', 'urutan' => 1, 'panggilan' => 'Rian',    'niplama' => '340062017', 'nama' => 'Rian Alfa Nurfalah S.Tr.Stat.', 'image_path' => '340062017.jpg'],
        ['kelompok' => 10, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'mala',    'niplama' => '340066522', 'nama' => 'Sri Nurmala Ningsih S.Tr.Stat', 'image_path' => '340066522.jpg'],
        ['kelompok' => 10, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Rahmina', 'niplama' => '340055950', 'nama' => 'Wa Ode Rahmina Sari SST', 'image_path' => '340055950.jpg'],
        ['kelompok' => 10, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Syifa',   'niplama' => '340058507', 'nama' => 'Syifa Reihana, SST', 'image_path' => '340058507.jpg'],

        // Kelompok 11 (Tim Penguatan / Cadangan Petugas)
        ['kelompok' => 11, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Muarrikh', 'niplama' => '340060208', 'nama' => 'Muarrikh Yazka Ginang Prasidana S.Tr.Stat.', 'image_path' => '340060208.jpg'],
        ['kelompok' => 11, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Tia',      'niplama' => '340016400', 'nama' => 'Rachmatiah Rachman, S.E.M.Si', 'image_path' => '340016400.jpg'],
        ['kelompok' => 11, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Mula',     'niplama' => '340018482', 'nama' => 'Mulawarman, S.Tr.Stat.', 'image_path' => '340018482.jpg'],
        ['kelompok' => 11, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Sasa',     'niplama' => '340017375', 'nama' => 'Sahunan Qola Jayati, SST', 'image_path' => '340017375.jpg'],

        // Kelompok 12 (Tim Penguatan / Cadangan Petugas)
        ['kelompok' => 12, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Farhan',   'niplama' => '340060215', 'nama' => 'Muhammad Farhan Robbani S.Tr.Stat.', 'image_path' => '340060215.jpg'],
        ['kelompok' => 12, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Farha',    'niplama' => '340017755', 'nama' => 'Farha Imamiah Gaffar, SE', 'image_path' => '340017755.jpg'],
        ['kelompok' => 12, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Dimas',    'niplama' => '340060052', 'nama' => 'Dimas Maladzi Wibawa S.Tr.Stat.', 'image_path' => '340060052.jpg'],
        ['kelompok' => 12, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Kadarsah', 'niplama' => '340018478', 'nama' => 'Muhamad Kadarsah, SP', 'image_path' => '340018478.jpg'],

        // Kelompok 13 (Penguatan / Tim Tambahan)
        ['kelompok' => 13, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Amrin',       'niplama' => '340056789', 'nama' => 'Amrin Barata, SST', 'image_path' => '340056789.jpg'],
        ['kelompok' => 13, 'role' => 'petugas',    'urutan' => 2, 'panggilan' => 'Damara',      'niplama' => '340058661', 'nama' => 'Damara Utama', 'image_path' => '340058661.jpg'],
        ['kelompok' => 13, 'role' => 'petugas',    'urutan' => 3, 'panggilan' => 'Tri Halisir', 'niplama' => '340059320', 'nama' => 'Tri Halisir, S.Si.', 'image_path' => '340059320.jpg'],
        ['kelompok' => 13, 'role' => 'petugas',    'urutan' => 4, 'panggilan' => 'Syadri',      'niplama' => '340058865', 'nama' => 'Muhammad Syadrie S.Tr.Stat', 'image_path' => '340058865.jpg'],
        ['kelompok' => 13, 'role' => 'petugas',    'urutan' => 5, 'panggilan' => 'gaya',        'niplama' => '340053274', 'nama' => 'Siti Rogayah S.ST, M.S.E, M.P.P', 'image_path' => '340053274.jpg'],
    ];

    private static bool $seeded = false;

    /**
     * Pastikan 53 Petugas PST, 10 Frontliner (termasuk Rian), 8 PPID, 6 CS, dan 7 Satpam terdaftar rapi di database
     */
    public static function ensureDatabaseSeeded(): void
    {
        if (self::$seeded || \Illuminate\Support\Facades\Cache::has('pst_seeded_check_v6') || !Schema::hasTable('petugas_layanans')) {
            return;
        }

        self::$seeded = true;

        try {
            // Hubungkan dengan tabel users jika ada
            $usersByNip = [];
            $allUsers = collect();
            if (Schema::hasTable('users')) {
                $allUsers = User::all();
                foreach ($allUsers as $u) {
                    if ($u->niplama) {
                        $usersByNip[trim((string)$u->niplama)] = $u;
                    }
                }
            }

            $existingOfficers = PetugasLayanan::where('grup', 'pst')->get();
            $existingByNip = $existingOfficers->keyBy('niplama');

            foreach (self::PST_MASTER as $data) {
                $nip = trim((string)$data['niplama']);
                $user = $usersByNip[$nip] ?? null;
                if (!$user && !empty($data['nama'])) {
                    $firstTwo = implode(' ', array_slice(explode(' ', trim(explode(',', $data['nama'])[0])), 0, 2));
                    $user = $allUsers->first(function($u) use ($firstTwo) {
                        return $firstTwo !== '' && stripos($u->nama_lengkap ?? '', $firstTwo) !== false;
                    });
                }

                $isFl = self::isOfficialFrontliner($nip, $data['nama']);
                $existing = $existingByNip->get($nip);
                if (!$existing && $data['panggilan'] === 'Rian') {
                    $existing = $existingOfficers->first(fn($o) => $o->niplama === '340060479' || stripos($o->nama ?? '', 'Rian Alfa') !== false);
                }

                if (!$existing) {
                    PetugasLayanan::create([
                        'user_id'          => $user ? $user->id : null,
                        'grup'             => 'pst',
                        'kategori_petugas' => $isFl ? 'frontliner' : 'petugas',
                        'niplama'          => $user && !empty($user->niplama) ? $user->niplama : $nip,
                        'nama'             => $data['nama'],
                        'panggilan'        => $data['panggilan'],
                        'image_path'       => $data['image_path'] ?? null,
                        'kelompok'         => $data['kelompok'],
                        'urutan'           => $isFl ? 1 : $data['urutan'],
                        'is_aktif'         => 1,
                    ]);
                } elseif ($isFl) {
                    // Pastikan 10 Frontliner resmi (termasuk Rian) selalu aktif, kategori frontliner, dan terhubung ke user_id
                    $needsUpdate = ($existing->kategori_petugas !== 'frontliner')
                        || (!$existing->is_aktif)
                        || ($user && $existing->user_id != $user->id)
                        || ($data['panggilan'] === 'Rian' && $existing->niplama === '340060479');
                    if ($needsUpdate) {
                        $existing->kategori_petugas = 'frontliner';
                        $existing->urutan = 1;
                        $existing->is_aktif = 1;
                        if ($user) {
                            $existing->user_id = $user->id;
                            if (!empty($user->niplama)) {
                                $existing->niplama = $user->niplama;
                            }
                        }
                        $existing->save();
                    }
                }
            }

            // Sinkronkan juga 8 PPID, 6 CS & 7 Satpam resmi beserta nomor WA
            self::syncOfficialPpid($allUsers);
            self::syncOfficialCsAndSatpam();

            \Illuminate\Support\Facades\Cache::put('pst_seeded_check_v6', true, now()->addHours(6));
        } catch (\Throwable $e) {
            // Silently ignore if table not accessible
        }
    }

    /**
     * Pastikan 6 CS & 7 Satpam resmi beserta nomor WhatsApp ada di petugas_layanans
     */
    public static function syncOfficialCsAndSatpam(): void
    {
        if (!Schema::hasTable('petugas_layanans')) {
            return;
        }

        // CS (6 resmi)
        $csLower = array_map(fn($x) => strtolower($x['nama']), self::OFFICIAL_CS);
        foreach (PetugasLayanan::where('grup', 'cs')->get() as $ex) {
            if (!in_array(strtolower(trim($ex->nama)), $csLower, true) && $ex->is_aktif) {
                $ex->is_aktif = 0;
                $ex->save();
            }
        }
        foreach (self::OFFICIAL_CS as $cs) {
            $ex = PetugasLayanan::where('grup', 'cs')
                ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($cs['nama'])])
                ->first();
            if ($ex) {
                $ex->nama = $cs['nama'];
                $ex->panggilan = $cs['panggilan'] ?? explode(' ', $cs['nama'])[0];
                $ex->no_wa = $cs['no_wa'];
                $ex->urutan = $cs['urutan'];
                $ex->kategori_petugas = 'cs';
                $ex->jabatan = 'Cleaning Service (CS)';
                $ex->is_aktif = 1;
                $ex->save();
            } else {
                PetugasLayanan::create([
                    'grup'             => 'cs',
                    'kategori_petugas' => 'cs',
                    'nama'             => $cs['nama'],
                    'panggilan'        => $cs['panggilan'] ?? explode(' ', $cs['nama'])[0],
                    'jabatan'          => 'Cleaning Service (CS)',
                    'no_wa'            => $cs['no_wa'],
                    'urutan'           => $cs['urutan'],
                    'is_aktif'         => 1,
                ]);
            }
        }

        // Satpam (7 resmi)
        $spLower = array_map(fn($x) => strtolower($x['nama']), self::OFFICIAL_SATPAM);
        foreach (PetugasLayanan::where('grup', 'satpam')->get() as $ex) {
            if (!in_array(strtolower(trim($ex->nama)), $spLower, true) && $ex->is_aktif) {
                $ex->is_aktif = 0;
                $ex->save();
            }
        }
        foreach (self::OFFICIAL_SATPAM as $sp) {
            $ex = PetugasLayanan::where('grup', 'satpam')
                ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($sp['nama'])])
                ->first();
            if ($ex) {
                $ex->nama = $sp['nama'];
                $ex->no_wa = $sp['no_wa'];
                $ex->urutan = $sp['urutan'];
                $ex->kategori_petugas = 'satpam';
                $ex->jabatan = 'Petugas Keamanan (Satpam)';
                $ex->is_aktif = 1;
                $ex->save();
            } else {
                PetugasLayanan::create([
                    'grup'             => 'satpam',
                    'kategori_petugas' => 'satpam',
                    'nama'             => $sp['nama'],
                    'panggilan'        => explode(' ', $sp['nama'])[0],
                    'jabatan'          => 'Petugas Keamanan (Satpam)',
                    'no_wa'            => $sp['no_wa'],
                    'urutan'           => $sp['urutan'],
                    'is_aktif'         => 1,
                ]);
            }
        }
    }

    /**
     * Pastikan 8 Petugas PPID resmi terdaftar aktif di petugas_layanans dan terhubung ke tabel users
     */
    public static function syncOfficialPpid($allUsers = null): void
    {
        if (!Schema::hasTable('petugas_layanans')) {
            return;
        }

        $users = $allUsers;
        if ($users === null && Schema::hasTable('users')) {
            $users = User::all();
        }
        $usersByNip = [];
        if ($users) {
            foreach ($users as $u) {
                if (!empty($u->niplama)) {
                    $usersByNip[trim((string)$u->niplama)] = $u;
                }
            }
        }

        $officialNips   = array_map(fn($x) => trim((string)$x['niplama']), self::OFFICIAL_PPID);
        $officialNames  = array_map(fn($x) => strtolower(trim($x['nama'])), self::OFFICIAL_PPID);

        // Nonaktifkan baris placeholder lama (seperti Astutyningsih, S.P. tunggal) bila bukan bagian dari 8 petugas PPID resmi
        foreach (PetugasLayanan::where('grup', 'ppid')->get() as $ex) {
            $exNip  = trim((string)($ex->niplama ?? ''));
            $exNama = strtolower(trim((string)($ex->nama ?? '')));
            if (!in_array($exNip, $officialNips, true) && !in_array($exNama, $officialNames, true)) {
                if ($ex->is_aktif) {
                    $ex->is_aktif = 0;
                    $ex->save();
                }
            }
        }

        foreach (self::OFFICIAL_PPID as $ppid) {
            $nip  = trim((string)$ppid['niplama']);
            $user = $usersByNip[$nip] ?? self::resolveUserByOfficer(null, $nip, $ppid['nama'], $users);

            $ex = PetugasLayanan::where('grup', 'ppid')
                ->where(function ($q) use ($nip, $ppid) {
                    $q->where('niplama', $nip)
                      ->orWhereRaw('LOWER(TRIM(nama)) = ?', [strtolower($ppid['nama'])]);
                })
                ->first();

            if ($ex) {
                $ex->user_id          = $user ? $user->id : $ex->user_id;
                $ex->niplama          = $nip;
                if ($user && !empty($user->nipbaru)) {
                    $ex->nipbaru = $user->nipbaru;
                }
                $ex->nama             = $ppid['nama'];
                $ex->panggilan        = $ppid['panggilan'];
                $ex->image_path       = $ppid['image_path'];
                $ex->kategori_petugas = 'ppid';
                $ex->jabatan          = $ex->jabatan ?: 'Petugas PPID';
                $ex->urutan           = $ppid['urutan'];
                $ex->is_aktif         = 1;
                $ex->save();
            } else {
                PetugasLayanan::create([
                    'user_id'          => $user ? $user->id : null,
                    'grup'             => 'ppid',
                    'kategori_petugas' => 'ppid',
                    'niplama'          => $nip,
                    'nipbaru'          => ($user && !empty($user->nipbaru)) ? $user->nipbaru : null,
                    'nama'             => $ppid['nama'],
                    'panggilan'        => $ppid['panggilan'],
                    'image_path'       => $ppid['image_path'],
                    'jabatan'          => 'Petugas PPID',
                    'urutan'           => $ppid['urutan'],
                    'is_aktif'         => 1,
                ]);
            }
        }
    }

    /**
     * Dapatkan petugas PPID Sesi 1 (1 orang) & Sesi 2 (1 orang) untuk tanggal tertentu.
     * - Untuk Desember 2026: mengikuti tepat jadwal resmi OFFICIAL_PPID_SCHEDULE (hari libur/akhir pekan kosong).
     * - Untuk hari kerja di luar Desember 2026: rotasi merata dari 8 petugas PPID aktif (1 orang/sesi, berbeda tiap sesi).
     */
    public static function getPpidSessionRosterForDate(Carbon $date): array
    {
        $dateStr = $date->toDateString();

        // Kumpulkan pool master PPID dari DB sekali per request (fallback ke OFFICIAL_PPID)
        static $cachedPoolByNip = null;
        static $cachedPoolList  = null;

        if ($cachedPoolByNip === null) {
            $cachedPoolByNip = [];
            $cachedPoolList  = [];
            try {
                if (Schema::hasTable('petugas_layanans')) {
                    $dbPpid = PetugasLayanan::where('grup', 'ppid')->where('is_aktif', 1)->orderBy('urutan')->orderBy('nama')->get();
                    foreach ($dbPpid as $p) {
                        $obj = (object)[
                            'id'         => $p->id,
                            'user_id'    => $p->user_id,
                            'niplama'    => trim((string)$p->niplama),
                            'nama'       => $p->nama,
                            'panggilan'  => $p->panggilan ?? '',
                            'image_path' => $p->image_path ?? null,
                        ];
                        $cachedPoolList[] = $obj;
                        if ($obj->niplama !== '') {
                            $cachedPoolByNip[$obj->niplama] = $obj;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // fallback ke OFFICIAL_PPID
            }

            foreach (self::OFFICIAL_PPID as $m) {
                $nip = trim((string)$m['niplama']);
                if (!isset($cachedPoolByNip[$nip])) {
                    $obj = (object)[
                        'id'         => null,
                        'user_id'    => null,
                        'niplama'    => $nip,
                        'nama'       => $m['nama'],
                        'panggilan'  => $m['panggilan'],
                        'image_path' => $m['image_path'],
                    ];
                    $cachedPoolByNip[$nip] = $obj;
                    $cachedPoolList[] = $obj;
                }
            }
        }

        $poolByNip = $cachedPoolByNip;
        $poolList  = $cachedPoolList;

        // 1. Tanggal yang ada pada jadwal resmi (Desember 2026)
        if (isset(self::OFFICIAL_PPID_SCHEDULE[$dateStr])) {
            $pair = self::OFFICIAL_PPID_SCHEDULE[$dateStr];
            $nip1 = $pair[1] ?? null;
            $nip2 = $pair[2] ?? null;
            return [
                'sesi_1' => ($nip1 && isset($poolByNip[$nip1])) ? $poolByNip[$nip1] : null,
                'sesi_2' => ($nip2 && isset($poolByNip[$nip2])) ? $poolByNip[$nip2] : null,
            ];
        }

        // 2. Desember 2026 di luar daftar resmi (Sabtu/Minggu & libur Natal 24-25 Des): tidak ada jadwal PPID
        if ($date->year === 2026 && $date->month === 12) {
            return ['sesi_1' => null, 'sesi_2' => null];
        }

        // 3. Akhir pekan di bulan lain: libur
        if ($date->isWeekend() || empty($poolList)) {
            return ['sesi_1' => null, 'sesi_2' => null];
        }

        // 4. Rotasi otomatis untuk bulan-bulan berikutnya (1 orang Sesi 1, 1 orang Sesi 2)
        $total = count($poolList);
        $workIdx = self::getWorkDayIndex($date);
        $i1 = ($workIdx * 2) % $total;
        $i2 = ($total > 1) ? (($workIdx * 2 + 1) % $total) : $i1;

        return [
            'sesi_1' => $poolList[$i1] ?? null,
            'sesi_2' => $poolList[$i2] ?? null,
        ];
    }

    /**
     * Sinkronkan jadwal PPID (1 orang Sesi 1 + 1 orang Sesi 2) pada tanggal tertentu.
     * Menjaga entri manual/upload atau yang sudah memiliki pengganti/status khusus agar tidak tertimpa.
     */
    public static function syncPpidDate(string $dateStr): void
    {
        if (!Schema::hasTable('jadwal_layanans')) {
            return;
        }

        try {
            self::ensureDatabaseSeeded();
            $date = Carbon::parse($dateStr);
            $roster = self::getPpidSessionRosterForDate($date);
            $s1Off = $roster['sesi_1'];
            $s2Off = $roster['sesi_2'];

            $existing = JadwalLayanan::where('grup', 'ppid')->where('tanggal', $dateStr)->get();

            // Jika hari libur/tidak ada jadwal PPID pada tanggal resmi (misal 24-25 Des atau akhir pekan)
            if (!$s1Off && !$s2Off) {
                // Bersihkan hanya baris sistem lama placeholder (Astutyningsih) bila belum disentuh manual
                JadwalLayanan::where('grup', 'ppid')
                    ->where('tanggal', $dateStr)
                    ->where('sumber', 'sistem')
                    ->whereIn('status', ['Bertugas', 'Terjadwal'])
                    ->where(function ($q) {
                        $q->whereNull('pengganti_nama')->orWhere('pengganti_nama', '');
                    })
                    ->delete();
                return;
            }

            $expectedMap = [];
            if ($s1Off) {
                $expectedMap[1] = $s1Off;
            }
            if ($s2Off) {
                $expectedMap[2] = $s2Off;
            }

            // Cek apakah ada baris sistem lama yang tidak sesuai jadwal resmi (misal Astutyningsih tunggal atau belum 2 sesi)
            $needsClean = false;
            foreach ($existing as $row) {
                if ($row->sumber !== 'sistem' || !empty($row->pengganti_nama) || !in_array($row->status, ['Bertugas', 'Terjadwal'], true)) {
                    continue;
                }
                $sesi = (int)($row->sesi ?: 1);
                $exp  = $expectedMap[$sesi] ?? null;
                if (!$exp) {
                    $needsClean = true;
                    break;
                }
                $sameNip  = !empty($row->niplama) && trim((string)$row->niplama) === trim((string)$exp->niplama);
                $sameName = strcasecmp(trim((string)$row->nama), trim((string)$exp->nama)) === 0;
                if (!$sameNip && !$sameName) {
                    $needsClean = true;
                    break;
                }
            }

            if ($needsClean) {
                JadwalLayanan::where('grup', 'ppid')
                    ->where('tanggal', $dateStr)
                    ->where('sumber', 'sistem')
                    ->whereIn('status', ['Bertugas', 'Terjadwal'])
                    ->where(function ($q) {
                        $q->whereNull('pengganti_nama')->orWhere('pengganti_nama', '');
                    })
                    ->delete();
                $existing = JadwalLayanan::where('grup', 'ppid')->where('tanggal', $dateStr)->get();
            }

            $isFriday = $date->isFriday();
            $sessionTimes = [
                1 => ['mulai' => '08:00:00', 'selesai' => $isFriday ? '11:30:00' : '12:00:00', 'ket' => 'Petugas PPID — Sesi 1'],
                2 => ['mulai' => '13:00:00', 'selesai' => '15:30:00', 'ket' => 'Petugas PPID — Sesi 2'],
            ];

            foreach ($expectedMap as $sesiNum => $off) {
                $alreadyHasSesi = $existing->contains(fn($r) => (int)($r->sesi ?: 1) === $sesiNum);
                if (!$alreadyHasSesi) {
                    $created = JadwalLayanan::create([
                        'grup'        => 'ppid',
                        'tanggal'     => $dateStr,
                        'sesi'        => $sesiNum,
                        'jam_mulai'   => $sessionTimes[$sesiNum]['mulai'],
                        'jam_selesai' => $sessionTimes[$sesiNum]['selesai'],
                        'user_id'     => $off->user_id ?? null,
                        'niplama'     => $off->niplama ?? null,
                        'nama'        => $off->nama,
                        'status'      => 'Bertugas',
                        'sumber'      => 'sistem',
                        'keterangan'  => $sessionTimes[$sesiNum]['ket'],
                    ]);
                    $existing->push($created);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan error DB agar tidak mengganggu halaman
        }
    }

    /**
     * Sinkronkan jadwal PPID untuk 1 bulan penuh (cepat & aman dengan cache)
     */
    public static function syncPpidMonth(int $tahun, int $bulan): void
    {
        if (!Schema::hasTable('jadwal_layanans')) {
            return;
        }

        $cacheKey = "ppid_month_synced_v1_{$tahun}_{$bulan}";
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return;
        }

        try {
            self::ensureDatabaseSeeded();
            $firstDay = Carbon::create($tahun, $bulan, 1);
            $lastDay  = $firstDay->copy()->endOfMonth();

            for ($d = $firstDay->copy(); $d->lte($lastDay); $d->addDay()) {
                self::syncPpidDate($d->toDateString());
            }

            \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addHours(6));
        } catch (\Throwable $e) {
            // Abaikan bila DB tidak tersedia
        }
    }

    /**
     * Penempatan TETAP 6 Area Cleaning Service (sesuai daftar resmi):
     * - Lantai 1        : Yonang
     * - Lantai 2        : Wa Ode Sarliana (Liana)
     * - Lantai 3        : Nentalea Nurqadah (Idang)
     * - Lantai 2 & 3    : Reswan
     * - Lantai 4        : Putu Saweda (Putu)
     * - Halaman & Taman : Mat Asdi
     * Tidak lagi diacak/rotasi setiap hari.
     */
    public static function getCsFloorRosterForDate(Carbon $date): array
    {
        $pool = [];
        $poolByName = [];
        try {
            if (Schema::hasTable('petugas_layanans')) {
                $dbCs = PetugasLayanan::where('grup', 'cs')->where('is_aktif', 1)->orderBy('urutan')->orderBy('nama')->get();
                foreach ($dbCs as $c) {
                    $obj = (object)[
                        'id'      => $c->id,
                        'user_id' => $c->user_id,
                        'niplama' => $c->niplama,
                        'nama'    => $c->nama,
                        'no_wa'   => $c->no_wa ?: '-',
                    ];
                    $pool[] = $obj;
                    $poolByName[strtolower(trim($c->nama))] = $obj;
                }
            }
        } catch (\Throwable $e) {
            // Fallback langsung ke OFFICIAL_CS bila koneksi DB tidak tersedia
        }

        $officialByName = [];
        foreach (self::OFFICIAL_CS as $c) {
            $obj = (object)[
                'id'      => null,
                'user_id' => null,
                'niplama' => null,
                'nama'    => $c['nama'],
                'no_wa'   => $c['no_wa'],
            ];
            $officialByName[strtolower(trim($c['nama']))] = $obj;
            if (!isset($poolByName[strtolower(trim($c['nama']))])) {
                $pool[] = $obj;
                $poolByName[strtolower(trim($c['nama']))] = $obj;
            }
        }

        $assignments = [];
        $assignedNames = [];
        $idx = 0;
        foreach (self::CS_FIXED_ASSIGNMENTS as $area => $fixedName) {
            $key = strtolower(trim($fixedName));
            $officer = $poolByName[$key] ?? $officialByName[$key] ?? (object)[
                'id'      => null,
                'user_id' => null,
                'niplama' => null,
                'nama'    => $fixedName,
                'no_wa'   => '-',
            ];
            $assignments[] = (object)[
                'area'    => $area,
                'urutan'  => $idx + 1,
                'officer' => $officer,
            ];
            $assignedNames[] = $key;
            $idx++;
        }

        $standby = null;
        foreach ($pool as $cand) {
            if (!in_array(strtolower(trim($cand->nama)), $assignedNames, true)) {
                $standby = $cand;
                break;
            }
        }

        return [
            'assignments' => $assignments,
            'standby'     => $standby,
            'pool'        => $pool,
        ];
    }

    /**
     * Penentuan tanggal operasional jadwal Satpam berdasarkan batas waktu pukul 08:00 WITA.
     * Sebelum pukul 08:00 WITA, petugas yang sedang bertugas adalah Shift 2 (20:00–08:00)
     * milik hari sebelumnya; mulai pukul 08:00 WITA hari penugasan berganti ke hari ini.
     */
    public static function getSatpamOperationalDate(?Carbon $now = null): Carbon
    {
        $dt = ($now ? $now->copy() : Carbon::now('Asia/Makassar'))->setTimezone('Asia/Makassar');
        if ((int) $dt->format('H') < 8) {
            return $dt->subDay()->startOfDay();
        }
        return $dt->startOfDay();
    }

    /**
     * Rotasi harian 2 Shift Satpam (12 Jam) secara bergiliran:
     * - Shift 1 (08:00 - 20:00 WITA): 2 personil
     * - Shift 2 (20:00 - 08:00 WITA): 2 personil
     * - Libur / Istirahat bergiliran: 3 personil (dari 7 petugas)
     *
     * Pergeseran mundur 2 posisi tiap hari menjamin tidak ada personil yang
     * kena Shift 2 malam langsung bersambung Shift 1 pagi (0 double shift),
     * dan ketiga shift yang ditampilkan (Shift 2 Kemarin, Shift 1, Shift 2)
     * selalu berisi 6 personil yang seluruhnya berbeda.
     */
    public static function getSatpamShiftRosterForDate(Carbon $date): array
    {
        $pool = [];
        if (Schema::hasTable('petugas_layanans')) {
            $dbSp = PetugasLayanan::where('grup', 'satpam')->where('is_aktif', 1)->orderBy('urutan')->orderBy('nama')->get();
            foreach ($dbSp as $s) {
                $pool[] = (object)[
                    'id'      => $s->id,
                    'user_id' => $s->user_id,
                    'niplama' => $s->niplama,
                    'nama'    => $s->nama,
                    'no_wa'   => $s->no_wa ?: '-',
                ];
            }
        }
        if (count($pool) < 6) {
            $pool = array_map(fn($s) => (object)[
                'id'      => null,
                'user_id' => null,
                'niplama' => null,
                'nama'    => $s['nama'],
                'no_wa'   => $s['no_wa'],
            ], self::OFFICIAL_SATPAM);
        }

        $total = count($pool);
        $epoch = Carbon::create(2026, 1, 1, 0, 0, 0, 'Asia/Makassar')->startOfDay();
        $targetDay = $date->copy()->setTimezone('Asia/Makassar')->startOfDay();
        $dayOffset = (int) $epoch->diffInDays($targetDay, false);

        // Pergeseran mundur 2 posisi/hari (anti double-shift, 6 personil unik di 3 shift tampil)
        $mod = ((($dayOffset * 2) % $total) + $total) % $total;
        $base = ($total - $mod) % $total;

        $shift1 = [
            $pool[$base % $total],
            $pool[($base + 1) % $total],
        ];
        $shift2 = [
            $pool[($base + 2) % $total],
            $pool[($base + 3) % $total],
        ];
        $off = [];
        for ($i = 4; $i < $total; $i++) {
            $off[] = $pool[($base + $i) % $total];
        }

        return [
            'shift_1' => $shift1,
            'shift_2' => $shift2,
            'off'     => $off,
            'pool'    => $pool,
        ];
    }

    /**
     * Sinkronisasi jadwal Satpam untuk 1 tanggal operasional:
     * 2 petugas Shift 1 (08:00-20:00 WITA) + 2 petugas Shift 2 (20:00-08:00 WITA).
     */
    public static function syncSatpamDate(string $dateStr, bool $forceResetSistem = false): int
    {
        if (!Schema::hasTable('jadwal_layanans')) {
            return 0;
        }
        self::ensureDatabaseSeeded();

        $dateCarbon = Carbon::parse($dateStr, 'Asia/Makassar')->startOfDay();
        $existing = JadwalLayanan::where('tanggal', $dateStr)->where('grup', 'satpam')->get();
        $officialNames = array_map(fn($x) => strtolower($x['nama']), self::OFFICIAL_SATPAM);

        $s1Count = $existing->where('sesi', 1)->count();
        $s2Count = $existing->where('sesi', 2)->count();

        $needsSync = $forceResetSistem
            || ($s1Count !== 2)
            || ($s2Count !== 2)
            || $existing->contains(fn($r) => $r->sumber === 'sistem' && !in_array(strtolower(trim((string)$r->nama)), $officialNames, true));

        if (!$needsSync) {
            return 0;
        }

        // Hapus baris sistem yang belum diabsen/diubah manual agar sinkron tepat 2 petugas per shift
        JadwalLayanan::where('tanggal', $dateStr)
            ->where('grup', 'satpam')
            ->where('sumber', 'sistem')
            ->whereIn('status', ['Bertugas', 'Terjadwal'])
            ->whereNull('absen_masuk_at')
            ->delete();

        $roster = self::getSatpamShiftRosterForDate($dateCarbon);
        $existingNow = JadwalLayanan::where('tanggal', $dateStr)->where('grup', 'satpam')->get();
        $createdCount = 0;

        $shiftConfigs = [
            1 => ['list' => $roster['shift_1'], 'mulai' => '08:00:00', 'selesai' => '20:00:00', 'ket' => 'Shift 1 (08:00 - 20:00 WITA)'],
            2 => ['list' => $roster['shift_2'], 'mulai' => '20:00:00', 'selesai' => '08:00:00', 'ket' => 'Shift 2 (20:00 - 08:00 WITA)'],
        ];

        foreach ($shiftConfigs as $shiftNum => $sData) {
            foreach ($sData['list'] as $sOff) {
                $alreadyInShift = $existingNow->where('sesi', $shiftNum)->contains(fn($r) => strcasecmp(trim((string)$r->nama), trim((string)$sOff->nama)) === 0);
                if (!$alreadyInShift && $existingNow->where('sesi', $shiftNum)->count() < 2) {
                    $created = JadwalLayanan::create([
                        'grup'        => 'satpam',
                        'tanggal'     => $dateStr,
                        'sesi'        => $shiftNum,
                        'jam_mulai'   => $sData['mulai'],
                        'jam_selesai' => $sData['selesai'],
                        'user_id'     => $sOff->user_id ?? null,
                        'niplama'     => $sOff->niplama ?? null,
                        'nama'        => $sOff->nama,
                        'status'      => 'Bertugas',
                        'sumber'      => 'sistem',
                        'keterangan'  => $sData['ket'],
                    ]);
                    $existingNow->push($created);
                    $createdCount++;
                }
            }
        }

        return $createdCount;
    }

    /**
     * Format nomor WhatsApp Indonesia ke link wa.me
     */
    public static function buildWaLink(?string $rawWa, string $nama, string $roleLabel = 'Petugas'): ?string
    {
        if (empty($rawWa) || $rawWa === '-') {
            return null;
        }
        $cleaned = preg_replace('/[^0-9]/', '', $rawWa);
        if (empty($cleaned)) {
            return null;
        }
        if (str_starts_with($cleaned, '0')) {
            $cleaned = '62' . substr($cleaned, 1);
        }
        return 'https://wa.me/' . $cleaned . '?text=' . urlencode("Halo {$nama} ({$roleLabel}), koordinasi tugas kedinasan BPS Provinsi Sultra.");
    }

    /**
     * Resolusi objek User di tabel `users` berdasarkan user_id / niplama / nama / panggilan.
     * Penting karena beberapa nama singkat di PST_MASTER (misal "Wildan") berbeda dengan
     * nama_lengkap di tabel `users` ("Mochamad Wildan Maulana").
     */
    public static function resolveUserByOfficer($userId = null, ?string $niplama = null, ?string $nama = null, $allUsers = null): ?User
    {
        if (!Schema::hasTable('users')) {
            return null;
        }

        $users = $allUsers ?? User::all();

        // 1. Cari lewat niplama langsung
        $cleanNip = trim((string)($niplama ?? ''));
        if ($cleanNip !== '') {
            $byNip = $users->first(fn($u) => trim((string)($u->niplama ?? '')) === $cleanNip);
            if ($byNip) {
                return $byNip;
            }
        }

        // 2. Cari niplama dari PST_MASTER menggunakan nama / panggilan (mis. "Wildan" -> 340060763)
        $cleanNama = trim((string)($nama ?? ''));
        $baseNama  = trim(explode(',', $cleanNama)[0]);
        $baseNama  = trim((string) preg_replace('/\b(S\.?Tr\.?Stat\.?|S\.?Stat\.?|S\.?ST\.?|SST|S\.?Si\.?|M\.?Si\.?|S\.?E\.?|M\.?E\.?|M\.?A\.?|S\.?Kom\.?|S\.?P\.?|A\.?Md\.?|M\.?M\.?|S\.?Sos\.?|S\.?H\.?|Ph\.?D\.?)\b\.?/i', '', $baseNama));
        $baseNama  = trim((string) preg_replace('/\s+/', ' ', $baseNama));
        if ($baseNama !== '') {
            $baseLower = strtolower($baseNama);
            foreach (self::PST_MASTER as $m) {
                $mNamaBase = strtolower(trim(explode(',', $m['nama'])[0]));
                $mPanggilan = strtolower(trim($m['panggilan'] ?? ''));
                if ($baseLower === $mNamaBase
                    || ($mPanggilan !== '' && $baseLower === $mPanggilan)
                    || ($mPanggilan !== '' && stripos($baseLower, $mPanggilan) !== false && strlen($mPanggilan) >= 4)
                    || stripos($mNamaBase, $baseLower) !== false
                    || stripos($baseLower, $mNamaBase) !== false) {
                    $mNip = trim((string)$m['niplama']);
                    $byMasterNip = $users->first(fn($u) => trim((string)($u->niplama ?? '')) === $mNip);
                    if ($byMasterNip) {
                        return $byMasterNip;
                    }
                }
            }
        }

        // 3. Cek petugas_layanans jika userId kemungkinan ID petugas_layanans atau user_id langsung
        if (!empty($userId) && is_numeric($userId)) {
            $uidInt = (int)$userId;
            $byId = $users->first(fn($u) => (int)$u->id === $uidInt);
            if ($byId) {
                // Pastikan user_id tidak tertukar dengan petugas_layanans.id saat nama diberikan
                if ($baseNama === '' || stripos($byId->nama_lengkap ?? '', explode(' ', $baseNama)[0]) !== false) {
                    return $byId;
                }
            }
            if (Schema::hasTable('petugas_layanans')) {
                $pl = PetugasLayanan::find($uidInt);
                if ($pl) {
                    if (!empty($pl->user_id)) {
                        $byPlUid = $users->first(fn($u) => (int)$u->id === (int)$pl->user_id);
                        if ($byPlUid) {
                            return $byPlUid;
                        }
                    }
                    if (!empty($pl->niplama)) {
                        $byPlNip = $users->first(fn($u) => trim((string)($u->niplama ?? '')) === trim((string)$pl->niplama));
                        if ($byPlNip) {
                            return $byPlNip;
                        }
                    }
                }
            }
            if ($byId) {
                return $byId;
            }
        }

        // 4. Fallback pencocokan nama pada users.nama_lengkap
        if ($baseNama !== '') {
            $matched = $users->first(fn($u) => stripos($u->nama_lengkap ?? '', $baseNama) !== false);
            if ($matched) {
                return $matched;
            }
            $tokens = array_values(array_filter(explode(' ', $baseNama), fn($t) => strlen(trim($t, '.')) >= 3));
            if (count($tokens) >= 2) {
                $firstTwo = $tokens[0] . ' ' . $tokens[1];
                $matched2 = $users->first(fn($u) => stripos($u->nama_lengkap ?? '', $firstTwo) !== false);
                if ($matched2) {
                    return $matched2;
                }
            }
            if (!empty($tokens)) {
                $firstTok = $tokens[0];
                $matched1 = $users->first(fn($u) => stripos($u->nama_lengkap ?? '', $firstTok) !== false);
                if ($matched1) {
                    return $matched1;
                }
            }
        }

        return null;
    }

    /**
     * Kumpulkan seluruh user_id rekan se-kategori PST (sesama Frontliner atau sesama Petugas Biasa).
     */
    public static function collectPeerPstUserIds(bool $isFrontliner, $allUsers = null): array
    {
        $users = $allUsers ?? User::all();
        $targetUserIds = [];

        // 1. Dari petugas_layanans aktif
        if (Schema::hasTable('petugas_layanans')) {
            $officers = PetugasLayanan::where('grup', 'pst')->where('is_aktif', 1)->get();
            foreach ($officers as $off) {
                $offIsFl = self::isOfficialFrontliner($off->niplama, $off->nama);
                if ($offIsFl !== $isFrontliner) {
                    continue;
                }
                $resolved = self::resolveUserByOfficer($off->user_id, $off->niplama, $off->nama, $users);
                if ($resolved) {
                    $targetUserIds[] = (int)$resolved->id;
                }
            }
        }

        // 2. Pastikan seluruh 10 Frontliner / 53 Petugas PST master ikut tercakup
        foreach (self::PST_MASTER as $m) {
            $mIsFl = self::isOfficialFrontliner($m['niplama'], $m['nama']);
            if ($mIsFl !== $isFrontliner) {
                continue;
            }
            $resolved = self::resolveUserByOfficer(null, $m['niplama'], $m['nama'], $users);
            if ($resolved) {
                $targetUserIds[] = (int)$resolved->id;
            }
        }

        return array_values(array_unique(array_filter($targetUserIds)));
    }

    /**
     * Helper tahan-banting untuk menyisipkan 1 baris ke tabel `notifications`.
     * Otomatis menyesuaikan skema database:
     * - Mendukung PK `id` bertipe UUID (char/varchar) maupun integer auto-increment
     * - Mengisi kolom Laravel morph (type, notifiable_type, notifiable_id, data, read_at)
     *   sekaligus kolom legacy (user_id, niplama, judul, pesan, url, link, tipe, is_read) bila ada
     */
    public static function insertNotificationRow(?User $recipient, int $recipientId, string $type, array $dataPayload, ?string $legacyTipe = 'pst'): bool
    {
        if ($recipientId <= 0 || !Schema::hasTable('notifications')) {
            return false;
        }

        static $notifCols = null;
        static $idIsString = null;
        if ($notifCols === null) {
            try {
                $notifCols = Schema::getColumnListing('notifications');
            } catch (\Throwable $e) {
                $notifCols = ['id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'read_at', 'created_at', 'updated_at'];
            }
            $idIsString = true;
            try {
                $colInfo = DB::select("SHOW COLUMNS FROM `notifications` LIKE 'id'");
                if (!empty($colInfo)) {
                    $colType = strtolower((string)($colInfo[0]->Type ?? ''));
                    $colExtra = strtolower((string)($colInfo[0]->Extra ?? ''));
                    if (str_contains($colType, 'int') || str_contains($colExtra, 'auto_increment')) {
                        $idIsString = false;
                    }
                }
            } catch (\Throwable $e) {
                // fallback default UUID string
            }
        }

        $now = now();
        $row = [];
        if ($idIsString && in_array('id', $notifCols, true)) {
            $row['id'] = (string) \Illuminate\Support\Str::uuid();
        }
        if (in_array('type', $notifCols, true)) {
            $row['type'] = $type;
        }
        if (in_array('notifiable_type', $notifCols, true)) {
            $row['notifiable_type'] = 'App\User';
        }
        if (in_array('notifiable_id', $notifCols, true)) {
            $row['notifiable_id'] = $recipientId;
        }
        if (in_array('data', $notifCols, true)) {
            $row['data'] = json_encode($dataPayload);
        }
        if (in_array('read_at', $notifCols, true)) {
            $row['read_at'] = null;
        }
        if (in_array('user_id', $notifCols, true)) {
            $row['user_id'] = $recipientId;
        }
        if (in_array('niplama', $notifCols, true)) {
            $row['niplama'] = ($recipient && !empty($recipient->niplama)) ? trim((string)$recipient->niplama) : (string)$recipientId;
        }
        if (in_array('judul', $notifCols, true)) {
            $row['judul'] = (string)($dataPayload['judul'] ?? 'Pemberitahuan PST');
        }
        if (in_array('pesan', $notifCols, true)) {
            $row['pesan'] = (string)($dataPayload['pesan'] ?? '');
        }
        if (in_array('url', $notifCols, true)) {
            $row['url'] = (string)($dataPayload['url'] ?? '/dashboard');
        }
        if (in_array('link', $notifCols, true)) {
            $row['link'] = (string)($dataPayload['url'] ?? '/dashboard');
        }
        if (in_array('tipe', $notifCols, true)) {
            $row['tipe'] = $legacyTipe;
        }
        if (in_array('is_read', $notifCols, true)) {
            $row['is_read'] = 0;
        }
        if (in_array('created_at', $notifCols, true)) {
            $row['created_at'] = $now;
        }
        if (in_array('updated_at', $notifCols, true)) {
            $row['updated_at'] = $now;
        }

        try {
            DB::table('notifications')->insert($row);
        } catch (\Throwable $e) {
            // Fallback bila tipe kolom `id` berbeda dari deteksi awal
            try {
                if (isset($row['id'])) {
                    unset($row['id']);
                } else {
                    $row['id'] = (string) \Illuminate\Support\Str::uuid();
                }
                DB::table('notifications')->insert($row);
            } catch (\Throwable $e2) {
                \Illuminate\Support\Facades\Log::warning('Gagal insert notifikasi PST: ' . $e2->getMessage());
                return false;
            }
        }

        \Illuminate\Support\Facades\Cache::forget("u_notif_{$recipientId}");
        \Illuminate\Support\Facades\Cache::forget("u_notif_cnt_{$recipientId}");
        return true;
    }

    /**
     * Cek apakah notifikasi untuk jadwal_id + type (+ opsional pengganti) sudah pernah dikirim ke user
     * (baik yang belum dibaca maupun yang sudah dibaca, agar tidak pernah duplikat / muncul ulang).
     */
    protected static function notificationAlreadyExists(int $uid, string $type, int $jadwalId, ?string $penggantiNama = null): bool
    {
        if ($uid <= 0 || !Schema::hasTable('notifications')) {
            return false;
        }
        try {
            $q = DB::table('notifications')
                ->where('notifiable_id', $uid)
                ->where('type', $type)
                ->where('data', 'LIKE', '%"jadwal_id":' . $jadwalId . '%');
            if ($penggantiNama !== null && $penggantiNama !== '') {
                $q->where('data', 'LIKE', '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $penggantiNama) . '%');
            }
            return $q->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Broadcast notifikasi pengganti PST (Siapa Cepat Dia Dapat):
     * - Jika Frontliner berhalangan -> kirim ke SEMUA Frontliner lain
     * - Jika Petugas PST biasa berhalangan -> kirim ke SEMUA Petugas PST biasa lain
     */
    public static function notifyPstReplacementNeeded(JadwalLayanan $jadwal, ?string $alasan = null, bool $deduplicate = false): int
    {
        if ($jadwal->grup !== 'pst' || !Schema::hasTable('notifications') || !Schema::hasTable('users')) {
            return 0;
        }

        $isFl = self::isOfficialFrontliner($jadwal->niplama, $jadwal->nama);
        $kategoriLabel = $isFl ? 'Frontliner PST' : 'Petugas Layanan PST';

        $allUsers = User::all();
        $usersById = $allUsers->keyBy('id');
        $targetUserIds = self::collectPeerPstUserIds($isFl, $allUsers);

        // Kecualikan petugas yang berhalangan sendiri
        $asalUser = self::resolveUserByOfficer($jadwal->user_id, $jadwal->niplama, $jadwal->nama, $allUsers);
        $excludeUid = $asalUser ? (int)$asalUser->id : (int)($jadwal->user_id ?? 0);

        $targetUserIds = array_values(array_unique(array_filter($targetUserIds, fn($id) => (int)$id !== $excludeUid)));

        $tglLabel = $jadwal->tanggal ? Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y') : now()->translatedFormat('l, d F Y');
        $sesiLabel = $jadwal->sesi ? "Sesi {$jadwal->sesi}" : 'Jadwal Harian';
        $alasanText = $alasan ? " ({$alasan})" : '';

        $sent = 0;
        foreach ($targetUserIds as $uid) {
            $uidInt = (int)$uid;
            if ($deduplicate && self::notificationAlreadyExists($uidInt, 'App\Notifications\PstPenggantiRequestNotification', (int)$jadwal->id)) {
                continue;
            }
            $payload = [
                'judul'         => "Butuh Pengganti {$kategoriLabel}",
                'pesan'         => "{$jadwal->nama} berhalangan bertugas pada {$tglLabel} ({$sesiLabel}){$alasanText}. Klik untuk konfirmasi bersedia menggantikan (siapa cepat dia dapat).",
                'action_type'   => 'claim_pst_pengganti',
                'jadwal_id'     => (int)$jadwal->id,
                'is_frontliner' => $isFl,
                'kategori'      => $kategoriLabel,
                'nama_asal'     => $jadwal->nama,
                'tanggal'       => $tglLabel,
                'sesi'          => $sesiLabel,
                'alasan'        => $alasan ?: ($jadwal->status ?: 'Berhalangan'),
                'url'           => '/dashboard?claim_pst=' . $jadwal->id,
            ];
            if (self::insertNotificationRow($usersById->get($uidInt), $uidInt, 'App\Notifications\PstPenggantiRequestNotification', $payload, 'pst_claim')) {
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Kirim notifikasi ketika petugas PST resmi digantikan oleh petugas pengganti tertentu
     * (baik karena ditunjuk Admin di Kelola Jadwal maupun karena diklaim langsung oleh rekan).
     * - Petugas Pengganti: mendapat notifikasi penugasan pengganti
     * - Petugas Asal: mendapat notifikasi jadwal telah digantikan
     * - Rekan Se-Kategori Lainnya: mendapat notifikasi info pergantian agar semua tersinkron
     */
    public static function notifyPstReplacementAssigned(JadwalLayanan $jadwal, ?User $penggantiUser = null, bool $notifyPeers = false, bool $deduplicate = false, ?string $penggantiNip = null): int
    {
        if (!in_array($jadwal->grup, ['pst', 'ppid'], true) || !Schema::hasTable('notifications') || !Schema::hasTable('users')) {
            return 0;
        }

        $isPpid = ($jadwal->grup === 'ppid');
        $allUsers = User::all();
        $usersById = $allUsers->keyBy('id');
        $isFl = !$isPpid && self::isOfficialFrontliner($jadwal->niplama, $jadwal->nama);
        $kategoriLabel = $isPpid ? 'Petugas PPID' : ($isFl ? 'Frontliner PST' : 'Petugas Layanan PST');
        $dashboardLabel = $isPpid ? 'Dashboard Pelayanan PPID' : 'Dashboard Pelayanan PST';
        $legacyTipe = $isPpid ? 'ppid_ganti' : 'pst_ganti';

        $penggantiNamaRaw = trim((string)($jadwal->pengganti_nama ?? ''));
        if ($penggantiNamaRaw === '' && !empty($jadwal->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $jadwal->keterangan, $mPeng)) {
            $penggantiNamaRaw = trim($mPeng[1]);
        }

        $resolvedNip = trim((string)($penggantiNip ?? ''));
        if ($resolvedNip === '' && $penggantiNamaRaw !== '') {
            if (Schema::hasTable('petugas_layanans')) {
                $plMatch = PetugasLayanan::where('grup', $jadwal->grup)
                    ->where('nama', $penggantiNamaRaw)
                    ->first();
                if ($plMatch && !empty($plMatch->niplama)) {
                    $resolvedNip = trim((string)$plMatch->niplama);
                }
            }
            if ($resolvedNip === '') {
                $baseLower = strtolower(trim(explode(',', $penggantiNamaRaw)[0]));
                $masterList = $isPpid ? self::OFFICIAL_PPID : self::PST_MASTER;
                foreach ($masterList as $m) {
                    $mNamaBase = strtolower(trim(explode(',', $m['nama'])[0]));
                    if ($baseLower === $mNamaBase || stripos($mNamaBase, $baseLower) !== false || stripos($baseLower, $mNamaBase) !== false) {
                        $resolvedNip = trim((string)$m['niplama']);
                        break;
                    }
                }
            }
        }

        $penggantiResolved = $penggantiUser ?: self::resolveUserByOfficer($jadwal->pengganti_user_id, $resolvedNip !== '' ? $resolvedNip : null, $penggantiNamaRaw, $allUsers);
        $asalResolved      = self::resolveUserByOfficer($jadwal->user_id, $jadwal->niplama, $jadwal->nama, $allUsers);

        $penggantiNama = $penggantiNamaRaw !== '' ? $penggantiNamaRaw : ($penggantiResolved->nama_lengkap ?? 'Petugas Pengganti');
        $tglLabel      = $jadwal->tanggal ? Carbon::parse($jadwal->tanggal)->translatedFormat('l, d F Y') : now()->translatedFormat('l, d F Y');
        $sesiLabel     = $jadwal->sesi ? "Sesi {$jadwal->sesi}" : 'Jadwal Harian';

        // Tandai notifikasi broadcast permintaan pengganti lama untuk jadwal ini sebagai sudah dibaca
        try {
            DB::table('notifications')
                ->where('type', 'App\Notifications\PstPenggantiRequestNotification')
                ->whereNull('read_at')
                ->where('data', 'LIKE', '%"jadwal_id":' . (int)$jadwal->id . '%')
                ->update(['read_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $e) {
            // abaikan
        }

        $sent = 0;
        $notifiedIds = [];

        $pushNotif = function (int $uid, string $type, string $judul, string $pesan, ?User $fallbackRecipient = null) use (&$sent, &$notifiedIds, $usersById, $jadwal, $isFl, $kategoriLabel, $tglLabel, $sesiLabel, $penggantiNama, $resolvedNip, $deduplicate, $legacyTipe) {
            if ($uid <= 0 || in_array($uid, $notifiedIds, true)) {
                return;
            }
            $notifiedIds[] = $uid;
            if ($deduplicate && self::notificationAlreadyExists($uid, $type, (int)$jadwal->id, $penggantiNama)) {
                return;
            }
            $payload = [
                'judul'             => $judul,
                'pesan'             => $pesan,
                'jadwal_id'         => (int)$jadwal->id,
                'grup'              => $jadwal->grup,
                'is_frontliner'     => $isFl,
                'kategori'          => $kategoriLabel,
                'nama_asal'         => $jadwal->nama,
                'pengganti_nama'    => $penggantiNama,
                'pengganti_niplama' => $resolvedNip,
                'tanggal'           => $tglLabel,
                'sesi'              => $sesiLabel,
                'url'               => '/dashboard#petugas-bertugas-hari-ini',
            ];
            $recObj = $usersById->get($uid) ?: $fallbackRecipient;
            if (self::insertNotificationRow($recObj, $uid, $type, $payload, $legacyTipe)) {
                $sent++;
            }
        };

        // 1. Notifikasi khusus untuk petugas pengganti yang dipilih
        if ($penggantiResolved) {
            $pushNotif(
                (int)$penggantiResolved->id,
                'App\Notifications\PstPenggantiAssignedNotification',
                "Penugasan Pengganti {$kategoriLabel}",
                "Anda ditunjuk menggantikan {$jadwal->nama} sebagai {$kategoriLabel} pada {$tglLabel} ({$sesiLabel}). Nama Anda kini tampil di {$dashboardLabel}.",
                $penggantiResolved
            );
        } elseif ($resolvedNip !== '') {
            // Fallback akun SSO murni yang belum ada di tabel users (ID deterministik sama dengan SsoController::buildUserFromSession)
            $ssoFallbackUid = abs(crc32($resolvedNip)) % 2000000000;
            $virtualRecipient = new User();
            $virtualRecipient->id = $ssoFallbackUid;
            $virtualRecipient->niplama = $resolvedNip;
            $virtualRecipient->nama_lengkap = $penggantiNama;
            $pushNotif(
                $ssoFallbackUid,
                'App\Notifications\PstPenggantiAssignedNotification',
                "Penugasan Pengganti {$kategoriLabel}",
                "Anda ditunjuk menggantikan {$jadwal->nama} sebagai {$kategoriLabel} pada {$tglLabel} ({$sesiLabel}). Nama Anda kini tampil di {$dashboardLabel}.",
                $virtualRecipient
            );
        }

        // 2. Notifikasi konfirmasi untuk petugas asal yang digantikan
        if ($asalResolved) {
            $pushNotif(
                (int)$asalResolved->id,
                'App\Notifications\PstPenggantiConfirmedNotification',
                "Jadwal {$kategoriLabel} Anda Digantikan",
                "Jadwal {$kategoriLabel} Anda pada {$tglLabel} ({$sesiLabel}) telah resmi digantikan oleh {$penggantiNama}.",
                $asalResolved
            );
        }

        // 3. Notifikasi informasi rekan se-kategori hanya jika $notifyPeers = true
        if ($notifyPeers) {
            $peerIds = self::collectPeerPstUserIds($isFl, $allUsers);
            foreach ($peerIds as $peerUid) {
                $pushNotif(
                    (int)$peerUid,
                    'App\Notifications\PstPenggantiInfoNotification',
                    "Info Pergantian {$kategoriLabel}",
                    "{$jadwal->nama} berhalangan pada {$tglLabel} ({$sesiLabel}) dan telah digantikan oleh {$penggantiNama}."
                );
            }
        }

        return $sent;
    }

    /**
     * Sinkronisasi otomatis (idempoten, anti-duplikat) untuk jadwal PST hari ini s.d. 14 hari ke depan
     * yang berstatus Diganti / Berhalangan / Izin / Cuti / Sakit / Tugas Luar.
     * Menjamin jadwal yang sudah terlanjur diganti sebelum update patch tetap mengirim notifikasi
     * ke petugas asal, petugas pengganti, dan rekan se-kategori tepat 1 kali.
     */
    public static function syncReplacementNotificationsForActiveSchedules(): int
    {
        if (!Schema::hasTable('jadwal_layanans') || !Schema::hasTable('notifications') || !Schema::hasTable('users')) {
            return 0;
        }

        $today = Carbon::today('Asia/Makassar')->toDateString();
        $until = Carbon::today('Asia/Makassar')->addDays(14)->toDateString();

        $rows = JadwalLayanan::where('grup', 'pst')
            ->whereBetween('tanggal', [$today, $until])
            ->where(function ($q) {
                $q->whereNotNull('pengganti_nama')
                  ->where('pengganti_nama', '!=', '')
                  ->orWhereIn('status', ['Diganti', 'Digantikan', 'Berhalangan', 'Izin', 'Cuti', 'Sakit', 'Tugas Luar']);
            })
            ->get();

        $totalSent = 0;
        foreach ($rows as $row) {
            $penggantiNama = trim((string)($row->pengganti_nama ?? ''));
            if ($penggantiNama === '' && in_array($row->status, ['Diganti', 'Digantikan'], true) && !empty($row->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*([^(]+)/i', $row->keterangan, $mPeng)) {
                $penggantiNama = trim($mPeng[1]);
            }

            if ($penggantiNama !== '') {
                $totalSent += self::notifyPstReplacementAssigned($row, null, false, true);
            } elseif (!empty($row->klaim_dibuka) && in_array($row->status, ['Berhalangan', 'Izin', 'Cuti', 'Sakit', 'Tugas Luar', 'Diganti'], true)) {
                $totalSent += self::notifyPstReplacementNeeded($row, $row->keterangan ?: $row->status, true);
            }
        }

        return $totalSent;
    }

    /**
     * Hitung index hari kerja dari epoch (Senin-Jumat saja) secara matematis cepat
     */
    public static function getWorkDayIndex(Carbon $date): int
    {
        $epoch = Carbon::create(2026, 1, 1)->startOfDay();
        $target = $date->copy()->startOfDay();
        if ($target->lt($epoch)) {
            return 0;
        }

        $days = $epoch->diffInDays($target);
        $fullWeeks = intdiv($days, 7);
        $extraDays = $days % 7;
        
        $workDays = $fullWeeks * 5;
        for ($i = 0; $i < $extraDays; $i++) {
            $dayOfWeek = $epoch->copy()->addDays($fullWeeks * 7 + $i)->dayOfWeek;
            if ($dayOfWeek !== Carbon::SATURDAY && $dayOfWeek !== Carbon::SUNDAY) {
                $workDays++;
            }
        }
        return $workDays;
    }

    /**
     * Dapatkan 8 petugas yang bertugas pada tanggal tertentu (4 Sesi 1, 4 Sesi 2)
     * Dijamin nama kemarin != hari ini != besok, dan sesi 1 != sesi 2
     * Setiap sesi dijamin memiliki 1 Frontliner resmi di Baris 1 dan 3 Petugas PST di Baris 2-4
     */
    public static function getRosterForDate(Carbon $date): array
    {
        $dateStr = $date->toDateString();

        // 1. Jika tanggal berada pada Jadwal Resmi PST (Desember 2026), gunakan tepat jadwal tersebut
        //    dengan Frontliner dari IPDS selalu di Baris 1 + 3 Petugas Layanan PST di Baris 2-4
        if (isset(self::OFFICIAL_PST_SCHEDULE[$dateStr])) {
            $masterByNip = [];
            foreach (self::PST_MASTER as $m) {
                $masterByNip[trim((string)$m['niplama'])] = (object) $m;
            }
            $buildSession = function (array $nips) use ($masterByNip): array {
                $list = [];
                foreach ($nips as $idx => $nip) {
                    $cleanNip = trim((string)$nip);
                    if (isset($masterByNip[$cleanNip])) {
                        $obj = clone $masterByNip[$cleanNip];
                        $obj->urutan = $idx + 1;
                        $list[] = $obj;
                    }
                }
                usort($list, function ($a, $b) {
                    $isFlA = self::isOfficialFrontliner($a->niplama ?? '', $a->nama ?? '');
                    $isFlB = self::isOfficialFrontliner($b->niplama ?? '', $b->nama ?? '');
                    if ($isFlA !== $isFlB) {
                        return $isFlA ? -1 : 1;
                    }
                    return ($a->urutan ?? 2) <=> ($b->urutan ?? 2);
                });
                return $list;
            };

            $sesi1 = $buildSession(self::OFFICIAL_PST_SCHEDULE[$dateStr][1] ?? []);
            $sesi2 = $buildSession(self::OFFICIAL_PST_SCHEDULE[$dateStr][2] ?? []);

            return [
                'sesi_1' => $sesi1,
                'sesi_2' => $sesi2,
                'all'    => array_merge($sesi1, $sesi2),
            ];
        }

        // 2. Desember 2026 di luar jadwal resmi (akhir pekan & libur Natal 24-25 Des): tidak ada jadwal PST
        if ($date->year === 2026 && $date->month === 12) {
            return ['sesi_1' => [], 'sesi_2' => [], 'all' => []];
        }

        // Bagi master menjadi kelompok 1 s.d 13
        $groups = [];
        for ($k = 1; $k <= 13; $k++) {
            $groups[$k] = [];
        }

        foreach (self::PST_MASTER as $m) {
            $groups[$m['kelompok']][] = (object) $m;
        }

        // Rotasi 10 kelompok utama ber-Frontliner (Kelompok 1-10)
        $totalGroups = 10;
        $workDayIndex = self::getWorkDayIndex($date);

        // Pilih 2 kelompok berbeda untuk hari ini
        $gIdx1 = (($workDayIndex * 2) % $totalGroups) + 1;
        $gIdx2 = (($workDayIndex * 2 + 1) % $totalGroups) + 1;
        if ($gIdx1 === $gIdx2) {
            $gIdx2 = ($gIdx2 % $totalGroups) + 1;
        }

        $session1Raw = $groups[$gIdx1] ?? [];
        $session2Raw = $groups[$gIdx2] ?? [];

        // Susun sesi 1: Frontliner di baris pertama, diikuti 3 Petugas PST
        usort($session1Raw, function($a, $b) {
            $isFlA = self::isOfficialFrontliner($a->niplama ?? '', $a->nama ?? '');
            $isFlB = self::isOfficialFrontliner($b->niplama ?? '', $b->nama ?? '');
            if ($isFlA !== $isFlB) {
                return $isFlA ? -1 : 1;
            }
            return ($a->urutan ?? 2) <=> ($b->urutan ?? 2);
        });

        // Susun sesi 2: Frontliner di baris pertama, diikuti 3 Petugas PST
        usort($session2Raw, function($a, $b) {
            $isFlA = self::isOfficialFrontliner($a->niplama ?? '', $a->nama ?? '');
            $isFlB = self::isOfficialFrontliner($b->niplama ?? '', $b->nama ?? '');
            if ($isFlA !== $isFlB) {
                return $isFlA ? -1 : 1;
            }
            return ($a->urutan ?? 2) <=> ($b->urutan ?? 2);
        });

        // Ambil maksimal 4 petugas per sesi (1 Frontliner + 3 Petugas)
        $sesi1 = array_slice($session1Raw, 0, 4);
        $sesi2 = array_slice($session2Raw, 0, 4);

        return [
            'sesi_1' => $sesi1,
            'sesi_2' => $sesi2,
            'all'    => array_merge($sesi1, $sesi2),
        ];
    }

    /**
     * Sinkronkan jadwal_layanans PST untuk satu tanggal tertentu.
     * - Untuk tanggal jadwal resmi Desember 2026: otomatis mengganti baris 'sistem' lama yang tidak sesuai
     *   tanpa menimpa baris manual/upload atau baris yang sudah diberi pengganti/status khusus.
     */
    public static function syncDate(string $dateStr): void
    {
        if (!Schema::hasTable('jadwal_layanans')) {
            return;
        }

        try {
            $date = Carbon::parse($dateStr);
            if ($date->isWeekend()) {
                return;
            }

            $roster = self::getRosterForDate($date);
            $isOfficialDec2026 = ($date->year === 2026 && $date->month === 12);
            $existingRows = JadwalLayanan::where('grup', 'pst')->where('tanggal', $dateStr)->get();

            // Jika hari libur resmi Desember 2026 (24-25 Des), bersihkan baris sistem lama bila belum disentuh manual
            if (empty($roster['all'])) {
                if ($isOfficialDec2026 && $existingRows->isNotEmpty()) {
                    JadwalLayanan::where('grup', 'pst')
                        ->where('tanggal', $dateStr)
                        ->where('sumber', 'sistem')
                        ->whereIn('status', ['Belum Mengisi Absen', 'Bertugas', 'Terjadwal'])
                        ->where(function ($q) {
                            $q->whereNull('pengganti_nama')->orWhere('pengganti_nama', '');
                        })
                        ->delete();
                }
                return;
            }

            // Jika bukan jadwal resmi Des 2026 dan sudah lengkap (>= 8), tidak perlu insert ulang
            if (!$isOfficialDec2026 && $existingRows->count() >= 8) {
                return;
            }

            // Untuk Des 2026: cek apakah baris 'sistem' lama masih memakai rotasi lama (tidak cocok jadwal resmi)
            if ($isOfficialDec2026 && $existingRows->isNotEmpty()) {
                $expectedPairs = [];
                foreach ([1 => $roster['sesi_1'], 2 => $roster['sesi_2']] as $sNum => $list) {
                    foreach ($list as $p) {
                        $expectedPairs[$sNum . ':' . trim((string)$p->niplama)] = true;
                    }
                }
                $hasMismatch = false;
                $matchedExpected = 0;
                foreach ($existingRows as $r) {
                    $k = ((int)($r->sesi ?: 1)) . ':' . trim((string)($r->niplama ?? ''));
                    if (isset($expectedPairs[$k])) {
                        $matchedExpected++;
                    } elseif ($r->sumber === 'sistem' && empty($r->pengganti_nama) && in_array($r->status, ['Belum Mengisi Absen', 'Bertugas', 'Terjadwal'], true)) {
                        $hasMismatch = true;
                    }
                }
                if (!$hasMismatch && $existingRows->count() >= 8 && $matchedExpected >= 8) {
                    return;
                }
                if ($hasMismatch) {
                    JadwalLayanan::where('grup', 'pst')
                        ->where('tanggal', $dateStr)
                        ->where('sumber', 'sistem')
                        ->whereIn('status', ['Belum Mengisi Absen', 'Bertugas', 'Terjadwal'])
                        ->where(function ($q) {
                            $q->whereNull('pengganti_nama')->orWhere('pengganti_nama', '');
                        })
                        ->delete();
                    $existingRows = JadwalLayanan::where('grup', 'pst')->where('tanggal', $dateStr)->get();
                }
            }

            self::ensureDatabaseSeeded();

            $dbPetugas = [];
            if (Schema::hasTable('petugas_layanans')) {
                $dbPetugas = PetugasLayanan::where('grup', 'pst')->get()->keyBy('niplama');
            }

            $existingKeySet = [];
            foreach ($existingRows as $r) {
                $existingKeySet[((int)($r->sesi ?: 1)) . ':' . trim((string)($r->niplama ?? ''))] = true;
            }

            $toInsert = [];
            $now = now();
            $s1End = $date->isFriday() ? '11:30:00' : '12:00:00';

            foreach ($roster['sesi_1'] as $p) {
                if (isset($existingKeySet['1:' . trim((string)$p->niplama)])) {
                    continue;
                }
                $dbP = $dbPetugas[$p->niplama] ?? null;
                $isFrontliner = self::isOfficialFrontliner($p->niplama, $p->nama);
                $toInsert[] = [
                    'grup'        => 'pst',
                    'tanggal'     => $dateStr,
                    'sesi'        => 1,
                    'jam_mulai'   => '08:00:00',
                    'jam_selesai' => $s1End,
                    'user_id'     => $dbP ? $dbP->user_id : null,
                    'niplama'     => $p->niplama,
                    'nama'        => $p->nama,
                    'status'      => 'Belum Mengisi Absen',
                    'sumber'      => 'sistem',
                    'keterangan'  => $isFrontliner ? 'Frontliner PST (IPDS) Sesi 1' : 'Petugas Pelayanan PST Sesi 1',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }

            foreach ($roster['sesi_2'] as $p) {
                if (isset($existingKeySet['2:' . trim((string)$p->niplama)])) {
                    continue;
                }
                $dbP = $dbPetugas[$p->niplama] ?? null;
                $isFrontliner = self::isOfficialFrontliner($p->niplama, $p->nama);
                $toInsert[] = [
                    'grup'        => 'pst',
                    'tanggal'     => $dateStr,
                    'sesi'        => 2,
                    'jam_mulai'   => '13:00:00',
                    'jam_selesai' => '15:30:00',
                    'user_id'     => $dbP ? $dbP->user_id : null,
                    'niplama'     => $p->niplama,
                    'nama'        => $p->nama,
                    'status'      => 'Belum Mengisi Absen',
                    'sumber'      => 'sistem',
                    'keterangan'  => $isFrontliner ? 'Frontliner PST (IPDS) Sesi 2' : 'Petugas Pelayanan PST Sesi 2',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }

            if (!empty($toInsert)) {
                DB::table('jadwal_layanans')->insert($toInsert);
            }
        } catch (\Throwable $e) {
            \Log::error('PstRotationHelper::syncDate error: ' . $e->getMessage());
        }
    }

    /**
     * Sinkronkan otomatis jadwal seluruh hari kerja dalam 1 bulan penuh secara BATCH (cepat & aman)
     */
    public static function syncMonth(int $tahun, int $bulan): int
    {
        if (!Schema::hasTable('jadwal_layanans')) {
            return 0;
        }

        $cacheKey = "pst_sync_month_v2_{$tahun}_{$bulan}";
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return 0;
        }

        try {
            $isOfficialDec2026 = ($tahun === 2026 && $bulan === 12);

            // Untuk bulan selain Des 2026, cek cepat apakah bulan ini sudah terisi jadwal (minimal 50 entri)
            if (!$isOfficialDec2026) {
                $existingCount = JadwalLayanan::where('grup', 'pst')
                    ->whereYear('tanggal', $tahun)
                    ->whereMonth('tanggal', $bulan)
                    ->count();

                if ($existingCount >= 50) {
                    \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addDays(7));
                    return 0;
                }
            }

            self::ensureDatabaseSeeded();

            // Untuk Desember 2026 (jadwal resmi Excel): sinkronkan per hari agar jadwal lama 'sistem' bersih tertimpa
            if ($isOfficialDec2026) {
                $start = Carbon::create($tahun, $bulan, 1);
                $daysInMonth = $start->daysInMonth;
                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $d = Carbon::create($tahun, $bulan, $day);
                    if (!$d->isWeekend()) {
                        self::syncDate($d->toDateString());
                    }
                }
                \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addHours(6));
                return JadwalLayanan::where('grup', 'pst')
                    ->whereYear('tanggal', $tahun)
                    ->whereMonth('tanggal', $bulan)
                    ->count();
            }

            // Cek tanggal mana saja yang sudah ada jadwal di bulan ini (hanya 1 query ringkas!)
            $existingDates = JadwalLayanan::where('grup', 'pst')
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->select('tanggal', DB::raw('count(*) as total'))
                ->groupBy('tanggal')
                ->pluck('total', 'tanggal')
                ->toArray();

            $start = Carbon::create($tahun, $bulan, 1);
            $daysInMonth = $start->daysInMonth;

            // Siapkan mapping DB petugas sekali saja
            $dbPetugas = [];
            if (Schema::hasTable('petugas_layanans')) {
                $dbPetugas = PetugasLayanan::where('grup', 'pst')->get()->keyBy('niplama');
            }

            $toInsert = [];
            $now = now();

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $d = Carbon::create($tahun, $bulan, $day);
                if ($d->isWeekend()) {
                    continue;
                }

                $dateStr = $d->toDateString();
                $count = $existingDates[$dateStr] ?? ($existingDates[$d->format('Y-m-d')] ?? 0);
                if ($count >= 8) {
                    continue; // Hari ini sudah lengkap, tidak perlu insert ulang
                }

                $roster = self::getRosterForDate($d);

                foreach ($roster['sesi_1'] as $p) {
                    $dbP = $dbPetugas[$p->niplama] ?? null;
                    $isFrontliner = self::isOfficialFrontliner($p->niplama, $p->nama);
                    $toInsert[] = [
                        'grup'        => 'pst',
                        'tanggal'     => $dateStr,
                        'sesi'        => 1,
                        'jam_mulai'   => '08:00:00',
                        'jam_selesai' => '11:30:00',
                        'user_id'     => $dbP ? $dbP->user_id : null,
                        'niplama'     => $p->niplama,
                        'nama'        => $p->nama,
                        'status'      => 'Belum Mengisi Absen',
                        'sumber'      => 'sistem',
                        'keterangan'  => $isFrontliner ? 'Frontliner PST Sesi 1' : 'Petugas Pelayanan PST Sesi 1',
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];
                }

                foreach ($roster['sesi_2'] as $p) {
                    $dbP = $dbPetugas[$p->niplama] ?? null;
                    $isFrontliner = self::isOfficialFrontliner($p->niplama, $p->nama);
                    $toInsert[] = [
                        'grup'        => 'pst',
                        'tanggal'     => $dateStr,
                        'sesi'        => 2,
                        'jam_mulai'   => '13:00:00',
                        'jam_selesai' => '15:30:00',
                        'user_id'     => $dbP ? $dbP->user_id : null,
                        'niplama'     => $p->niplama,
                        'nama'        => $p->nama,
                        'status'      => 'Belum Mengisi Absen',
                        'sumber'      => 'sistem',
                        'keterangan'  => $isFrontliner ? 'Frontliner PST Sesi 2' : 'Petugas Pelayanan PST Sesi 2',
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];
                }
            }

            // Masukkan batch sekaligus dalam 1 transaksi cepat
            if (!empty($toInsert)) {
                foreach (array_chunk($toInsert, 50) as $chunk) {
                    DB::table('jadwal_layanans')->insert($chunk);
                }
            }

            \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addHours(6));

            return count($toInsert);
        } catch (\Throwable $e) {
            \Log::error('PstRotationHelper::syncMonth error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Dapatkan daftar seluruh 53 petugas terpusat untuk tab "Petugas PST"
     */
    public static function getAll53Officers(): array
    {
        self::ensureDatabaseSeeded();

        $todayStr = Carbon::today()->toDateString();
        $todayRoster = self::getRosterForDate(Carbon::today());
        $todayNips = array_map(fn($p) => $p->niplama, $todayRoster['all']);

        $dbOfficers = [];
        if (Schema::hasTable('petugas_layanans')) {
            $dbOfficers = PetugasLayanan::where('grup', 'pst')->get()->keyBy('niplama');
        }

        $result = [];
        foreach (self::PST_MASTER as $m) {
            $dbO = $dbOfficers[$m['niplama']] ?? null;
            $isDutyToday = in_array($m['niplama'], $todayNips, true);
            $isFrontliner = self::isOfficialFrontliner($m['niplama'], $m['nama']);

            $result[] = (object) [
                'id'            => $dbO ? $dbO->id : ('m_' . $m['niplama']),
                'niplama'       => $m['niplama'],
                'nama'          => $m['nama'],
                'panggilan'     => $m['panggilan'],
                'image_path'    => $m['image_path'],
                'role'          => $isFrontliner ? 'frontliner' : 'petugas',
                'is_frontliner' => $isFrontliner,
                'kelompok'      => $m['kelompok'],
                'urutan'        => $isFrontliner ? 1 : ($m['urutan'] == 1 ? 2 : $m['urutan']),
                'is_aktif'      => $dbO ? $dbO->is_aktif : 1,
                'is_duty_today' => $isDutyToday,
                'today_session' => $isDutyToday ? (in_array($m['niplama'], array_map(fn($p) => $p->niplama, $todayRoster['sesi_1']), true) ? 'Sesi 1 (Pagi)' : 'Sesi 2 (Siang)') : null,
            ];
        }

        // Urutkan: kelompok ASC, Frontliner dulu (urutan ASC)
        usort($result, function($a, $b) {
            if ($a->kelompok !== $b->kelompok) {
                return $a->kelompok <=> $b->kelompok;
            }
            $isFlA = self::isOfficialFrontliner($a->niplama, $a->nama);
            $isFlB = self::isOfficialFrontliner($b->niplama, $b->nama);
            if ($isFlA !== $isFlB) {
                return $isFlA ? -1 : 1;
            }
            return $a->urutan <=> $b->urutan;
        });

        return $result;
    }

    /**
     * Dapatkan data jadwal & petugas PST lengkap untuk ditampilkan di Kelola Kegiatan (daftar_kegiatan & ketua_tim)
     */
    public static function getPstDutyDataForKegiatan($date = null): array
    {
        $targetDate = $date ? Carbon::parse($date) : Carbon::today('Asia/Makassar');
        $dateStr = $targetDate->toDateString();

        // 1. Sinkronisasi database
        self::ensureDatabaseSeeded();
        self::syncDate($dateStr);

        $dbOfficers = collect();
        if (Schema::hasTable('jadwal_layanans')) {
            try {
                $dbOfficers = JadwalLayanan::with(['user', 'pengganti'])
                    ->where('grup', 'pst')
                    ->where('tanggal', $dateStr)
                    ->orderBy('sesi')
                    ->get();
            } catch (\Throwable $e) {}
        }

        // 2. Fallback ke getRosterForDate jika DB kosong atau weekend
        if ($dbOfficers->isEmpty()) {
            $roster = self::getRosterForDate($targetDate);
            $mapped = [];
            foreach ($roster['sesi_1'] as $item) {
                $u = Schema::hasTable('users') ? User::where('niplama', $item->niplama)->first() : null;
                $isFl = self::isOfficialFrontliner($item->niplama, $item->nama);
                $mapped[] = (object) [
                    'id'               => null,
                    'grup'             => 'pst',
                    'tanggal'          => $dateStr,
                    'sesi'             => 1,
                    'jam_mulai'        => '08:00:00',
                    'jam_selesai'      => $targetDate->isFriday() ? '11:30:00' : '12:00:00',
                    'nama'             => $item->nama,
                    'niplama'          => $item->niplama,
                    'status'           => 'Belum Mengisi Absen',
                    'keterangan'       => $isFl ? 'Frontliner' : 'Petugas Layanan PST',
                    'role_label'       => $isFl ? 'Baris 1: Petugas Frontliner PST' : ($u->role_label ?? 'Statistisi Ahli Pertama'),
                    'user'             => $u,
                    'petugas_bertugas' => $u,
                    'is_frontliner'    => $isFl,
                ];
            }
            foreach ($roster['sesi_2'] as $item) {
                $u = Schema::hasTable('users') ? User::where('niplama', $item->niplama)->first() : null;
                $isFl = self::isOfficialFrontliner($item->niplama, $item->nama);
                $mapped[] = (object) [
                    'id'               => null,
                    'grup'             => 'pst',
                    'tanggal'          => $dateStr,
                    'sesi'             => 2,
                    'jam_mulai'        => '13:00:00',
                    'jam_selesai'      => '15:30:00',
                    'nama'             => $item->nama,
                    'niplama'          => $item->niplama,
                    'status'           => 'Belum Mengisi Absen',
                    'keterangan'       => $isFl ? 'Frontliner' : 'Petugas Layanan PST',
                    'role_label'       => $isFl ? 'Baris 1: Petugas Frontliner PST' : ($u->role_label ?? 'Statistisi Ahli Pertama'),
                    'user'             => $u,
                    'petugas_bertugas' => $u,
                    'is_frontliner'    => $isFl,
                ];
            }
            $dbOfficers = collect($mapped);
        } else {
            // Lengkapi atribut jika dari DB
            $dbOfficers = $dbOfficers->map(function($p) use ($targetDate) {
                $u = $p->user ?? (Schema::hasTable('users') ? User::where('niplama', $p->niplama)->first() : null);
                $isFl = self::isOfficialFrontliner($p->niplama, $p->nama);
                $p->is_frontliner = $isFl;
                if (!isset($p->role_label) || empty($p->role_label)) {
                    $p->role_label = $isFl ? 'Baris 1: Petugas Frontliner PST' : ($u->role_label ?? 'Statistisi Ahli Pertama');
                }
                if (!isset($p->petugas_bertugas)) {
                    $p->petugas_bertugas = $u;
                }
                $penggantiNama = $p->pengganti_nama ?? ($p->pengganti->nama_lengkap ?? null);
                if (empty($penggantiNama) && !empty($p->keterangan) && preg_match('/Digantikan(?:\s+oleh)?\s*[:\-]?\s*(.+)/i', $p->keterangan, $mPeng)) {
                    $penggantiNama = trim($mPeng[1]);
                }
                $p->pengganti_nama = $penggantiNama;
                return $p;
            });
        }

        // Sortir: Frontliner paling atas
        $sortFn = function($coll) {
            return $coll->sort(function($a, $b) {
                $nipA = $a->niplama ?? ($a->user->niplama ?? '');
                $namaA = $a->nama ?? ($a->user->nama_lengkap ?? '');
                $nipB = $b->niplama ?? ($b->user->niplama ?? '');
                $namaB = $b->nama ?? ($b->user->nama_lengkap ?? '');
                $isFlA = self::isOfficialFrontliner($nipA, $namaA);
                $isFlB = self::isOfficialFrontliner($nipB, $namaB);
                if ($isFlA !== $isFlB) {
                    return $isFlA ? -1 : 1;
                }
                return strcasecmp($namaA, $namaB);
            })->values();
        };

        $sesi1 = $sortFn($dbOfficers->filter(fn($p) => ($p->sesi ?? 1) == 1));
        $sesi2 = $sortFn($dbOfficers->filter(fn($p) => ($p->sesi ?? 1) == 2));

        // 3. Ambil riwayat jadwal PST dari DB jika ada
        $history = collect();
        if (Schema::hasTable('jadwal_layanans')) {
            try {
                $history = JadwalLayanan::with(['user', 'pengganti'])
                    ->where('grup', 'pst')
                    ->orderBy('tanggal', 'desc')
                    ->take(60)
                    ->get()
                    ->groupBy(function($item) {
                        return $item->tanggal ? Carbon::parse($item->tanggal)->toDateString() : '';
                    });
            } catch (\Throwable $e) {}
        }

        return [
            'tanggal'          => $dateStr,
            'pstHariIni'       => $dbOfficers,
            'pstSesi1'         => $sesi1,
            'pstSesi2'         => $sesi2,
            'pstJadwalHistory' => $history,
            'totalPetugas'     => $dbOfficers->count(),
        ];
    }

    /**
     * Kirim notifikasi lonceng otomatis saat suatu Kegiatan atau Rapat dihapus
     * kepada seluruh pihak terkait (PJ/Ketua Tim, Pemimpin, Peserta, Notulis,
     * Tim Dokumentasi, pembuat, dan pelaku penghapusan).
     */
    public static function notifyTaskDeleted($task, ?User $actor = null): int
    {
        if (!$task || !Schema::hasTable('notifications') || !Schema::hasTable('users')) {
            return 0;
        }

        try {
            $allUsers = User::all();
            $usersById = $allUsers->keyBy('id');
            $recipientIds = [];

            $collectRaw = function ($raw) use (&$recipientIds, $allUsers): void {
                if (empty($raw)) {
                    return;
                }
                if (is_array($raw)) {
                    $items = $raw;
                } else {
                    $str = trim((string) $raw);
                    $decoded = json_decode($str, true);
                    if (is_array($decoded)) {
                        $items = $decoded;
                    } else {
                        $items = preg_split('/\s*[;\n\r]\s*|\s*,\s*(?=[A-Z0-9])/u', $str) ?: [$str];
                    }
                }
                foreach ($items as $token) {
                    if (is_array($token)) {
                        foreach ($token as $subVal) {
                            $u = User::findByIdentifier(is_scalar($subVal) ? (string) $subVal : null, $allUsers);
                            if ($u) {
                                $recipientIds[] = (int) $u->id;
                            }
                        }
                        continue;
                    }
                    $tok = trim((string) $token);
                    if ($tok === '') {
                        continue;
                    }
                    $u = User::findByIdentifier($tok, $allUsers);
                    if ($u) {
                        $recipientIds[] = (int) $u->id;
                    }
                }
            };

            // 1. PJ / Ketua Tim, Pemimpin, Notulis, Tim Dokumentasi, Pembuat
            $collectRaw($task->penanggung_jawab ?? null);
            $collectRaw($task->pemimpin ?? null);
            $collectRaw($task->notulis ?? null);
            $collectRaw($task->tim_dokumentasi ?? null);
            $collectRaw($task->dibuat_oleh ?? null);
            $collectRaw($task->owners ?? null);

            if (!empty($task->id_user) && is_numeric($task->id_user)) {
                $recipientIds[] = (int) $task->id_user;
            }
            if (!empty($task->created_by) && is_numeric($task->created_by)) {
                $recipientIds[] = (int) $task->created_by;
            }
            if ($actor && !empty($actor->id)) {
                $recipientIds[] = (int) $actor->id;
            }

            // 2. Peserta dari tabel penugasans
            if (!empty($task->id) && Schema::hasTable('penugasans')) {
                $penugasans = DB::table('penugasans')
                    ->where('id_kegiatan', $task->id)
                    ->get(['niplama', 'peserta']);
                foreach ($penugasans as $pr) {
                    $u = !empty($pr->niplama) ? User::findByIdentifier($pr->niplama, $allUsers) : null;
                    if (!$u && !empty($pr->peserta)) {
                        $u = User::findByIdentifier($pr->peserta, $allUsers);
                    }
                    if ($u) {
                        $recipientIds[] = (int) $u->id;
                    }
                }
            }

            // 3. PJ & anggota sub kegiatan di bawah task ini
            if (!empty($task->id) && Schema::hasTable('sub_kegiatans')) {
                $subs = DB::table('sub_kegiatans')
                    ->where('task_id', $task->id)
                    ->get(['pj', 'anggota']);
                foreach ($subs as $sub) {
                    $collectRaw($sub->pj ?? null);
                    $collectRaw($sub->anggota ?? null);
                }
            }

            $recipientIds = array_values(array_unique(array_filter($recipientIds, fn ($id) => (int) $id > 0)));
            if (empty($recipientIds)) {
                return 0;
            }

            $isRapat = strtolower(trim((string) ($task->jenis ?? ''))) === 'rapat';
            $jenisLabel = $isRapat ? 'Rapat' : 'Kegiatan';
            $namaAgenda = trim((string) ($task->text ?: ($task->agenda ?: 'Tanpa Judul')));
            $tglLabel = !empty($task->start_date)
                ? Carbon::parse($task->start_date)->translatedFormat('d M Y')
                : '-';
            $actorName = $actor
                ? ($actor->nama_lengkap ?: ($actor->username ?: 'Pegawai'))
                : 'Sistem';
            $targetUrl = $isRapat ? '/rapat' : '/daftar_kegiatan';

            $sent = 0;
            foreach ($recipientIds as $uid) {
                $recUser = $usersById->get((int) $uid);
                $ok = self::insertNotificationRow(
                    $recUser,
                    (int) $uid,
                    'App\\Notifications\\KegiatanDihapusNotification',
                    [
                        'judul'   => "{$jenisLabel} Dihapus: {$namaAgenda}",
                        'pesan'   => "{$jenisLabel} \"{$namaAgenda}\" (jadwal {$tglLabel}) telah dihapus oleh {$actorName}.",
                        'url'     => $targetUrl,
                        'type'    => $isRapat ? 'rapat_dihapus' : 'kegiatan_dihapus',
                        'task_id' => (int) ($task->id ?? 0),
                    ],
                    $isRapat ? 'rapat_dihapus' : 'kegiatan_dihapus'
                );
                if ($ok) {
                    $sent++;
                }
            }

            return $sent;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Kirim notifikasi lonceng otomatis saat Sub Kegiatan dihapus.
     */
    public static function notifySubKegiatanDeleted($sub, $parentTask = null, ?User $actor = null): int
    {
        if (!$sub || !Schema::hasTable('notifications') || !Schema::hasTable('users')) {
            return 0;
        }

        try {
            $allUsers = User::all();
            $usersById = $allUsers->keyBy('id');
            $recipientIds = [];

            $collectRaw = function ($raw) use (&$recipientIds, $allUsers): void {
                if (empty($raw)) {
                    return;
                }
                if (is_array($raw)) {
                    $items = $raw;
                } else {
                    $decoded = json_decode((string) $raw, true);
                    $items = is_array($decoded) ? $decoded : [(string) $raw];
                }
                foreach ($items as $tok) {
                    if (!is_scalar($tok)) {
                        continue;
                    }
                    $u = User::findByIdentifier(trim((string) $tok), $allUsers);
                    if ($u) {
                        $recipientIds[] = (int) $u->id;
                    }
                }
            };

            $collectRaw($sub->pj ?? null);
            $collectRaw($sub->anggota ?? null);
            if ($parentTask) {
                $collectRaw($parentTask->penanggung_jawab ?? null);
            }
            if ($actor && !empty($actor->id)) {
                $recipientIds[] = (int) $actor->id;
            }

            $recipientIds = array_values(array_unique(array_filter($recipientIds, fn ($id) => (int) $id > 0)));
            if (empty($recipientIds)) {
                return 0;
            }

            $namaSub = trim((string) ($sub->nama_sub ?? 'Sub Kegiatan'));
            $indukText = $parentTask ? trim((string) ($parentTask->text ?: ($parentTask->agenda ?: ''))) : '';
            $actorName = $actor
                ? ($actor->nama_lengkap ?: ($actor->username ?: 'Pegawai'))
                : 'Sistem';
            $indukSuffix = $indukText !== '' ? " pada kegiatan \"{$indukText}\"" : '';

            $sent = 0;
            foreach ($recipientIds as $uid) {
                $recUser = $usersById->get((int) $uid);
                $ok = self::insertNotificationRow(
                    $recUser,
                    (int) $uid,
                    'App\\Notifications\\KegiatanDihapusNotification',
                    [
                        'judul' => "Sub Kegiatan Dihapus: {$namaSub}",
                        'pesan' => "Sub kegiatan \"{$namaSub}\"{$indukSuffix} telah dihapus oleh {$actorName}.",
                        'url'   => '/sub-kegiatan',
                        'type'  => 'sub_kegiatan_dihapus',
                    ],
                    'sub_kegiatan_dihapus'
                );
                if ($ok) {
                    $sent++;
                }
            }

            return $sent;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Cek apakah seorang pegawai sedang aktif bertugas sebagai Petugas PST hari ini
     * (baik sebagai petugas utama yang belum digantikan, maupun sebagai pengganti aktif).
     * Mengembalikan model JadwalLayanan jika bertugas, atau null jika tidak bertugas.
     */
    public static function findUserPstDutyToday(?User $user, ?string $dateStr = null): ?JadwalLayanan
    {
        if (!$user || !Schema::hasTable('jadwal_layanans')) {
            return null;
        }

        $today = $dateStr ?: Carbon::today('Asia/Makassar')->toDateString();
        self::syncDate($today);

        $rows = JadwalLayanan::where('grup', 'pst')
            ->where('tanggal', $today)
            ->orderBy('sesi', 'asc')
            ->get();

        foreach ($rows as $row) {
            $hasReplacement = !empty($row->pengganti_nama);
            if ($hasReplacement) {
                if (!empty($row->pengganti_user_id) && (int) $row->pengganti_user_id === (int) $user->id) {
                    return $row;
                }
                if (method_exists($user, 'matchesPersonIdentifier') && $user->matchesPersonIdentifier($row->pengganti_nama)) {
                    return $row;
                }
                continue;
            }

            if (!empty($row->user_id) && (int) $row->user_id === (int) $user->id) {
                return $row;
            }
            if (!empty($row->niplama) && !empty($user->niplama) && trim((string) $row->niplama) === trim((string) $user->niplama)) {
                return $row;
            }
            if (method_exists($user, 'matchesPersonIdentifier') && $user->matchesPersonIdentifier($row->nama ?? '')) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Cek apakah user boleh melihat halaman & tombol QR Code Kehadiran PST:
     * 1) Petugas PST yang sedang bertugas hari ini (utama atau pengganti aktif)
     * 2) Super Admin, Kepala BPS, atau Pegawai Ahli Madya (untuk pemantauan & cetak QR)
     */
    public static function canViewPstQrPage(?User $user, ?string $dateStr = null): bool
    {
        if (!$user) {
            return false;
        }
        if (class_exists(SimpatiRoles::class) && SimpatiRoles::isSuperAdmin($user)) {
            return true;
        }
        if ((method_exists($user, 'isKepalaBps') && $user->isKepalaBps())
            || (method_exists($user, 'isPegawaiMadya') && $user->isPegawaiMadya())) {
            return true;
        }
        return self::findUserPstDutyToday($user, $dateStr) !== null;
    }

    /**
     * Normalisasi label status tampilan petugas PST agar status awal yang belum scan QR
     * selalu tampil sebagai 'Belum Mengisi Absen'.
     */
    public static function normalizePstStatusLabel(?string $rawStatus): string
    {
        $st = trim((string) $rawStatus);
        $low = strtolower($st);
        if ($low === '' || in_array($low, ['bertugas', 'terjadwal', 'belum mengisi absen', 'belum absen', 'belum hadir'], true)) {
            return 'Belum Mengisi Absen';
        }
        if (in_array($low, ['hadir', 'selesai'], true)) {
            return 'Hadir';
        }
        if (in_array($low, ['tidak hadir', 'alpa'], true)) {
            return 'Tidak Hadir';
        }
        if (in_array($low, ['berhalangan', 'izin', 'cuti', 'sakit'], true)) {
            return 'Berhalangan';
        }
        if (in_array($low, ['keluar dinas', 'tugas luar'], true)) {
            return 'Keluar Dinas';
        }
        if (in_array($low, ['keluar pribadi'], true)) {
            return 'Keluar Pribadi';
        }
        return $st;
    }
}
