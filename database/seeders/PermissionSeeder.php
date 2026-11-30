<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'read dashboard',

            // FINANCE
            'read finance',
            'update finance', // refund manual (Phase 1 / PAY-06)

            // TOP-UP (Ditusi admin) — Phase 0
            'read topup',
            'update topup',

            'read konfigurasi',
            'manage developer-tools',

            'read konfigurasi/role',
            'create konfigurasi/role',
            'update konfigurasi/role',
            'delete konfigurasi/role',

            'read konfigurasi/permissions',
            'create konfigurasi/permissions',
            'update konfigurasi/permissions',
            'delete konfigurasi/permissions',

            'read konfigurasi/menu',
            'create konfigurasi/menu',
            'update konfigurasi/menu',
            'delete konfigurasi/menu',

            'read konfigurasi/akses-role',
            'update konfigurasi/akses-role',

            'read konfigurasi/user',
            'create konfigurasi/user',
            'update konfigurasi/user',
            'delete konfigurasi/user',

            // Master
            'read master',

            'read master/company',
            'create master/company',
            'update master/company',
            'delete master/company',

            'read master/branch',
            'create master/branch',
            'update master/branch',
            'delete master/branch',

            'read master/warehouse',
            'create master/warehouse',
            'update master/warehouse',
            'delete master/warehouse',

            // Master / Sales
            'read master/sales',
            'create master/sales',
            'update master/sales',
            'delete master/sales',

            // Master / Customer
            'read master/customers',
            'create master/customers',
            'update master/customers',
            'delete master/customers',

            // Master / Supplier
            'read master/supplier',
            'create master/supplier',
            'update master/supplier',
            'delete master/supplier',

            // Master / Vehicle
            'read master/vehicle',
            'create master/vehicle',
            'update master/vehicle',
            'delete master/vehicle',

            // Master / Driver
            'read master/driver',
            'create master/driver',
            'update master/driver',
            'delete master/driver',

            // Master / Product
            'read master/produk',
            'create master/produk',
            'update master/produk',
            'delete master/produk',

            // Master / Product Category
            'read master/kategori-produk',
            'create master/kategori-produk',
            'update master/kategori-produk',
            'delete master/kategori-produk',


            // Purchasing
            'read purchasing',

            // Purchasing / Orders
            'read purchasing/order',
            'create purchasing/order',
            'update purchasing/order',
            'delete purchasing/order',

            // Purchasing / Invoice
            'read purchasing/invoice',
            'create purchasing/invoice',
            'update purchasing/invoice',
            'delete purchasing/invoice',


            // MASTER GAME

            'read game',
            'read game/kategori-game',
            'create game/kategori-game',
            'update game/kategori-game',
            'delete game/kategori-game',



            'read game/master-game-akun',
            'create game/master-game-akun',
            'update game/master-game-akun',
            'delete game/master-game-akun',

            'read game/master-server',
            'create game/master-server',
            'update game/master-server',
            'delete game/master-server',

            'read game/master-character',
            'create game/master-character',
            'update game/master-character',
            'delete game/master-character',

            'read game/master-profile-chrome',
            'create game/master-profile-chrome',
            'update game/master-profile-chrome',
            'delete game/master-profile-chrome',





            // MASTER akun
            'read jual',

            'read jual/my-account',
            'create jual/my-account',
            'update jual/my-account',
            'delete jual/my-account',


            'read joki',

            'read joki/master-joki',
            'create joki/master-joki',
            'update joki/master-joki',
            'delete joki/master-joki',

            // Order joki (Phase 3): read = penjoki (order yang ditugaskan), update = kelola semua order
            'read joki/orders',
            'update joki/orders',

            // Pelanggaran/ban penjoki, refund, log aktivitas — Superuser & Administrator (keputusan owner 2026-11-27)
            'read joki/violations',
            'update joki/violations',
            'read finance/refunds',
            'update finance/refunds',
            'read konfigurasi/activity-log',

            // Layanan pelanggan (Phase 4): inbox chat & moderasi ulasan
            'read finance/report',
            'read cx',
            'read cx/chat',
            'read cx/reviews',
            'update cx/reviews',



            // Master / Product
            // 'read master/game',
            // 'create master/game',
            // 'update master/game',
            // 'delete master/game',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }
        //
    }
}
