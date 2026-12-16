<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('presensis')) {
            return;
        }

        Schema::table('presensis', function (Blueprint $table) {
            if (!Schema::hasColumn('presensis', 'id_kegiatan')) {
                $table->unsignedBigInteger('id_kegiatan')->nullable()->after('status')->index();
            }
            if (!Schema::hasColumn('presensis', 'jenis_presensi')) {
                $table->string('jenis_presensi', 30)->nullable()->default('harian')->after('id_kegiatan')->index();
            }
        });

        // Backfill data lama agar log kehadiran Rapat/Kegiatan/PST tidak bentrok dengan presensi harian kantor
        try {
            DB::table('presensis')
                ->whereNull('jenis_presensi')
                ->where(function ($q) {
                    $q->where('ket_dinas', 'like', 'Hadir Rapat:%')
                      ->orWhere('ket_dinas', 'like', 'Hadir Rapat %');
                })
                ->update(['jenis_presensi' => 'rapat']);

            DB::table('presensis')
                ->whereNull('jenis_presensi')
                ->where(function ($q) {
                    $q->where('ket_dinas', 'like', 'Hadir Kegiatan:%')
                      ->orWhere('ket_dinas', 'like', 'Hadir Kegiatan %');
                })
                ->update(['jenis_presensi' => 'kegiatan']);

            DB::table('presensis')
                ->whereNull('jenis_presensi')
                ->where(function ($q) {
                    $q->where('ket_dinas', 'like', '%PST%')
                      ->orWhere('ket_dinas', 'like', 'Hadir via QR PST%');
                })
                ->update(['jenis_presensi' => 'pst']);

            DB::table('presensis')
                ->whereNull('jenis_presensi')
                ->update(['jenis_presensi' => 'harian']);
        } catch (\Throwable $e) {
            // abaikan bila kolom ket_dinas tidak ada di skema lama tertentu
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('presensis')) {
            return;
        }

        Schema::table('presensis', function (Blueprint $table) {
            if (Schema::hasColumn('presensis', 'jenis_presensi')) {
                $table->dropColumn('jenis_presensi');
            }
            if (Schema::hasColumn('presensis', 'id_kegiatan')) {
                $table->dropColumn('id_kegiatan');
            }
        });
    }
};
