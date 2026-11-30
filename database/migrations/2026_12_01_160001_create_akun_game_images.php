<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan owner 30-11-2026: galeri maks 8 foto per akun, satu sampul untuk katalog,
 * urutan bisa diatur. Kolom lama `akun_game.image` tetap dipakai sebagai sampul (kompatibel
 * dengan katalog yang sudah ada), isinya disalin ke tabel baru agar tidak hilang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_game_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akun_game_id')->constrained('akun_game')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['akun_game_id', 'sort_order']);
        });

        // Pindahkan foto lama (satu per akun) menjadi foto pertama di galeri.
        DB::table('akun_game')
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                $now = now();
                DB::table('akun_game_images')->insert($rows->map(fn ($row) => [
                    'akun_game_id' => $row->id,
                    'path' => 'master-akun/'.$row->image,
                    'sort_order' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_game_images');
    }
};
