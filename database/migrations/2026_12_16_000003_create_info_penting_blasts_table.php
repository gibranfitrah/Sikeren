<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('info_penting_blasts')) {
            Schema::create('info_penting_blasts', function (Blueprint $table) {
                $table->id();
                $table->string('judul', 180);
                $table->text('isi');
                $table->string('kategori', 40)->default('Penting');
                $table->boolean('is_pinned')->default(false);
                $table->unsignedBigInteger('posted_by')->nullable();
                $table->string('posted_by_name', 150);
                $table->string('posted_by_role', 100)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('info_penting_blasts');
    }
};
