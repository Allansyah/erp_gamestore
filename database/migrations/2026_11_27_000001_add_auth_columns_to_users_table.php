<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — AUTH-02/03/04: kolom yang dibutuhkan Breeze & Google login.
 * - email_verified_at: verifikasi email (AUTH-03)
 * - remember_token: dipakai reset password & "ingat saya" (AUTH-04)
 * - google_id: ID Google yang stabil & unik (AUTH-02)
 * - password nullable: akun yang hanya login via Google
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->rememberToken()->after('password');
            $table->string('google_id')->nullable()->unique()->after('email_verified_at');
            $table->string('password')->nullable()->change();
        });

        // Akun yang sudah ada dibuat sebelum verifikasi email berlaku → dianggap terverifikasi
        // (saat ini hanya akun owner & dummy). Akun baru wajib verifikasi.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('password')->exists()) {
            throw new RuntimeException('Rollback dibatalkan: ada akun Google-only tanpa password.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
            $table->dropUnique(['google_id']);
            $table->dropColumn(['email_verified_at', 'remember_token', 'google_id']);
        });
    }
};
