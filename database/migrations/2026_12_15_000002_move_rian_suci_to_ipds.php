<?php

use App\Support\OfficialProvinsiRoster;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('groups')) {
            OfficialProvinsiRoster::syncRianSuciToIpds();
        }
    }

    public function down(): void
    {
        // Biarkan data tim kerja tetap aman
    }
};
