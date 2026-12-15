<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('papan_narasis')) {
            Schema::create('papan_narasis', function (Blueprint $table) {
                $table->id();
                $table->longText('payload');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->string('updated_by_name')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('papan_narasis');
    }
};
