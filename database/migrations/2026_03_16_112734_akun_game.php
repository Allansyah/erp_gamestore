<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_game', function (Blueprint $table) {
            $table->id();

            // UNIQUE CODE - diletakkan setelah id
            $table->string('unique_code', 50)->unique()->nullable();
            $table->string('image')->nullable(); // Tambahkan kolom image di sini
            $table->string('judul')->nullable();


            // Relasi Utama
            $table->foreignId('game_id')->constrained('kategori_game')->cascadeOnDelete();
            $table->foreignId('kategori_akun_id')->nullable()->constrained('kategori_akun')->nullOnDelete();
            $table->foreignId('server_id')->nullable()->constrained('master_server_game')->nullOnDelete();
            $table->foreignId('simpan_id')->nullable()->constrained('master_simpan')->nullOnDelete();

            // Detail Akun
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('email_password')->nullable();
            $table->string('level')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();

            // Harga & Status
            $table->bigInteger('harga_beli')->default(0);
            $table->bigInteger('harga_jual')->default(0);
            $table->enum('status', ['ready', 'sold', 'pending'])->default('ready');

            // TAMBAHKAN BARIS INI: Untuk mencatat waktu terjual
            $table->timestamp('sold_at')->nullable();

            $table->boolean('is_rated')->default(false); // Rate On/Off

            // Info Tambahan
            $table->date('tanggal_beli')->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('catatan')->nullable();

            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_game');
    }
};
