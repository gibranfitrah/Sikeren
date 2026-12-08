<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 53 Pegawai PST & Frontliner BPS Prov Sultra beserta pembagian kelompok 1-12
     */
    public const PST_DATA = [
        [
            'niplama'    => '340016400',
            'nama'       => 'Rachmatiah Rachman, S.E.M.Si',
            'panggilan'  => 'Tia',
            'image_path' => '340016400.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 11,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340017375',
            'nama'       => 'Sahunan Qola Jayati, SST',
            'panggilan'  => 'Sasa',
            'image_path' => '340017375.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 11,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340017751',
            'nama'       => 'Maulida, S.P',
            'panggilan'  => 'Uli',
            'image_path' => '340017751.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 1,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340017755',
            'nama'       => 'Farha Imamiah Gaffar, SE',
            'panggilan'  => 'Farha',
            'image_path' => '340017755.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 12,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340017759',
            'nama'       => 'Irna Octaviana Latif, SE',
            'panggilan'  => 'Irna',
            'image_path' => '340017759.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 1,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340018478',
            'nama'       => 'Muhamad Kadarsah, SP',
            'panggilan'  => 'Kadarsah',
            'image_path' => '340018478.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340018482',
            'nama'       => 'Mulawarman, S.Tr.Stat.',
            'panggilan'  => 'Mula',
            'image_path' => '340018482.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 11,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340050091',
            'nama'       => 'Fatimatuz Zahro, SST',
            'panggilan'  => 'Imet',
            'image_path' => '340050091.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 2,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340053226',
            'nama'       => 'Titin Yuniarty S.ST',
            'panggilan'  => 'Titin',
            'image_path' => '340053226.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 2,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340054309',
            'nama'       => 'Zaima Nurrusydah, SST, M.Si.',
            'panggilan'  => 'Zaima',
            'image_path' => '340054309.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 9,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340054412',
            'nama'       => 'Ridwan Kun Satria, S.Si., M.Si.',
            'panggilan'  => 'Ridwan',
            'image_path' => '340054412.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 8,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340055487',
            'nama'       => 'Adiman Suriawan, SE, M.E.',
            'panggilan'  => 'Adiman',
            'image_path' => '340055487.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 8,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340055818',
            'nama'       => 'Junedi',
            'panggilan'  => 'juned',
            'image_path' => '340055818.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 9,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340055840',
            'nama'       => 'Miftahtul Khair Anwar, SST, M.E.',
            'panggilan'  => 'Miftah',
            'image_path' => '340055840.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 7,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340056221',
            'nama'       => 'Arizka Selviana',
            'panggilan'  => 'Arizka',
            'image_path' => '340056221.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 5,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340056478',
            'nama'       => 'Vianey Weda Rahesti SST, M.E.K.K.',
            'panggilan'  => 'Vianey',
            'image_path' => '340056478.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 9,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340056681',
            'nama'       => 'Muhammad Haris La Ode, SST, M.E.K.K.',
            'panggilan'  => 'Haris',
            'image_path' => '340056681.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 3,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340056789',
            'nama'       => 'Amrin Barata, SST',
            'panggilan'  => 'Amrin',
            'image_path' => '340056789.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340056827',
            'nama'       => 'Fani Dewi Astuti, SST',
            'panggilan'  => 'Fani',
            'image_path' => '340056827.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 9,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340056900',
            'nama'       => 'Suci Safitriani',
            'panggilan'  => 'Suci',
            'image_path' => '340056900.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 6,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340056946',
            'nama'       => 'Dyah Ayu Ratna Nurmalinda, SST',
            'panggilan'  => 'Ayu',
            'image_path' => '340056946.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 5,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340057141',
            'nama'       => 'Muh. Arifiansyah Ayub',
            'panggilan'  => 'Ipung',
            'image_path' => '340057141.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 1,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340057915',
            'nama'       => 'Moh. Hardiansyah Mashar, SST',
            'panggilan'  => 'Aci',
            'image_path' => '340057915.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 6,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340057916',
            'nama'       => 'Muhammad Ahnan Prastito, SST',
            'panggilan'  => 'Tito',
            'image_path' => '340057916.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 6,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340058386',
            'nama'       => 'Muhammad Rizal Karim, SST',
            'panggilan'  => 'Rizal',
            'image_path' => '340058386.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 2,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340058507',
            'nama'       => 'Syifa Reihana, SST',
            'panggilan'  => 'Syifa',
            'image_path' => '340058507.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 10,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340058661',
            'nama'       => 'Damara Utama',
            'panggilan'  => 'Damara',
            'image_path' => '340058661.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340058670',
            'nama'       => 'Denny Rizky Firmansyah, S.Tr.Stat.',
            'panggilan'  => 'Denny',
            'image_path' => '340058670.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 4,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340059320',
            'nama'       => 'Tri Halisir, S.Si.',
            'panggilan'  => 'Tri Halisir',
            'image_path' => '340059320.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340017268',
            'nama'       => 'La Emi',
            'panggilan'  => 'La Emi',
            'image_path' => '340017268.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 3,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340050193',
            'nama'       => 'Nurlyah',
            'panggilan'  => 'Lya',
            'image_path' => '340050193.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 2,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340060763',
            'nama'       => 'Wildan',
            'panggilan'  => 'Wildan',
            'image_path' => '340060763.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 3,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340059787',
            'nama'       => 'Tino Aprilian S.Tr.Stat.',
            'panggilan'  => 'Tino',
            'image_path' => '340059787.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 7,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340055950',
            'nama'       => 'Wa Ode Rahmina Sari SST',
            'panggilan'  => 'Rahmina',
            'image_path' => '340055950.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 10,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340059507',
            'nama'       => 'Erni Octaviani S.Tr.Stat',
            'panggilan'  => 'Erni',
            'image_path' => '340059507.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 5,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340053923',
            'nama'       => 'Parlindungan Siregar S.Stat.',
            'panggilan'  => 'Parlindungan',
            'image_path' => '340053923.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 6,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340060193',
            'nama'       => 'Maudy Fitri Liani S.Tr.Stat.',
            'panggilan'  => 'Maudy',
            'image_path' => '340060193.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 3,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340060106',
            'nama'       => 'Firda Agil Al Rasyid S.Tr.Stat.',
            'panggilan'  => 'Firda',
            'image_path' => '340060106.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 5,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340058865',
            'nama'       => 'Muhammad Syadrie S.Tr.Stat',
            'panggilan'  => 'Syadri',
            'image_path' => '340058865.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340053274',
            'nama'       => 'Siti Rogayah S.ST, M.S.E, M.P.P',
            'panggilan'  => 'gaya',
            'image_path' => '340053274.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340056847',
            'nama'       => 'Jaka Pratama SST, M.Stat.',
            'panggilan'  => 'jaka',
            'image_path' => '340056847.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 8,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340053916',
            'nama'       => 'Hendry Pramudia Putra S.Stat.',
            'panggilan'  => 'Hendri',
            'image_path' => '340053916.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 7,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340060478',
            'nama'       => 'Agriyandi Rizaldi S.Tr.Stat.',
            'panggilan'  => 'Agri',
            'image_path' => '340060478.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 4,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340062017',
            'nama'       => 'Rian Alfa Nurfalah S.Tr.Stat.',
            'panggilan'  => 'Rian',
            'image_path' => '340062017.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 10,
            'urutan'     => 1,
        ],
        [
            'niplama'    => '340060208',
            'nama'       => 'Muarrikh Yazka Ginang Prasidana S.Tr.Stat.',
            'panggilan'  => 'Muarrikh',
            'image_path' => '340060208.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340017760',
            'nama'       => 'Wa Ode Vitria Astika Sari S.Si, M.Ec.Dev',
            'panggilan'  => 'Vitria',
            'image_path' => '340017760.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 7,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340060215',
            'nama'       => 'Muhammad Farhan Robbani S.Tr.Stat.',
            'panggilan'  => 'Farhan',
            'image_path' => '340060215.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340060052',
            'nama'       => 'Dimas Maladzi Wibawa S.Tr.Stat.',
            'panggilan'  => 'Dimas',
            'image_path' => '340060052.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => null,
            'urutan'     => 99,
        ],
        [
            'niplama'    => '340019247',
            'nama'       => 'Azwar Surahman SST., MA',
            'panggilan'  => 'Azwar',
            'image_path' => '340019247.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 1,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340066522',
            'nama'       => 'Sri Nurmala Ningsih S.Tr.Stat',
            'panggilan'  => 'mala',
            'image_path' => '340066522.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 10,
            'urutan'     => 2,
        ],
        [
            'niplama'    => '340057562',
            'nama'       => 'Ristama Ika Pretty Manurung SST',
            'panggilan'  => 'ika',
            'image_path' => '340057562.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 8,
            'urutan'     => 3,
        ],
        [
            'niplama'    => '340054307',
            'nama'       => 'Dr. Wulan Isfah Jamil SST, M.S.E',
            'panggilan'  => 'wulan',
            'image_path' => '340054307.jpg',
            'kategori'   => 'petugas',
            'kelompok'   => 4,
            'urutan'     => 4,
        ],
        [
            'niplama'    => '340060221',
            'nama'       => 'Muhammad Haidar Fikri Januar S.Tr.Stat.',
            'panggilan'  => 'Haidar',
            'image_path' => '340060221.jpg',
            'kategori'   => 'frontliner',
            'kelompok'   => 4,
            'urutan'     => 1,
        ],
    ];

    public function up(): void
    {
        // 1. Tambahkan kolom ke petugas_layanans jika belum ada
        if (Schema::hasTable('petugas_layanans')) {
            Schema::table('petugas_layanans', function (Blueprint $table) {
                if (!Schema::hasColumn('petugas_layanans', 'kategori_petugas')) {
                    $table->string('kategori_petugas', 30)->default('petugas')->after('grup')->index();
                }
                if (!Schema::hasColumn('petugas_layanans', 'kelompok')) {
                    $table->integer('kelompok')->nullable()->after('kategori_petugas')->index();
                }
                if (!Schema::hasColumn('petugas_layanans', 'panggilan')) {
                    $table->string('panggilan', 50)->nullable()->after('nama');
                }
                if (!Schema::hasColumn('petugas_layanans', 'image_path')) {
                    $table->string('image_path', 100)->nullable()->after('panggilan');
                }
                if (!Schema::hasColumn('petugas_layanans', 'urutan')) {
                    $table->integer('urutan')->default(99)->after('kelompok');
                }
            });

            // 2. Upsert seluruh data 53 pegawai PST & Frontliner
            foreach (self::PST_DATA as $p) {
                $user = DB::table('users')->where('niplama', $p['niplama'])->first();
                $userId = $user ? $user->id : null;
                $nipbaru = $user ? $user->nipbaru : null;

                $existing = DB::table('petugas_layanans')
                    ->where(function ($q) use ($userId, $p) {
                        if ($userId) {
                            $q->where('user_id', $userId);
                        } else {
                            $q->where('niplama', $p['niplama']);
                        }
                    })
                    ->where('grup', 'pst')
                    ->first();

                if ($existing) {
                    DB::table('petugas_layanans')->where('id', $existing->id)->update([
                        'nama'             => $p['nama'],
                        'panggilan'        => $p['panggilan'],
                        'image_path'       => $p['image_path'],
                        'kategori_petugas' => $p['kategori'],
                        'kelompok'         => $p['kelompok'],
                        'urutan'           => $p['urutan'],
                        'is_aktif'         => true,
                        'updated_at'       => now(),
                    ]);
                } else {
                    DB::table('petugas_layanans')->insert([
                        'user_id'          => $userId,
                        'niplama'          => $p['niplama'],
                        'nipbaru'          => $nipbaru,
                        'nama'             => $p['nama'],
                        'panggilan'        => $p['panggilan'],
                        'image_path'       => $p['image_path'],
                        'jabatan'          => $p['kategori'] === 'frontliner' ? 'Petugas Frontliner PST' : 'Petugas Layanan PST',
                        'grup'             => 'pst',
                        'kategori_petugas' => $p['kategori'],
                        'kelompok'         => $p['kelompok'],
                        'urutan'           => $p['urutan'],
                        'is_aktif'         => true,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('petugas_layanans')) {
            Schema::table('petugas_layanans', function (Blueprint $table) {
                if (Schema::hasColumn('petugas_layanans', 'urutan')) $table->dropColumn('urutan');
                if (Schema::hasColumn('petugas_layanans', 'image_path')) $table->dropColumn('image_path');
                if (Schema::hasColumn('petugas_layanans', 'panggilan')) $table->dropColumn('panggilan');
                if (Schema::hasColumn('petugas_layanans', 'kelompok')) $table->dropColumn('kelompok');
                if (Schema::hasColumn('petugas_layanans', 'kategori_petugas')) $table->dropColumn('kategori_petugas');
            });
        }
    }
};
