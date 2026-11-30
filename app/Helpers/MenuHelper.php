<?php

use App\Models\Navigation;
use App\Support\AccessCatalog;
use Illuminate\Support\Collection;

if (! function_exists('getMenus')) {
    function getMenus()
    {
        $user = auth()->user();

        return visibleMenuTree(
            Navigation::with('subMenu')->whereNull('main_menu')->orderBy('sort')->orderBy('id')->get(),
            fn ($permission) => $user?->can($permission) ?? false,
            $user?->getRoleNames() ?? collect(),
        );
    }

    function visibleMenuTree(Collection $roots, callable $allows, Collection $roles): Collection
    {
        $configurationAccess = $roles->diff(['Joki', 'Customer'])->isNotEmpty();
        $fullAccess = $roles->intersect(AccessCatalog::FULL_ACCESS_ROLES)->isNotEmpty();

        $visible = function ($menu) use ($allows, $configurationAccess, $fullAccess) {
            $url = trim($menu->url, '/');
            if ($menu->is_hidden || (($url === 'konfigurasi' || str_starts_with($url, 'konfigurasi/')) && ! $configurationAccess)) {
                return false;
            }
            if (in_array($url, ['konfigurasi/user', 'konfigurasi/pengaturan-toko'], true) && ! $fullAccess) {
                return false;
            }

            return ($url !== 'konfigurasi/pengaturan-toko' || $allows('update store-settings'))
                && (! $menu->required_permission || $allows($menu->required_permission))
                && $allows('read '.$menu->url);
        };

        return $roots->filter($visible)->map(function ($root) use ($visible) {
            $children = $root->subMenu->filter($visible);
            if ($root->subMenu->isNotEmpty() && $children->isEmpty()) {
                return null;
            }

            return (clone $root)->setRelation('subMenu', $children);
        })->filter()->values();
    }
}
