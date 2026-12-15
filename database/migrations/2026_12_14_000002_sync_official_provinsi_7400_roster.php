<?php

use App\Support\OfficialProvinsiRoster;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasTable('users_jabatan')) {
            OfficialProvinsiRoster::syncOfficialRoster();
        }
    }

    public function down(): void
    {
        // Biarkan data tetap aman
    }
};
