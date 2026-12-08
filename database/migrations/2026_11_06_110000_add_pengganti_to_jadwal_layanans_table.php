<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jadwal_layanans')) {
            Schema::table('jadwal_layanans', function (Blueprint $table) {
                if (!Schema::hasColumn('jadwal_layanans', 'pengganti_user_id')) {
                    $table->bigInteger('pengganti_user_id')->nullable()->after('user_id');
                }
                if (!Schema::hasColumn('jadwal_layanans', 'pengganti_nama')) {
                    $table->string('pengganti_nama', 200)->nullable()->after('nama');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jadwal_layanans')) {
            Schema::table('jadwal_layanans', function (Blueprint $table) {
                if (Schema::hasColumn('jadwal_layanans', 'pengganti_user_id')) {
                    $table->dropColumn('pengganti_user_id');
                }
                if (Schema::hasColumn('jadwal_layanans', 'pengganti_nama')) {
                    $table->dropColumn('pengganti_nama');
                }
            });
        }
    }
};
