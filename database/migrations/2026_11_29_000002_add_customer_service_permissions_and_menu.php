<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// Phase 4: menu admin "Layanan Pelanggan" → Inbox Chat & Ulasan. Administrator diberi akses; Superuser via Gate::before.
// Penjoki TIDAK mendapat inbox: ia hanya bisa chat di order yang ditugaskan (dicek per percakapan). Aditif.
return new class extends Migration
{
    private const PERMISSIONS = ['read cx', 'read cx/chat', 'read cx/reviews', 'update cx/reviews'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }
        if ($admin = Role::where('name', 'Administrator')->where('guard_name', 'web')->first()) {
            $admin->givePermissionTo(self::PERMISSIONS);
        }

        $parentId = DB::table('navigations')->where('url', 'cx')->whereNull('main_menu')->value('id')
            ?? DB::table('navigations')->insertGetId([
                'name' => 'Layanan Pelanggan', 'url' => 'cx', 'icon' => 'fas fa-headset', 'main_menu' => null,
                'sort' => 9, 'menu_heading' => 'LAYANAN PELANGGAN', 'created_at' => now(), 'updated_at' => now(),
            ]);

        foreach ([['cx/chat', 'Inbox Chat', 'fas fa-comments', 1], ['cx/reviews', 'Ulasan', 'fas fa-star', 2]] as [$url, $name, $icon, $sort]) {
            if (! DB::table('navigations')->where('url', $url)->exists()) {
                DB::table('navigations')->insert([
                    'name' => $name, 'url' => $url, 'icon' => $icon, 'main_menu' => $parentId, 'sort' => $sort,
                    'menu_heading' => $name, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('navigations')->whereIn('url', ['cx/chat', 'cx/reviews'])->delete();
        DB::table('navigations')->where('url', 'cx')->whereNull('main_menu')->delete();
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
