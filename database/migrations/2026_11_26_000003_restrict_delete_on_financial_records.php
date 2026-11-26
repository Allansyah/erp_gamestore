<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — SEC-06: riwayat keuangan tidak ikut terhapus saat user/akun/game dihapus.
 * FK cascade → restrict. Aplikasi menolak penghapusan dengan pesan jelas (lihat controller).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['akun_game_id']);
            $table->dropForeign(['user_id']);
            $table->foreign('akun_game_id')->references('id')->on('akun_game')->restrictOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });

        Schema::table('ditusi_transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['akun_game_id']);
            $table->dropForeign(['user_id']);
            $table->foreign('akun_game_id')->references('id')->on('akun_game')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('ditusi_transactions', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
