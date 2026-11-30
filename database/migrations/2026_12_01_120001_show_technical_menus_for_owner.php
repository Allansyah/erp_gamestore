<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Keputusan owner 30-11-2026 (opsi B): menu Roles, Permissions, Menu, Role Access tampil lagi untuk Owner.
// Akses tetap hanya Owner (Superuser) atau akun ber-izin `manage developer-tools` (lihat EnsureDeveloperTools).
return new class extends Migration
{
    private const MENUS = ['konfigurasi/role', 'konfigurasi/permissions', 'konfigurasi/menu', 'konfigurasi/akses-role'];

    public function up(): void
    {
        DB::table('navigations')->whereIn('url', self::MENUS)->update(['is_hidden' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('navigations')->whereIn('url', self::MENUS)->update(['is_hidden' => true, 'updated_at' => now()]);
    }
};
