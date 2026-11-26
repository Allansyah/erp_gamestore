<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// Phase 5: menu Finance › "Laporan & KPI" (Administrator; Superuser via Gate::before). Aditif.
return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('read finance/report', 'web');
        Role::where('name', 'Administrator')->where('guard_name', 'web')->first()?->givePermissionTo('read finance/report');

        $parentId = DB::table('navigations')->where('url', 'finance')->whereNull('main_menu')->value('id');
        if ($parentId && ! DB::table('navigations')->where('url', 'finance/report')->exists()) {
            DB::table('navigations')->insert([
                'name' => 'Laporan & KPI', 'url' => 'finance/report', 'icon' => 'fas fa-chart-line', 'main_menu' => $parentId,
                'sort' => 3, 'menu_heading' => 'Laporan & KPI', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('navigations')->where('url', 'finance/report')->delete();
        Permission::where('name', 'read finance/report')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
