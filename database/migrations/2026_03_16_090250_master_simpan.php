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
        Schema::create('master_simpan', function (Blueprint $table) {
            $table->id();

            // Nama Profil Simpan (contoh: "Inventory Utama", "Toko A")
            $table->string('name');

            // Kode unik untuk profil (opsional, tapi bagus untuk referensi)
            $table->string('code')->unique();

            // Deskripsi profil
            $table->text('description')->nullable();

            // Status aktif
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
        Schema::dropIfExists('master_simpan');
    }
};
