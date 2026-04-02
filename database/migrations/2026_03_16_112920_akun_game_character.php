<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_game_character', function (Blueprint $table) {
            $table->id();

            $table->foreignId('akun_game_id')->constrained('akun_game')->cascadeOnDelete();
            $table->foreignId('character_id')->constrained('master_character')->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_game_character');
    }
};
