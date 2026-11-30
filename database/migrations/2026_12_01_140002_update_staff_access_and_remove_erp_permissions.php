<?php

use App\Support\AccessCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const MENUS = ['role', 'permissions', 'menu', 'akses-role', 'user', 'pengaturan-toko', 'activity-log'];

    public function up(): void
    {
        DB::transaction(function () {
            $menus = DB::table('navigations')->get();
            $obsolete = $menus->filter(fn ($menu) => in_array(trim($menu->url, '/'), AccessCatalog::RETIRED_MODULES, true));
            DB::table('navigations')->whereIn('main_menu', $obsolete->pluck('id'))->update(['main_menu' => null]);
            DB::table('navigations')->whereIn('id', $obsolete->pluck('id'))->delete();

            $retired = AccessCatalog::RETIRED_MODULES;
            foreach (['master', 'purchasing'] as $parent) {
                $parents = $menus->filter(fn ($menu) => trim($menu->url, '/') === $parent);
                $otherMenuUsesParent = $menus->whereNotIn('id', $obsolete->pluck('id'))->contains(fn ($menu) =>
                    $parents->pluck('id')->contains($menu->main_menu) || $menu->required_permission === 'read '.$parent
                );
                if (! $otherMenuUsesParent) {
                    DB::table('navigations')->whereIn('id', $parents->pluck('id'))->delete();
                    $retired[] = $parent;
                }
            }

            $permissions = DB::table('permissions')->get()->filter(fn ($permission) =>
                in_array(explode(' ', $permission->name, 2)[1] ?? '', $retired, true)
            );
            if ($permissions->isNotEmpty()) {
                DB::table('retired_erp_permissions')->insertOrIgnore($permissions->map(fn ($permission) => [
                    'name' => $permission->name, 'guard_name' => $permission->guard_name,
                    'created_at' => $permission->created_at, 'updated_at' => $permission->updated_at,
                ])->all());
                DB::table('permissions')->whereIn('id', $permissions->pluck('id'))->delete();
            }

            foreach (AccessCatalog::FULL_ACCESS_ROLES as $role) {
                DB::table('roles')->insertOrIgnore([
                    'name' => $role, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('navigations')->whereIn('url', array_map(fn ($page) => 'konfigurasi/'.$page, self::MENUS))
                ->update(['is_hidden' => false]);
            DB::table('navigations')->where('url', 'konfigurasi/pengaturan-toko')
                ->whereNull('required_permission')->update(['required_permission' => 'update store-settings']);

            $this->addMissingConfigurationMenus();

            AccessCatalog::sync();
        });
    }

    private function addMissingConfigurationMenus(): void
    {
        $parent = DB::table('navigations')->whereNull('main_menu')->where('url', 'konfigurasi')->value('id');
        if (! $parent) {
            return;
        }

        $manifest = json_decode(file_get_contents(database_path('data/access.json')), true, flags: JSON_THROW_ON_ERROR);
        $pages = array_map(fn ($page) => 'konfigurasi/'.$page, self::MENUS);
        foreach ($manifest['navigations'] as $menu) {
            if (! in_array($menu['url'], $pages, true) || DB::table('navigations')->where('url', $menu['url'])->exists()) {
                continue;
            }

            DB::table('navigations')->insert([
                'name' => $menu['name'], 'url' => $menu['url'], 'icon' => $menu['icon'],
                'main_menu' => $parent, 'sort' => $menu['sort'], 'menu_heading' => $menu['menu_heading'],
                'created_at' => now(), 'updated_at' => now(),
                'required_permission' => $menu['url'] === 'konfigurasi/pengaturan-toko' ? 'update store-settings' : null,
            ]);
        }
    }

    public function down(): void
    {
        DB::transaction(function () {
            DB::table('retired_erp_permissions')->orderBy('name')->chunk(500, function ($permissions) {
                DB::table('permissions')->insertOrIgnore($permissions->map(fn ($permission) => (array) $permission)->all());
            });
            DB::table('retired_erp_permissions')->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
