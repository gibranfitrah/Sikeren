<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan opsi undangan Tamu Eksternal / Luar Instansi pada tabel tasks (Rapat)
     * agar presensi QR hanya dapat dilakukan oleh peserta yang dipilih serta tamu luar yang diundang.
     */
    public function up(): void
    {
        if (!Schema::hasTable('tasks')) {
            return;
        }

        Schema::table('tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('tasks', 'allow_tamu_eksternal')) {
                $table->boolean('allow_tamu_eksternal')->default(false)->after('owners');
            }
            if (!Schema::hasColumn('tasks', 'tamu_eksternal_mode')) {
                $table->string('tamu_eksternal_mode', 20)->default('open')->after('allow_tamu_eksternal');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tasks')) {
            return;
        }

        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'tamu_eksternal_mode')) {
                $table->dropColumn('tamu_eksternal_mode');
            }
            if (Schema::hasColumn('tasks', 'allow_tamu_eksternal')) {
                $table->dropColumn('allow_tamu_eksternal');
            }
        });
    }
};
