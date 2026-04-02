<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('master_character', function (Blueprint $table) {
            $table->id();

            // Relasi ke kategori_game
            $table->foreignId('game_id')
                ->constrained('kategori_game')
                ->cascadeOnDelete();

            // Nama Karakter
            $table->string('name');

            // Rarity (Bintang), misal: 5, 4, 3 (Integer)
            $table->integer('rarity');

            // Element (Api, Air, dll)
            $table->string('element');

            // Status aktif / tidak
            $table->boolean('is_active')->default(true);

            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_character');
    }
};
