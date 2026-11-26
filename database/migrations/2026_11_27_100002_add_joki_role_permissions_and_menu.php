<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// Phase 3 / JOK-03: role Joki (penjoki), permission order joki, menu admin "Order Joki".
// Aditif: role & permission lama tidak diubah/dihapus.
return new class extends Migration
{
    private const PERMISSIONS = ['read joki/orders', 'update joki/orders'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_merge(['read joki'], self::PERMISSIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Penjoki: lihat menu joki & order yang ditugaskan kepadanya (bukan kelola)
        Role::findOrCreate('Joki', 'web')->givePermissionTo(['read joki', 'read joki/orders']);

        // Administrator mengelola order joki (Superuser otomatis lewat Gate::before)
        if ($admin = Role::where('name', 'Administrator')->where('guard_name', 'web')->first()) {
            $admin->givePermissionTo(['read joki', 'read joki/orders', 'update joki/orders']);
        }

        $parentId = DB::table('navigations')->where('url', 'joki')->whereNull('main_menu')->value('id');
        if (! $parentId) {
            $parentId = DB::table('navigations')->insertGetId([
                'name' => 'Master Joki Game', 'url' => 'joki', 'icon' => 'fas fa-gamepad',
                'main_menu' => null, 'sort' => 8, 'menu_heading' => 'MASTER JOKI GAME',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if (! DB::table('navigations')->where('url', 'joki/orders')->exists()) {
            DB::table('navigations')->insert([
                'name' => 'Order Joki', 'url' => 'joki/orders', 'icon' => 'fas fa-tasks',
                'main_menu' => $parentId, 'sort' => 2, 'menu_heading' => 'Order Joki',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('navigations')->where('url', 'joki/orders')->delete();
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();

        // Role Joki hanya dihapus bila tidak ada user yang memakainya
        $role = Role::where('name', 'Joki')->where('guard_name', 'web')->first();
        if ($role && $role->users()->count() === 0) {
            $role->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
