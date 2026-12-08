<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom pembuat & flag jadwal pimpinan di tabel tasks
        if (Schema::hasTable('tasks')) {
            Schema::table('tasks', function (Blueprint $table) {
                if (!Schema::hasColumn('tasks', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable();
                }
                if (!Schema::hasColumn('tasks', 'dibuat_oleh')) {
                    $table->string('dibuat_oleh', 200)->nullable();
                }
                if (!Schema::hasColumn('tasks', 'is_jadwal_pimpinan')) {
                    $table->boolean('is_jadwal_pimpinan')->default(false);
                }
            });
        }

        // 2. Tambah kolom area_tugas (CS per lantai), absen satpam, dan klaim pengganti di jadwal_layanans
        if (Schema::hasTable('jadwal_layanans')) {
            Schema::table('jadwal_layanans', function (Blueprint $table) {
                if (!Schema::hasColumn('jadwal_layanans', 'pengganti_user_id')) {
                    $table->bigInteger('pengganti_user_id')->nullable();
                }
                if (!Schema::hasColumn('jadwal_layanans', 'pengganti_nama')) {
                    $table->string('pengganti_nama', 200)->nullable();
                }
                if (!Schema::hasColumn('jadwal_layanans', 'area_tugas')) {
                    $table->string('area_tugas', 100)->nullable();
                }
                if (!Schema::hasColumn('jadwal_layanans', 'absen_masuk_at')) {
                    $table->timestamp('absen_masuk_at')->nullable();
                }
                if (!Schema::hasColumn('jadwal_layanans', 'absen_pulang_at')) {
                    $table->timestamp('absen_pulang_at')->nullable();
                }
                if (!Schema::hasColumn('jadwal_layanans', 'absen_catatan')) {
                    $table->string('absen_catatan', 255)->nullable();
                }
                if (!Schema::hasColumn('jadwal_layanans', 'klaim_dibuka')) {
                    $table->boolean('klaim_dibuka')->default(false);
                }
            });
        }

        // 3. Buat tabel satpam_evaluasis untuk evaluasi kinerja & kedisiplinan satpam
        if (!Schema::hasTable('satpam_evaluasis')) {
            Schema::create('satpam_evaluasis', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('jadwal_layanan_id')->nullable()->index();
                $table->unsignedBigInteger('petugas_id')->nullable()->index();
                $table->string('nama_satpam', 200);
                $table->date('tanggal')->index();
                $table->tinyInteger('shift')->default(1);
                $table->string('kategori', 80)->default('Kedisiplinan');
                $table->tinyInteger('skor')->default(3);
                $table->text('catatan');
                $table->string('tindak_lanjut', 255)->nullable();
                $table->unsignedBigInteger('evaluator_id')->nullable();
                $table->string('evaluator_nama', 200)->nullable();
                $table->timestamps();
            });
        }

        // 4. Sinkronkan daftar resmi CS (6 orang), Satpam (7 orang), dan Frontliner PST (10 orang termasuk Rian)
        if (Schema::hasTable('petugas_layanans')) {
            $now = now();

            // 4a. Resmi 6 Cleaning Service (CS)
            $officialCs = [
                ['nama' => 'Yonang',            'no_wa' => '0895371465040', 'urutan' => 1],
                ['nama' => 'Wa Ode Sarliana',   'no_wa' => '083165811954',  'urutan' => 2],
                ['nama' => 'Nentalea Nurqadah', 'no_wa' => '087712957919',  'urutan' => 3],
                ['nama' => 'Reswan',            'no_wa' => '089514264487',  'urutan' => 4],
                ['nama' => 'Putu Saweda',       'no_wa' => '082261072349',  'urutan' => 5],
                ['nama' => 'Mat Asdi',          'no_wa' => '082345612811',  'urutan' => 6],
            ];
            $csNamesLower = array_map(fn($x) => strtolower($x['nama']), $officialCs);
            // Nonaktifkan CS lama yang tidak termasuk 6 resmi
            $existingCs = DB::table('petugas_layanans')->where('grup', 'cs')->get();
            foreach ($existingCs as $ex) {
                if (!in_array(strtolower(trim($ex->nama)), $csNamesLower, true)) {
                    DB::table('petugas_layanans')->where('id', $ex->id)->update(['is_aktif' => 0, 'updated_at' => $now]);
                }
            }
            foreach ($officialCs as $cs) {
                $existing = DB::table('petugas_layanans')
                    ->where('grup', 'cs')
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($cs['nama'])])
                    ->first();
                $payload = [
                    'nama'             => $cs['nama'],
                    'panggilan'        => explode(' ', $cs['nama'])[0],
                    'kategori_petugas' => 'cs',
                    'jabatan'          => 'Cleaning Service (CS)',
                    'no_wa'            => $cs['no_wa'],
                    'urutan'           => $cs['urutan'],
                    'is_aktif'         => 1,
                    'updated_at'       => $now,
                ];
                if ($existing) {
                    DB::table('petugas_layanans')->where('id', $existing->id)->update($payload);
                } else {
                    $payload['grup'] = 'cs';
                    $payload['created_at'] = $now;
                    DB::table('petugas_layanans')->insert($payload);
                }
            }

            // 4b. Resmi 7 Satpam
            $officialSatpam = [
                ['nama' => 'Abdul Djalil',         'no_wa' => '085298991350', 'urutan' => 1],
                ['nama' => 'Sirnan Setiawan',      'no_wa' => '082343682843', 'urutan' => 2],
                ['nama' => 'Iksan Djuku',          'no_wa' => '082114734432', 'urutan' => 3],
                ['nama' => 'Muhammad Yusril',      'no_wa' => '082335677465', 'urutan' => 4],
                ['nama' => 'Tamzir',               'no_wa' => '081244887867', 'urutan' => 5],
                ['nama' => 'Untung Surapati Ado',  'no_wa' => '085256201100', 'urutan' => 6],
                ['nama' => 'Muhammad Hafif Fudin', 'no_wa' => '082393850546', 'urutan' => 7],
            ];
            $satpamNamesLower = array_map(fn($x) => strtolower($x['nama']), $officialSatpam);
            $existingSatpam = DB::table('petugas_layanans')->where('grup', 'satpam')->get();
            foreach ($existingSatpam as $ex) {
                if (!in_array(strtolower(trim($ex->nama)), $satpamNamesLower, true)) {
                    DB::table('petugas_layanans')->where('id', $ex->id)->update(['is_aktif' => 0, 'updated_at' => $now]);
                }
            }
            foreach ($officialSatpam as $sp) {
                $existing = DB::table('petugas_layanans')
                    ->where('grup', 'satpam')
                    ->whereRaw('LOWER(TRIM(nama)) = ?', [strtolower($sp['nama'])])
                    ->first();
                $payload = [
                    'nama'             => $sp['nama'],
                    'panggilan'        => explode(' ', $sp['nama'])[0],
                    'kategori_petugas' => 'satpam',
                    'jabatan'          => 'Petugas Keamanan (Satpam)',
                    'no_wa'            => $sp['no_wa'],
                    'urutan'           => $sp['urutan'],
                    'is_aktif'         => 1,
                    'updated_at'       => $now,
                ];
                if ($existing) {
                    DB::table('petugas_layanans')->where('id', $existing->id)->update($payload);
                } else {
                    $payload['grup'] = 'satpam';
                    $payload['created_at'] = $now;
                    DB::table('petugas_layanans')->insert($payload);
                }
            }

            // 4c. Perbaiki NIP & data Rian Alfa Nurfalah serta seluruh 10 Frontliner di petugas_layanans
            $frontliners = [
                ['niplama' => '340057141', 'nama' => 'Muh. Arifiansyah Ayub',                   'panggilan' => 'Ipung',  'kelompok' => 1],
                ['niplama' => '340058386', 'nama' => 'Muhammad Rizal Karim, SST',               'panggilan' => 'Rizal',  'kelompok' => 2],
                ['niplama' => '340060763', 'nama' => 'Wildan',                                  'panggilan' => 'Wildan', 'kelompok' => 3],
                ['niplama' => '340060221', 'nama' => 'Muhammad Haidar Fikri Januar S.Tr.Stat.', 'panggilan' => 'Haidar', 'kelompok' => 4],
                ['niplama' => '340056221', 'nama' => 'Arizka Selviana',                         'panggilan' => 'Arizka', 'kelompok' => 5],
                ['niplama' => '340056900', 'nama' => 'Suci Safitriani',                         'panggilan' => 'Suci',   'kelompok' => 6],
                ['niplama' => '340053916', 'nama' => 'Hendry Pramudia Putra S.Stat.',           'panggilan' => 'Hendri', 'kelompok' => 7],
                ['niplama' => '340054412', 'nama' => 'Ridwan Kun Satria, S.Si., M.Si.',         'panggilan' => 'Ridwan', 'kelompok' => 8],
                ['niplama' => '340055818', 'nama' => 'Junedi',                                  'panggilan' => 'Juned',  'kelompok' => 9],
                ['niplama' => '340062017', 'nama' => 'Rian Alfa Nurfalah S.Tr.Stat.',           'panggilan' => 'Rian',   'kelompok' => 10],
            ];

            foreach ($frontliners as $fl) {
                $userRow = Schema::hasTable('users')
                    ? DB::table('users')
                        ->where('niplama', $fl['niplama'])
                        ->orWhere('nama_lengkap', 'LIKE', '%' . explode(',', $fl['nama'])[0] . '%')
                        ->first()
                    : null;

                $existingFl = DB::table('petugas_layanans')
                    ->where('grup', 'pst')
                    ->where(function ($q) use ($fl) {
                        $q->where('niplama', $fl['niplama'])
                          ->orWhere('nama', 'LIKE', '%' . explode(' ', $fl['nama'])[0] . '%' . (explode(' ', $fl['nama'])[1] ?? '') . '%');
                        if ($fl['panggilan'] === 'Rian') {
                            $q->orWhere('niplama', '340060479')->orWhere('nama', 'LIKE', '%Rian Alfa%');
                        }
                    })
                    ->first();

                $payload = [
                    'user_id'          => $userRow ? $userRow->id : ($existingFl->user_id ?? null),
                    'niplama'          => $userRow && !empty($userRow->niplama) ? $userRow->niplama : $fl['niplama'],
                    'nipbaru'          => $userRow->nipbaru ?? ($existingFl->nipbaru ?? null),
                    'nama'             => $fl['nama'],
                    'panggilan'        => $fl['panggilan'],
                    'kategori_petugas' => 'frontliner',
                    'kelompok'         => $fl['kelompok'],
                    'urutan'           => 1,
                    'is_aktif'         => 1,
                    'updated_at'       => $now,
                ];

                if ($existingFl) {
                    DB::table('petugas_layanans')->where('id', $existingFl->id)->update($payload);
                } else {
                    $payload['grup'] = 'pst';
                    $payload['created_at'] = $now;
                    DB::table('petugas_layanans')->insert($payload);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('satpam_evaluasis');
    }
};
