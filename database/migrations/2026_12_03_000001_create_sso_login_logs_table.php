<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sso_login_logs')) {
            Schema::create('sso_login_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('niplama', 32)->nullable()->index();
                $table->string('username', 120)->nullable()->index();
                $table->string('nama', 190)->nullable();
                $table->string('jti', 80)->nullable()->index();
                $table->string('client_id', 80)->default('sikeren');
                $table->string('provider', 60)->default('sikeren_sso_internal');
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->string('device', 120)->nullable();
                $table->string('status', 20)->default('active')->index();
                $table->timestamp('login_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_login_logs');
    }
};
