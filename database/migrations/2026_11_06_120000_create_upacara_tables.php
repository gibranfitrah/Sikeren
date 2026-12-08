<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jadwal_upacaras')) {
            Schema::create('jadwal_upacaras', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->index();
                $table->string('nama_acara', 255)->default('Upacara Bendera Bulanan BPS');
                $table->string('wilayah', 100)->default('7400')->index();
                
                // Pembina Upacara (Kepala, KPU, Ahli Madya)
                $table->string('pembina_nama', 200)->nullable();
                $table->string('pembina_nip', 30)->nullable();
                $table->bigInteger('pembina_user_id')->nullable();

                // Pemimpin Upacara (Rotasi bergiliran)
                $table->string('pemimpin_nama', 200)->nullable();
                $table->string('pemimpin_nip', 30)->nullable();
                $table->bigInteger('pemimpin_user_id')->nullable();

                // Petugas Lainnya
                $table->string('perwira_nama', 200)->nullable();
                $table->string('pembaca_uud_nama', 200)->nullable();
                $table->string('pembaca_doa_nama', 200)->nullable();
                $table->string('dirigen_nama', 200)->nullable();
                $table->string('mc_nama', 200)->nullable();
                $table->string('pengibar_1_nama', 200)->nullable();
                $table->string('pengibar_2_nama', 200)->nullable();
                $table->string('pengibar_3_nama', 200)->nullable();

                $table->string('status', 30)->default('Terjadwal');
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('upacara_counters')) {
            Schema::create('upacara_counters', function (Blueprint $table) {
                $table->id();
                $table->bigInteger('user_id')->nullable()->index();
                $table->string('niplama', 30)->nullable()->index();
                $table->string('nama', 200);
                $table->string('wilayah', 100)->default('7400')->index();
                $table->integer('tahun')->index();
                $table->integer('bulan')->nullable()->index();
                $table->string('peran', 100)->default('Petugas Upacara');
                $table->integer('jumlah_tugas')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('upacara_counters');
        Schema::dropIfExists('jadwal_upacaras');
    }
};
