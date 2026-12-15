<?php

namespace App\Support;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Daftar resmi 101 Pegawai BPS Provinsi Sulawesi Tenggara (Satker 7400)
 * termasuk Bagian Umum & PPPK/Satpam. Digunakan untuk menyaring pegawai Kab/Kota,
 * pegawai purnatugas/mutasi, serta membersihkan Database Tim Kerja SIMPATI
 * tanpa menghilangkan data Petugas PST, PPID, Satpam, CS, maupun Role Admin.
 */
class OfficialProvinsiRoster
{
    public const SATKER_CODE = '7400';
    public const STAMP_VERSION = '20261214_v1';
    public const IPDS_MOVE_STAMP_VERSION = '20261215_v1';

    /** Nama grup dummy lama yang harus dihapus dari master_groups saat pembersihan. */
    public const DUMMY_GROUPS = [
        'Bagian Umum & Keuangan',
        'Integrasi Pengolahan dan Diseminasi Statistik (IPDS)',
        'Neraca Wilayah dan Analisis Statistik (Nerwilis)',
    ];

    protected static bool $syncedThisRequest = false;

    /** 101 Pegawai Resmi BPS Provinsi Sulawesi Tenggara (7400). */
    public const EMPLOYEES = [
        ['niplama' => '340013332', 'nipbaru' => '197004161992111001', 'nama' => 'Hadi Susanto, MA', 'jabatan' => 'Kepala BPS Provinsi Sulawesi Tenggara', 'unit' => 'Provinsi'],
        ['niplama' => '340065663', 'nipbaru' => '199609072025212045', 'nama' => 'Siti Nurrahmawati A., S.E.', 'jabatan' => '', 'unit' => 'Provinsi'],
        ['niplama' => '340064240', 'nipbaru' => '198806022025211058', 'nama' => 'Ardin Jani, S.Si.', 'jabatan' => '', 'unit' => 'Provinsi'],
        ['niplama' => '340064231', 'nipbaru' => '199102062025211041', 'nama' => 'Arby, S.T.', 'jabatan' => '', 'unit' => 'Provinsi'],
        ['niplama' => '340016171', 'nipbaru' => '197907092000121002', 'nama' => 'Fatchur Rochman, S.ST, ME', 'jabatan' => 'Pranata Komputer Ahli Madya', 'unit' => 'Provinsi'],
        ['niplama' => '340016230', 'nipbaru' => '197906212000122002', 'nama' => 'Harningsih, S.ST', 'jabatan' => 'Statistisi Ahli Madya', 'unit' => 'Provinsi'],
        ['niplama' => '340017377', 'nipbaru' => '198206182004122001', 'nama' => 'Nike Roso Wulandari, SST, M.E', 'jabatan' => 'Statistisi Ahli Madya', 'unit' => 'Provinsi'],
        ['niplama' => '340019243', 'nipbaru' => '198312152007011010', 'nama' => 'Muh. Mulyadi, SST, ME', 'jabatan' => 'Statistisi Ahli Madya', 'unit' => 'Provinsi'],
        ['niplama' => '340051120', 'nipbaru' => '198309112009022007', 'nama' => 'Erra Septy Vibriane, S.Si, ME', 'jabatan' => 'Statistisi Ahli Madya', 'unit' => 'Provinsi'],
        ['niplama' => '340014213', 'nipbaru' => '197210201994011001', 'nama' => 'Mani Daud, SE, M.Si', 'jabatan' => 'Statistisi Penyelia', 'unit' => 'Provinsi'],
        ['niplama' => '340017046', 'nipbaru' => '197809242003122003', 'nama' => 'Burit Retnowati, SST', 'jabatan' => 'Statistisi Ahli Madya', 'unit' => 'Provinsi'],
        ['niplama' => '340019246', 'nipbaru' => '198402122007012006', 'nama' => 'Rizkiani, SST', 'jabatan' => 'Statistisi Ahli Madya', 'unit' => 'Provinsi'],
        ['niplama' => '340019247', 'nipbaru' => '198406042007011006', 'nama' => 'Azwar Surahman, SST., MA', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340057141', 'nipbaru' => '199203162014121001', 'nama' => 'Muhammad Arifiansyah Ayub, SST, M.Sc.', 'jabatan' => 'Pranata Komputer Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056900', 'nipbaru' => '199012162014102001', 'nama' => 'Suci Safitriani, SST', 'jabatan' => 'Pranata Komputer Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056847', 'nipbaru' => '198911202014101001', 'nama' => 'Jaka Pratama, SST, M.Stat.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056478', 'nipbaru' => '199007262013112001', 'nama' => 'Vianey Weda Rahesti, SST, M.E.K.K.', 'jabatan' => 'Pranata Komputer Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056305', 'nipbaru' => '198910142013111001', 'nama' => 'Hermawan, SST', 'jabatan' => 'Analis Anggaran Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056159', 'nipbaru' => '198510302012122002', 'nama' => 'Irma Suryani, S.Si', 'jabatan' => 'Arsiparis Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340055950', 'nipbaru' => '198806222012112001', 'nama' => 'Wa Ode Rahmina Sari, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340055840', 'nipbaru' => '198904302012112001', 'nama' => 'Miftahtul Khair Anwar, SST, M.E.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340055487', 'nipbaru' => '198703152011011008', 'nama' => 'Adiman Suriawan, SE, M.E.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340054412', 'nipbaru' => '198009242011011006', 'nama' => 'Ridwan Kun Satria, S.Si., M.Si.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340054309', 'nipbaru' => '198812192010122004', 'nama' => 'Zaima Nurrusydah, SST, M.Si.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340054307', 'nipbaru' => '198807062010122004', 'nama' => 'Dr. Wulan Isfah Jamil, SST, M.S.E', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340053923', 'nipbaru' => '198805132010031001', 'nama' => 'Parlindungan Siregar, S.Stat.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340053916', 'nipbaru' => '198801102010031001', 'nama' => 'Hendry Pramudia Putra, S.Stat.', 'jabatan' => 'Pranata Komputer Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340053226', 'nipbaru' => '198706192009122002', 'nama' => 'Titin Yuniarty, SST, M.Si.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340050193', 'nipbaru' => '198701032009022004', 'nama' => 'Nurlyah, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340050091', 'nipbaru' => '198601082009022004', 'nama' => 'Fatimatuz Zahro, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340016400', 'nipbaru' => '197501222001122001', 'nama' => 'Rachmatiah Rachman, S.E., M.Si', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340017760', 'nipbaru' => '198405192005022002', 'nama' => 'Wa Ode Vitria Astika Sari, S.Si, M.Ec.Dev', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340017375', 'nipbaru' => '198109162004122001', 'nama' => 'Sahunan Qola Jayati, SST, M.M', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340017751', 'nipbaru' => '198101122005022002', 'nama' => 'Maulida, S.P', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340017756', 'nipbaru' => '198003112005022001', 'nama' => 'Astutyningsih, SP', 'jabatan' => 'Pranata Komputer Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340058386', 'nipbaru' => '199505252018021002', 'nama' => 'Muhammad Rizal Karim, SST', 'jabatan' => 'Pranata Komputer Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340057916', 'nipbaru' => '199507192017011001', 'nama' => 'Muhammad Ahnan Prastito, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340057915', 'nipbaru' => '199410232017011001', 'nama' => 'Moh. Hardiansyah Mashar, SST', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340057636', 'nipbaru' => '199308222016022001', 'nama' => 'Wa Ode Hasmayuli, SST, M.Si.', 'jabatan' => 'Analis Anggaran Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340057562', 'nipbaru' => '199306202016022001', 'nama' => 'Ristama Ika Pretty Manurung, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056946', 'nipbaru' => '199009022014102001', 'nama' => 'Dyah Ayu Ratna Nurmalinda, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056827', 'nipbaru' => '199110142014102001', 'nama' => 'Fani Dewi Astuti, SST, M.E.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056789', 'nipbaru' => '199006032014101001', 'nama' => 'Amrin Barata, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056681', 'nipbaru' => '199102152014101001', 'nama' => 'Muhammad Haris La Ode, SST, M.E.K.K.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340056221', 'nipbaru' => '199001162013112001', 'nama' => 'Arizka Selviana, SST', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340017755', 'nipbaru' => '198404222005022002', 'nama' => 'Farha Imamiah Gaffar, SE', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340055818', 'nipbaru' => '198807182012111001', 'nama' => 'Junedi, SST, M.Si.', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Provinsi'],
        ['niplama' => '340055407', 'nipbaru' => '198502132011012017', 'nama' => 'Uyun Racmawati, S.Psi', 'jabatan' => 'Analis SDM Aparatur Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340051326', 'nipbaru' => '198606132009021004', 'nama' => 'Slamet Riyadi, A.Md', 'jabatan' => 'Penata Laksana Barang Mahir', 'unit' => 'Provinsi'],
        ['niplama' => '340055499', 'nipbaru' => '198201052011011011', 'nama' => 'Komang Damike, A.Md', 'jabatan' => 'Statistisi Mahir', 'unit' => 'Provinsi'],
        ['niplama' => '340017759', 'nipbaru' => '198610262005022001', 'nama' => 'Irna Octaviana Latif, SE', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340017268', 'nipbaru' => '197312312003121012', 'nama' => 'La Emi, S.Pd., M.Si.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340060763', 'nipbaru' => '199904302022011003', 'nama' => 'Mochamad Wildan Maulana, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340060478', 'nipbaru' => '199908302022011004', 'nama' => 'Agriyandi Rizaldi, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340020263', 'nipbaru' => '198804102008012001', 'nama' => 'Herawati', 'jabatan' => 'Statistisi Mahir', 'unit' => 'Provinsi'],
        ['niplama' => '340058507', 'nipbaru' => '199511172018022001', 'nama' => 'Syifa Reihana, SST', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340058670', 'nipbaru' => '199612172019011001', 'nama' => 'Denny Rizky Firmansyah, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340058865', 'nipbaru' => '199612012019011001', 'nama' => 'Muhammad Syadrie, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340059507', 'nipbaru' => '199710052019122001', 'nama' => 'Erni Octaviani, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340059787', 'nipbaru' => '199704102019121002', 'nama' => 'Tino Aprilian, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340060106', 'nipbaru' => '199912262021042001', 'nama' => 'Firda Agil Al Rasyid, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340060193', 'nipbaru' => '199901222021042001', 'nama' => 'Maudy Fitri Liani, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340060221', 'nipbaru' => '199901292021041001', 'nama' => 'Muhammad Haidar Fikri Januar, S.Tr.Stat.', 'jabatan' => 'Pranata Komputer Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340063730', 'nipbaru' => '198909182025061002', 'nama' => 'Diase, S.H.', 'jabatan' => 'Penyuluh Hukum Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340062017', 'nipbaru' => '199902112023021002', 'nama' => 'Rian Alfa Nurfalah, S.Tr.Stat.', 'jabatan' => 'Pranata Komputer Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340063790', 'nipbaru' => '199701072025061004', 'nama' => 'Harlianto Tumanggor, S.S.', 'jabatan' => 'Pranata Humas Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340018482', 'nipbaru' => '198705112006041003', 'nama' => 'Mulawarman, S.Tr.Stat.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340053150', 'nipbaru' => '198406022009111001', 'nama' => 'Rahmadan Salehani, S. Ak.', 'jabatan' => 'Statistisi Ahli Pertama', 'unit' => 'Provinsi'],
        ['niplama' => '340063892', 'nipbaru' => '199611222025062004', 'nama' => 'Nur Syamsidar, A.Md.Kom.', 'jabatan' => 'Pranata SDM Aparatur Terampil', 'unit' => 'Provinsi'],
        ['niplama' => '340012427', 'nipbaru' => '197001271990021002', 'nama' => 'Manggoa Joni', 'jabatan' => 'Staf', 'unit' => 'Provinsi'],
        ['niplama' => '340066522', 'nipbaru' => '200205052026032001', 'nama' => 'Sri Nurmala Ningsih, S.Tr.Stat.', 'jabatan' => 'Staf', 'unit' => 'Provinsi'],
        ['niplama' => '340020529', 'nipbaru' => '198105212007101002', 'nama' => 'Khaidir', 'jabatan' => 'Staf', 'unit' => 'Provinsi'],
        ['niplama' => '340015427', 'nipbaru' => '197512071997031003', 'nama' => 'Andi Kurniawan, SST., M.Si', 'jabatan' => 'Kepala Bagian Umum', 'unit' => 'Bagian Umum'],
        ['niplama' => '340013322', 'nipbaru' => '196912311992101001', 'nama' => 'Darul, S.I.Kom', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340019013', 'nipbaru' => '197012042006041010', 'nama' => 'Predi Siampa', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340064799', 'nipbaru' => '198007132025211028', 'nama' => 'Ifan Anshari, A.Md.', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340064008', 'nipbaru' => '199004122025211062', 'nama' => 'Abdul Djalil', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340064806', 'nipbaru' => '200101262025211012', 'nama' => 'Iksan Djuku', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340065223', 'nipbaru' => '200109262025211005', 'nama' => 'Muhammad Yusril', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340065657', 'nipbaru' => '199701102025211034', 'nama' => 'Sirnan Setiawan', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340065822', 'nipbaru' => '199212072025211040', 'nama' => 'Tamzir', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340065093', 'nipbaru' => '197002122025211012', 'nama' => 'Mat Asdi', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340065395', 'nipbaru' => '199010092025211049', 'nama' => 'Putu Suweda', 'jabatan' => '', 'unit' => 'Bagian Umum'],
        ['niplama' => '340015653', 'nipbaru' => '197603221998032001', 'nama' => 'St. Rasnani Manafi, A.Md., SE., M.Si', 'jabatan' => 'Analis Pengelolaan Keuangan APBN Ahli Madya', 'unit' => 'Bagian Umum'],
        ['niplama' => '340015652', 'nipbaru' => '197407051998031003', 'nama' => 'Raimon Mahmudin Darma Sakti, SE', 'jabatan' => 'Pengelola Pengadaan Barang dan Jasa Ahli Muda', 'unit' => 'Bagian Umum'],
        ['niplama' => '340055501', 'nipbaru' => '198305182011012007', 'nama' => 'Muliani Kadir, S.Si, MM', 'jabatan' => 'Analis Pengelolaan Keuangan APBN Ahli Muda', 'unit' => 'Bagian Umum'],
        ['niplama' => '340055500', 'nipbaru' => '198709052011011008', 'nama' => 'La Ode Haerul Saleh Wahid, S.H', 'jabatan' => 'Analis SDM Aparatur Ahli Muda', 'unit' => 'Bagian Umum'],
        ['niplama' => '340055494', 'nipbaru' => '198309182011012010', 'nama' => 'Fitharia Susiyanti, SE', 'jabatan' => 'Arsiparis Ahli Pertama', 'unit' => 'Bagian Umum'],
        ['niplama' => '340055490', 'nipbaru' => '198205112011011011', 'nama' => 'Ardiman Adami, S.Psi', 'jabatan' => 'Analis SDM Aparatur Ahli Muda', 'unit' => 'Bagian Umum'],
        ['niplama' => '340055492', 'nipbaru' => '198812052011011005', 'nama' => 'Eka Baktiar, M.M.', 'jabatan' => 'Pranata Keuangan APBN Penyelia', 'unit' => 'Bagian Umum'],
        ['niplama' => '340018479', 'nipbaru' => '198402092006042003', 'nama' => 'Diana Pratiwi Moningka, SE', 'jabatan' => 'Statistisi Ahli Muda', 'unit' => 'Bagian Umum'],
        ['niplama' => '340020416', 'nipbaru' => '198708102008012001', 'nama' => 'Asrafiah, SE', 'jabatan' => 'Analis SDM Aparatur Ahli Pertama', 'unit' => 'Bagian Umum'],
        ['niplama' => '340061380', 'nipbaru' => '199403052022031009', 'nama' => 'La Riko, S.Ak.', 'jabatan' => 'Pengelola Pengadaan Barang dan Jasa Ahli Pertama', 'unit' => 'Bagian Umum'],
        ['niplama' => '340055503', 'nipbaru' => '198905292011012012', 'nama' => 'Rezky Susanty Nurdin, S.Stat., M.E.', 'jabatan' => 'Analis Pengelolaan Keuangan APBN Ahli Pertama', 'unit' => 'Bagian Umum'],
        ['niplama' => '340065085', 'nipbaru' => '199109272025212058', 'nama' => 'Masdiana, S.Pd', 'jabatan' => 'Arsiparis Ahli Pertama', 'unit' => 'Bagian Umum'],
        ['niplama' => '340060440', 'nipbaru' => '200010222021041001', 'nama' => 'Ziko Mildulandy Rahim, A.Md.Stat', 'jabatan' => 'Statistisi Terampil', 'unit' => 'Bagian Umum'],
        ['niplama' => '340061100', 'nipbaru' => '199901162022012003', 'nama' => 'Lu`Luin Saabiqah, A.Md.Kb.N.', 'jabatan' => 'Pranata Keuangan APBN Terampil', 'unit' => 'Bagian Umum'],
        ['niplama' => '340061175', 'nipbaru' => '199608062022032013', 'nama' => 'Andi Jumaena, A.Md.Stat.', 'jabatan' => 'Statistisi Terampil', 'unit' => 'Bagian Umum'],
        ['niplama' => '340061538', 'nipbaru' => '199506292022032015', 'nama' => 'Siti Rohima, A.Md.Stat.', 'jabatan' => 'Statistisi Terampil', 'unit' => 'Bagian Umum'],
        ['niplama' => '340062815', 'nipbaru' => '199702052024212006', 'nama' => 'Emmanuella Caesarah Agatha Sumenge, A.Md.', 'jabatan' => 'Arsiparis Terampil', 'unit' => 'Bagian Umum'],
        ['niplama' => '340019879', 'nipbaru' => '197002052007011003', 'nama' => 'Yunus Samuel Tandi Bua', 'jabatan' => 'Staf', 'unit' => 'Bagian Umum'],
    ];

    /** Ambil daftar 101 NIP Lama resmi BPS Provinsi Sulawesi Tenggara. */
    public static function officialNips(): array
    {
        return array_column(self::EMPLOYEES, 'niplama');
    }

    /** Ambil daftar 101 NIP Baru resmi BPS Provinsi Sulawesi Tenggara. */
    public static function officialNipBarus(): array
    {
        return array_column(self::EMPLOYEES, 'nipbaru');
    }

    /** Cek cepat apakah NIP merupakan pegawai resmi Provinsi (7400). */
    public static function isOfficialProvinsiNip(?string $nip): bool
    {
        $clean = trim((string) $nip);
        if ($clean === '') {
            return false;
        }
        return in_array($clean, self::officialNips(), true) || in_array($clean, self::officialNipBarus(), true);
    }

    /**
     * Jalankan sinkronisasi roster resmi 101 pegawai Provinsi satu kali otomatis
     * pada akses pertama setelah patch dipasang (aman: tidak menimpa sync API SIMPATI berikutnya).
     */
    public static function ensureSynced(): void
    {
        if (self::$syncedThisRequest) {
            return;
        }
        self::$syncedThisRequest = true;

        try {
            $stamp = storage_path('app/provinsi_7400_roster_' . self::STAMP_VERSION . '.lock');
            if (!is_file($stamp) && Schema::hasTable('users') && Schema::hasTable('users_jabatan')) {
                self::syncOfficialRoster();
            }

            $ipdsStamp = storage_path('app/move_rian_suci_ipds_' . self::IPDS_MOVE_STAMP_VERSION . '.lock');
            if (!is_file($ipdsStamp) && Schema::hasTable('groups')) {
                self::syncRianSuciToIpds();
            }
        } catch (\Throwable $e) {
            // Abaikan bila DB belum siap saat boot/CLI
        }
    }

    /**
     * Pindahkan Rian Alfa Nurfalah (340062017) dan Suci Safitriani (340056900)
     * dari grup 'Bagian Umum' ke grup 'Fungsi IPDS'.
     */
    public static function syncRianSuciToIpds(): array
    {
        $summary = ['removed_bagian_umum' => 0, 'added_ipds' => 0];

        if (!Schema::hasTable('groups')) {
            return $summary;
        }

        $targetNips = ['340062017', '340056900'];
        $now = now();

        // Hapus Rian & Suci dari Bagian Umum
        $summary['removed_bagian_umum'] = DB::table('groups')
            ->whereIn('niplama', $targetNips)
            ->where('grup', 'Bagian Umum')
            ->delete();

        // Pastikan master_groups memiliki 'Fungsi IPDS'
        if (Schema::hasTable('master_groups')) {
            $existsMaster = DB::table('master_groups')->where('grup', 'Fungsi IPDS')->exists();
            if (!$existsMaster) {
                $mgCols = Schema::getColumnListing('master_groups');
                $mgIns = ['grup' => 'Fungsi IPDS'];
                if (in_array('created_at', $mgCols, true)) $mgIns['created_at'] = $now;
                if (in_array('updated_at', $mgCols, true)) $mgIns['updated_at'] = $now;
                DB::table('master_groups')->insert($mgIns);
            }
        }

        // Pastikan Rian & Suci terdaftar di Fungsi IPDS
        $groupCols = Schema::getColumnListing('groups');
        foreach ($targetNips as $nip) {
            $existsIpds = DB::table('groups')
                ->where('niplama', $nip)
                ->where('grup', 'Fungsi IPDS')
                ->exists();
            if (!$existsIpds) {
                $gIns = ['niplama' => $nip, 'grup' => 'Fungsi IPDS'];
                if (in_array('created_at', $groupCols, true)) $gIns['created_at'] = $now;
                if (in_array('updated_at', $groupCols, true)) $gIns['updated_at'] = $now;
                DB::table('groups')->insert($gIns);
                $summary['added_ipds']++;
            }
        }

        try {
            $ipdsStamp = storage_path('app/move_rian_suci_ipds_' . self::IPDS_MOVE_STAMP_VERSION . '.lock');
            $dir = dirname($ipdsStamp);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($ipdsStamp, 'synced_at=' . date('c') . PHP_EOL);
        } catch (\Throwable $e) {
            // abaikan
        }

        return $summary;
    }

    /**
     * Sinkronkan tepat 101 Pegawai Resmi BPS Provinsi Sulawesi Tenggara (7400):
     * - Memastikan semua 101 pegawai ada di `users` dan aktif di `users_jabatan` (id_satker=7400, is_active=1).
     * - Menonaktifkan semua pegawai lain (Kab/Kota, mutasi, purnatugas, dummy) dari daftar Provinsi (is_active=0).
     * - Membersihkan anggota non-Provinsi dari `groups` dan menghapus grup dummy/kosong dari `master_groups`.
     * - TIDAK menyentuh atau menghapus data `petugas_layanans` (PST, PPID, Satpam, CS), `jadwal_layanans`, maupun `simpati_admin_roles`.
     */
    public static function syncOfficialRoster(): array
    {
        $summary = [
            'official_total'     => count(self::EMPLOYEES),
            'users_updated'      => 0,
            'users_created'      => 0,
            'non_prov_hidden'    => 0,
            'groups_cleaned'     => 0,
            'dummy_groups_clean' => 0,
        ];

        if (!Schema::hasTable('users') || !Schema::hasTable('users_jabatan')) {
            return $summary;
        }

        $ujCols = Schema::getColumnListing('users_jabatan');
        $hasDeletedAt = in_array('deleted_at', $ujCols, true);
        $now = now();
        $officialUserIds = [];
        $officialNips = [];
        $bagianUmumNips = [];

        foreach (self::EMPLOYEES as $emp) {
            $niplama = $emp['niplama'];
            $nipbaru = $emp['nipbaru'];
            $nama    = $emp['nama'];
            $jabatan = $emp['jabatan'];
            $officialNips[] = $niplama;
            if ($emp['unit'] === 'Bagian Umum') {
                $bagianUmumNips[] = $niplama;
            }

            $user = User::where('niplama', $niplama)->first();
            if (!$user && $nipbaru !== '') {
                $user = User::where('nipbaru', $nipbaru)->first();
            }

            if ($user) {
                $changed = false;
                if (empty($user->niplama) || $user->niplama !== $niplama) {
                    $dupLama = User::where('niplama', $niplama)->where('id', '!=', $user->id)->first();
                    if ($dupLama) {
                        DB::table('users')->where('id', $dupLama->id)->update(['niplama' => 'D' . $dupLama->id]);
                        if (in_array('is_active', $ujCols, true)) {
                            DB::table('users_jabatan')->where('id_users', $dupLama->id)->update(['is_active' => 0]);
                        }
                    }
                    $user->niplama = $niplama;
                    $changed = true;
                }
                if ($nipbaru !== '' && (empty($user->nipbaru) || $user->nipbaru !== $nipbaru)) {
                    $dupBaru = User::where('nipbaru', $nipbaru)->where('id', '!=', $user->id)->first();
                    if ($dupBaru) {
                        DB::table('users')->where('id', $dupBaru->id)->update(['nipbaru' => 'DUP_' . $dupBaru->id]);
                        if (in_array('is_active', $ujCols, true)) {
                            DB::table('users_jabatan')->where('id_users', $dupBaru->id)->update(['is_active' => 0]);
                        }
                    }
                    $user->nipbaru = $nipbaru;
                    $changed = true;
                }
                if ($changed) {
                    try {
                        $user->save();
                    } catch (\Throwable $e) {
                        // Tetap lanjut bila ada constraint unik lain (mis. email/username)
                    }
                }
                $summary['users_updated']++;
            } else {
                // Pastikan tidak bentrok UNIQUE key nipbaru dari baris lama sebelum insert
                if ($nipbaru !== '') {
                    $dupBaru = User::where('nipbaru', $nipbaru)->first();
                    if ($dupBaru) {
                        DB::table('users')->where('id', $dupBaru->id)->update(['nipbaru' => 'DUP_' . $dupBaru->id]);
                        if (in_array('is_active', $ujCols, true)) {
                            DB::table('users_jabatan')->where('id_users', $dupBaru->id)->update(['is_active' => 0]);
                        }
                    }
                }
                $user = new User();
                $user->nama_lengkap = $nama;
                $user->niplama      = $niplama;
                $user->nipbaru      = $nipbaru;
                $user->username     = $niplama;
                $user->email        = $niplama . '@bps.go.id';
                $user->password     = Hash::make($niplama);
                $user->token_id     = md5($niplama . Str::random(8));
                $user->save();
                $summary['users_created']++;
            }

            $officialUserIds[] = (int) $user->id;

            // Pastikan baris jabatan terbaru user ini aktif di Satker 7400
            $latestQuery = DB::table('users_jabatan')->where('id_users', $user->id);
            if ($hasDeletedAt) {
                $latestQuery->whereNull('deleted_at');
            }
            $latest = $latestQuery->orderBy('id', 'desc')->first();

            if ($latest) {
                if (in_array('is_active', $ujCols, true)) {
                    DB::table('users_jabatan')
                        ->where('id_users', $user->id)
                        ->where('id', '!=', $latest->id)
                        ->update(['is_active' => 0]);
                }
                $upd = [];
                if (in_array('id_satker', $ujCols, true)) $upd['id_satker'] = self::SATKER_CODE;
                if (in_array('is_active', $ujCols, true)) $upd['is_active'] = 1;
                if (in_array('is_pindahsatker', $ujCols, true)) $upd['is_pindahsatker'] = 0;
                if ($jabatan !== '' && in_array('nm_jabatan', $ujCols, true)) {
                    $upd['nm_jabatan'] = $jabatan;
                }
                if (in_array('updated_at', $ujCols, true)) $upd['updated_at'] = $now;
                DB::table('users_jabatan')->where('id', $latest->id)->update($upd);
            } else {
                $ins = [
                    'id_users'        => $user->id,
                    'id_jabatan'      => 1,
                    'id_organisasi'   => '92000',
                    'id_satker'       => self::SATKER_CODE,
                    'tmt'             => date('Y-m-d'),
                    'nm_jabatan'      => $jabatan !== '' ? $jabatan : 'Pegawai BPS Provinsi Sulawesi Tenggara',
                    'is_pindahsatker' => 0,
                    'is_active'       => 1,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                $filteredIns = array_intersect_key($ins, array_flip($ujCols));
                DB::table('users_jabatan')->insert($filteredIns);
            }
        }

        // Nonaktifkan seluruh pegawai lain (Kab/Kota, mutasi, purnatugas, dummy) agar TIDAK muncul di Provinsi
        $nonOfficialIds = User::allBpsStaff()
            ->whereNotIn('users.id', $officialUserIds)
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (!empty($nonOfficialIds)) {
            $deact = [];
            if (in_array('is_active', $ujCols, true)) $deact['is_active'] = 0;
            if (in_array('updated_at', $ujCols, true)) $deact['updated_at'] = $now;
            if (!empty($deact)) {
                DB::table('users_jabatan')->whereIn('id_users', $nonOfficialIds)->update($deact);
            }
            if (in_array('is_pindahsatker', $ujCols, true)) {
                DB::table('users_jabatan')
                    ->whereIn('id_users', $nonOfficialIds)
                    ->where('id_satker', self::SATKER_CODE)
                    ->update(['is_pindahsatker' => 1]);
            }
            $summary['non_prov_hidden'] = count($nonOfficialIds);
        }

        // Bersihkan Database Tim Kerja (`groups` & `master_groups`): hanya anggota dari 101 pegawai resmi Provinsi
        if (Schema::hasTable('groups')) {
            $summary['groups_cleaned'] = DB::table('groups')
                ->whereNotIn('niplama', $officialNips)
                ->delete();

            // Pastikan seluruh pegawai Bagian Umum masuk ke grup 'Bagian Umum'
            $groupCols = Schema::getColumnListing('groups');
            foreach ($bagianUmumNips as $buNip) {
                $existsBu = DB::table('groups')
                    ->where('niplama', $buNip)
                    ->where('grup', 'Bagian Umum')
                    ->exists();
                if (!$existsBu) {
                    $gIns = ['niplama' => $buNip, 'grup' => 'Bagian Umum'];
                    if (in_array('created_at', $groupCols, true)) $gIns['created_at'] = $now;
                    if (in_array('updated_at', $groupCols, true)) $gIns['updated_at'] = $now;
                    DB::table('groups')->insert($gIns);
                }
            }
        }

        if (Schema::hasTable('master_groups')) {
            $deletedDummy = DB::table('master_groups')
                ->whereIn('grup', self::DUMMY_GROUPS)
                ->delete();

            // Hapus juga grup di master_groups yang tidak lagi punya anggota aktif Provinsi
            $activeGroupNames = Schema::hasTable('groups')
                ? DB::table('groups')->distinct()->pluck('grup')->all()
                : [];
            $deletedEmpty = 0;
            if (!empty($activeGroupNames)) {
                $deletedEmpty = DB::table('master_groups')
                    ->whereNotIn('grup', $activeGroupNames)
                    ->delete();
            }
            $summary['dummy_groups_clean'] = $deletedDummy + $deletedEmpty;
        }

        User::clearProvinsiFilterCache();

        try {
            $stamp = storage_path('app/provinsi_7400_roster_' . self::STAMP_VERSION . '.lock');
            $dir = dirname($stamp);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($stamp, 'synced_at=' . date('c') . ';total=' . count($officialUserIds) . PHP_EOL);
        } catch (\Throwable $e) {
            // abaikan
        }

        return $summary;
    }
}
