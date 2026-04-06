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
        Schema::create('list_jokis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('kategori_game')->cascadeOnDelete();
            $table->string('image')->nullable(); // Tambahkan kolom image di sini

            // HAPUS: $table->foreignId('kategori_joki_id')...

            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->bigInteger('harga')->default(0);
            $table->string('estimasi_waktu')->nullable();
            $table->enum('status', ['ready', 'proses', 'selesai', 'batal'])->default('ready');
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
        Schema::dropIfExists('list_jokis');
    }
};
