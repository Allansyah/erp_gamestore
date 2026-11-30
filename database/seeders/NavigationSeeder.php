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

            // FINANCE
            [
                'name' => 'Finance',
                'url'  => 'finance',
                'icon' => 'fas fa-wallet',
                'menu_heading' => 'FINANCE',
                'parent' => null,
                'sort' => 2,
                'permission' => 'read finance'
            ],
            [
                'name' => 'Transaksi & Keuangan',
                'url' => 'finance',
                'icon' => 'fas fa-file-invoice-dollar',
                'menu_heading' => 'FINANCE',
                'parent' => 'Finance',
                'sort' => 1,
                'permission' => 'read finance'
            ],

            // CONFIGURATION (parent)
            [
                'name' => 'Configuration',
                'url'  => 'konfigurasi',
                'icon' => 'fas fa-tools',
                'menu_heading' => 'CONFIGURATION',
                'parent' => null,
                'sort' => 3,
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
                'name' => 'Pengaturan Toko',
                'url' => 'konfigurasi/pengaturan-toko',
                'icon' => 'fas fa-store',
                'menu_heading' => 'Pengaturan Toko',
                'parent' => 'Configuration',
                'sort' => 7,
                'permission' => 'update store-settings'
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

            // MASTER GAME (parent)
            [
                'name' => 'Master Game',
                'url'  => 'game',
                'icon' => 'fas fa-gamepad',
                'menu_heading' => 'MASTER GAME',
                'parent' => null,
                'sort' => 6,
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
                'sort' => 7,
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
                'sort' => 8,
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
            [
                'name' => 'Order Joki',
                'url' => 'joki/orders',
                'icon' => 'fas fa-tasks',
                'menu_heading' => 'Order Joki',
                'parent' => 'Master Joki Game',
                'sort' => 2,
                'permission' => 'read joki/orders'
            ],
            [
                'name' => 'Pelanggaran Penjoki',
                'url' => 'joki/violations',
                'icon' => 'fas fa-user-slash',
                'menu_heading' => 'Pelanggaran Penjoki',
                'parent' => 'Master Joki Game',
                'sort' => 3,
                'permission' => 'read joki/violations'
            ],
            [
                'name' => 'Refund',
                'url' => 'finance/refunds',
                'icon' => 'fas fa-undo',
                'menu_heading' => 'Refund',
                'parent' => 'Finance',
                'sort' => 2,
                'permission' => 'read finance/refunds'
            ],
            [
                'name' => 'Log Aktivitas',
                'url' => 'konfigurasi/activity-log',
                'icon' => 'fas fa-history',
                'menu_heading' => 'Log Aktivitas',
                'parent' => 'Configuration',
                'sort' => 6,
                'permission' => 'read konfigurasi/activity-log'
            ],
            [
                'name' => 'Laporan & KPI',
                'url' => 'finance/report',
                'icon' => 'fas fa-chart-line',
                'menu_heading' => 'Laporan & KPI',
                'parent' => 'Finance',
                'sort' => 3,
                'permission' => 'read finance/report'
            ],
            [
                'name' => 'Layanan Pelanggan',
                'url' => 'cx',
                'icon' => 'fas fa-headset',
                'menu_heading' => 'LAYANAN PELANGGAN',
                'parent' => null,
                'sort' => 9,
                'permission' => 'read cx'
            ],
            [
                'name' => 'Inbox Chat',
                'url' => 'cx/chat',
                'icon' => 'fas fa-comments',
                'menu_heading' => 'Inbox Chat',
                'parent' => 'Layanan Pelanggan',
                'sort' => 1,
                'permission' => 'read cx/chat'
            ],
            [
                'name' => 'Ulasan',
                'url' => 'cx/reviews',
                'icon' => 'fas fa-star',
                'menu_heading' => 'Ulasan',
                'parent' => 'Layanan Pelanggan',
                'sort' => 2,
                'permission' => 'read cx/reviews'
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
