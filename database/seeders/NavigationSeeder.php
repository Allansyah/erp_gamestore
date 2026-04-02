<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NavigationSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('navigations')->truncate();

        $menus = [

            // DASHBOARD
            [
                'name' => 'Dashboard',
                'url'  => 'dashboard',
                'icon' => 'fas fa-home',
                'menu_heading' => 'MAIN MENU',
                'parent' => null,
                'sort' => 1,
                'permission' => 'read dashboard'
            ],

            // CONFIGURATION (parent)
            [
                'name' => 'Configuration',
                'url'  => 'konfigurasi',
                'icon' => 'fas fa-tools',
                'menu_heading' => 'CONFIGURATION',
                'parent' => null,
                'sort' => 2,
                'permission' => 'read configuration'
            ],
            [
                'name' => 'Roles',
                'url' => 'konfigurasi/role',
                'icon' => 'fas fa-user-shield',
                'menu_heading' => 'CONFIGURATION',
                'parent' => 'Configuration',
                'sort' => 1,
                'permission' => 'read konfigurasi/role'
            ],
            [
                'name' => 'Permissions',
                'url' => 'konfigurasi/permissions',
                'icon' => 'fas fa-key',
                'menu_heading' => 'CONFIGURATION',
                'parent' => 'Configuration',
                'sort' => 2,
                'permission' => 'read konfigurasi/permissions'
            ],
            [
                'name' => 'Menu',
                'url' => 'konfigurasi/menu',
                'icon' => 'fas fa-list',
                'menu_heading' => 'CONFIGURATION',
                'parent' => 'Configuration',
                'sort' => 3,
                'permission' => 'read konfigurasi/menu'
            ],
            [
                'name' => 'Role Access',
                'url' => 'konfigurasi/akses-role',
                'icon' => 'fas fa-user-lock',
                'menu_heading' => 'CONFIGURATION',
                'parent' => 'Configuration',
                'sort' => 4,
                'permission' => 'read konfigurasi/akses-role'
            ],
            [
                'name' => 'Users',
                'url' => 'konfigurasi/user',
                'icon' => 'fas fa-users',
                'menu_heading' => 'CONFIGURATION',
                'parent' => 'Configuration',
                'sort' => 5,
                'permission' => 'read konfigurasi/user'
            ],

            // MASTER DATA (parent)
            [
                'name' => 'Master Data',
                'url'  => 'master',
                'icon' => 'fas fa-database',
                'menu_heading' => 'MASTER DATA',
                'parent' => null,
                'sort' => 3,
                'permission' => 'read master'
            ],
            [
                'name' => 'Product Category',
                'url' => 'master/kategori-produk',
                'icon' => 'fas fa-tags',
                'menu_heading' => 'MASTER DATA',
                'parent' => 'Master Data',
                'sort' => 6,
                'permission' => 'read master/kategori-produk'
            ],
            [
                'name' => 'Product',
                'url' => 'master/produk',
                'icon' => 'fas fa-tags',
                'menu_heading' => 'MASTER DATA',
                'parent' => 'Master Data',
                'sort' => 6,
                'permission' => 'read master/produk'
            ],



            // akun (parent)
            [
                'name' => 'Purchasing',
                'url' => 'purchasing',
                'icon' => 'fas fa-shopping-cart',
                'menu_heading' => 'TRANSACTIONS',
                'parent' => null,
                'sort' => 4,
                'permission' => 'read purchasing'
            ],
            [
                'name' => 'Purchase Orders',
                'url' => 'purchasing/order',
                'icon' => 'fas fa-receipt',
                'menu_heading' => 'TRANSACTIONS',
                'parent' => 'Purchasing',
                'sort' => 1,
                'permission' => 'read purchasing/order'
            ],
            [
                'name' => 'Purchase Invoices',
                'url' => 'purchasing/invoice',
                'icon' => 'fas fa-file-invoice-dollar',
                'menu_heading' => 'TRANSACTIONS',
                'parent' => 'Purchasing',
                'sort' => 2,
                'permission' => 'read purchasing/invoice'
            ],


            // MASTER GAME (parent)
            [
                'name' => 'Master Game',
                'url'  => 'game',
                'icon' => 'fas fa-gamepad',
                'menu_heading' => 'MASTER GAME',
                'parent' => null,
                'sort' => 5,
                'permission' => 'read game'
            ],
            [
                'name' => 'Game Category',
                'url' => 'game/kategori-game',
                'icon' => 'fas fa-list',
                'menu_heading' => 'MASTER GAME',
                'parent' => 'Master Game',
                'sort' => 1,
                'permission' => 'read game/kategori-game'
            ],
            [
                'name' => 'Jenis Akun',
                'url' => 'game/master-game-akun',
                'icon' => 'fas fa-gamepad',
                'menu_heading' => 'Jenis Akun',
                'parent' => 'Master Game',
                'sort' => 2,
                'permission' => 'read game/master-game-akun'
            ],
            [
                'name' => 'Server',
                'url' => 'game/master-server',
                'icon' => 'fas fa-gamepad',
                'menu_heading' => 'Server',
                'parent' => 'Master Game',
                'sort' => 3,
                'permission' => 'read game/master-server'
            ],
            [
                'name' => 'Character',
                'url' => 'game/master-character',
                'icon' => 'fas fa-gamepad',
                'menu_heading' => 'Character',
                'parent' => 'Master Game',
                'sort' => 4,
                'permission' => 'read game/master-character'
            ],
            [
                'name' => 'Profile Chrome',
                'url' => 'game/master-profile-chrome',
                'icon' => 'fas fa-profile',
                'menu_heading' => 'Profile Chrome',
                'parent' => 'Master Game',
                'sort' => 5,
                'permission' => 'read game/master-profile-chrome'
            ],

            [
                'name' => 'Master Jual Akun',
                'url'  => 'jual',
                'icon' => 'fas fa-gamepad',
                'menu_heading' => 'MASTER JUAL AKUN',
                'parent' => null,
                'sort' => 6,
                'permission' => 'read jual'
            ],
            [
                'name' => 'My Account (Stock)',
                'url' => 'jual/my-account',
                'icon' => 'fas fa-list',
                'menu_heading' => 'My Account (Stock)',
                'parent' => 'Master Jual Akun',
                'sort' => 1,
                'permission' => 'read jual/my-account'
            ],



            [
                'name' => 'Master Joki Game',
                'url'  => 'joki',
                'icon' => 'fas fa-gamepad',
                'menu_heading' => 'MASTER JOKI GAME',
                'parent' => null,
                'sort' => 7,
                'permission' => 'read joki'
            ],
            [
                'name' => 'Master Joki',
                'url' => 'joki/master-joki',
                'icon' => 'fas fa-list',
                'menu_heading' => 'Master Joki',
                'parent' => 'Master Joki Game',
                'sort' => 1,
                'permission' => 'read joki/master-joki'
            ],
            // master game
            // [
            //     'name' => 'Master Game',
            //     'url'  => 'game',
            //     'icon' => 'fas fa-gamepad',
            //     'menu_heading' => 'MASTER GAME',
            //     'parent' => null,
            //     'sort' => 5,
            //     'permission' => 'read game'
            // ],
            // [
            //     'name' => 'Game Category',
            //     'url' => 'game/kategori-game',
            //     'icon' => 'fas fa-gamepad',
            //     'menu_heading' => 'GAME CATEGORY',
            //     'parent' => 'Master Game',
            //     'sort' => 1,
            //     'permission' => 'read game/kategori-game'
            // ],
            // [
            //     'name' => 'Master Data',
            //     'url'  => 'master',
            //     'icon' => 'fas fa-database',
            //     'menu_heading' => 'MASTER DATA',
            //     'parent' => null,
            //     'sort' => 3,
            //     'permission' => 'read master'
            // ],
            // [
            //     'name' => 'Product Category',
            //     'url' => 'master/kategori-produk',
            //     'icon' => 'fas fa-tags',
            //     'menu_heading' => 'MASTER DATA',
            //     'parent' => 'Master Data',
            //     'sort' => 6,
            //     'permission' => 'read master/kategori-produk'
            // ],
            // [
            //     'name' => 'Product',
            //     'url' => 'master/produk',
            //     'icon' => 'fas fa-tags',
            //     'menu_heading' => 'MASTER DATA',
            //     'parent' => 'Master Data',
            //     'sort' => 6,
            //     'permission' => 'read master/produk'
            // ],
        ];

        $navIds = [];

        foreach ($menus as $menu) {

            $parentId = null;

            if ($menu['parent']) {
                $parentId = $navIds[$menu['parent']] ?? null;
            }

            $id = DB::table('navigations')->insertGetId([
                'name' => $menu['name'],
                'url' => $menu['url'],
                'icon' => $menu['icon'],
                'menu_heading' => $menu['menu_heading'],
                'main_menu' => $parentId,
                'sort' => $menu['sort'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $navIds[$menu['name']] = $id;
        }
    }
}
