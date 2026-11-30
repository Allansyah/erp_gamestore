<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        foreach (['transactions', 'joki_orders'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->json('policy_snapshot')->nullable());
        }

        $permission = Permission::findOrCreate('update store-settings', 'web');
        Role::where('name', 'Superuser')->where('guard_name', 'web')->first()?->givePermissionTo($permission);

        $parent = DB::table('navigations')->where('url', 'konfigurasi')->whereNull('main_menu')->value('id');
        if ($parent && ! DB::table('navigations')->where('url', 'konfigurasi/pengaturan-toko')->exists()) {
            DB::table('navigations')->insert([
                'name' => 'Pengaturan Toko', 'url' => 'konfigurasi/pengaturan-toko', 'icon' => 'fas fa-store',
                'main_menu' => $parent, 'sort' => 7, 'menu_heading' => 'Pengaturan Toko',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('navigations')->where('url', 'konfigurasi/pengaturan-toko')->delete();
        Permission::where('name', 'update store-settings')->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['transactions', 'joki_orders'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('policy_snapshot'));
        }

        Schema::dropIfExists('settings');
    }
};
