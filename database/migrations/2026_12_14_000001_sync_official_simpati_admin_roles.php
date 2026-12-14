<?php

use App\Support\SimpatiRoles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('simpati_admin_roles')) {
            SimpatiRoles::seedOfficialRoles(true);
        }
    }

    public function down(): void
    {
        // Biarkan data role admin tetap aman
    }
};
