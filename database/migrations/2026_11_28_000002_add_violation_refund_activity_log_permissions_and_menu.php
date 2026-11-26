<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// Keputusan owner 2026-11-27: pelanggaran/ban penjoki, refund dan log aktivitas hanya untuk Superuser & Administrator.
// Superuser lolos lewat Gate::before; Administrator diberi izin di sini. Aditif.
return new class extends Migration
{
    private const PERMISSIONS = [
        'read joki/violations', 'update joki/violations',
        'read finance/refunds', 'update finance/refunds',
        'read konfigurasi/activity-log',
    ];

    // [url, nama, ikon, url induk, sort]
    private const MENUS = [
        ['joki/violations', 'Pelanggaran Penjoki', 'fas fa-user-slash', 'joki', 3],
        ['finance/refunds', 'Refund', 'fas fa-undo', 'finance', 2],
        ['konfigurasi/activity-log', 'Log Aktivitas', 'fas fa-history', 'konfigurasi', 6],
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        if ($admin = Role::where('name', 'Administrator')->where('guard_name', 'web')->first()) {
            $admin->givePermissionTo(self::PERMISSIONS);
        }

        foreach (self::MENUS as [$url, $name, $icon, $parentUrl, $sort]) {
            $parentId = DB::table('navigations')->where('url', $parentUrl)->whereNull('main_menu')->value('id');
            if ($parentId && ! DB::table('navigations')->where('url', $url)->exists()) {
                DB::table('navigations')->insert([
                    'name' => $name, 'url' => $url, 'icon' => $icon, 'main_menu' => $parentId,
                    'sort' => $sort, 'menu_heading' => $name, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('navigations')->whereIn('url', array_column(self::MENUS, 0))->delete();
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
