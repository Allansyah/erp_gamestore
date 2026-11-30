<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// Status sistem (Owner/Admin): izin baca + jalankan backup, dan menu di sidebar. Aditif.
return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['read', 'manage'] as $action) {
            Permission::findOrCreate($action.' konfigurasi/status-sistem', 'web');
        }

        Role::where('name', 'Administrator')->where('guard_name', 'web')->first()
            ?->givePermissionTo(['read konfigurasi/status-sistem', 'manage konfigurasi/status-sistem']);

        $parentId = DB::table('navigations')->where('url', 'konfigurasi')->whereNull('main_menu')->value('id');
        if ($parentId && ! DB::table('navigations')->where('url', 'konfigurasi/status-sistem')->exists()) {
            DB::table('navigations')->insert([
                'name' => 'Status Sistem',
                'url' => 'konfigurasi/status-sistem',
                'icon' => 'fas fa-heart-pulse',
                'main_menu' => $parentId,
                'sort' => 8,
                'menu_heading' => 'CONFIGURATION',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('navigations')->where('url', 'konfigurasi/status-sistem')->delete();

        Permission::whereIn('name', ['read konfigurasi/status-sistem', 'manage konfigurasi/status-sistem'])
            ->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
