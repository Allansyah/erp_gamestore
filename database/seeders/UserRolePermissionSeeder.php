<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserRolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Tanpa password default: pakai ADMIN_SEED_PASSWORD, atau digenerate acak (ditampilkan sekali)
        $plainPassword = env('ADMIN_SEED_PASSWORD') ?: Str::random(20);

        $default = [
            //'email_verified_at' => now(),
            'password' => Hash::make($plainPassword),
            //'remember_token' => Str::random(10),
        ];

        $admin = User::firstOrCreate(
            ['email' => 'administrator@gmail.com'],
            array_merge([
                'name' => 'administrator',
            ], $default)
        );

        if ($admin->wasRecentlyCreated && ! env('ADMIN_SEED_PASSWORD')) {
            $this->command?->warn("Password admin awal (simpan & segera ganti): {$plainPassword}");
        }

        // === CREATE ROLE ===
        $role_admin = Role::firstOrCreate(['name' => 'Administrator']);

        // === LIST PERMISSIONS ===
        $permissions = [
            'read dashboard',

            // FINANCE
            'read finance',

            'read konfigurasi',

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
            'trash master/warehouse',
            'restore master/warehouse',
            'destroy master/warehouse',

            // Master / Sales
            'read master/sales',
            'create master/sales',
            'update master/sales',
            'delete master/sales',

            // Master / Customer
            'read master/customer',
            'create master/customer',
            'update master/customer',
            'delete master/customer',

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
            'read joki/orders',
            'update joki/orders',
            'read joki/violations',
            'update joki/violations',
            'read finance/refunds',
            'update finance/refunds',
            'read konfigurasi/activity-log',
            'read finance/report',
            'read cx',
            'read cx/chat',
            'read cx/reviews',
            'update cx/reviews',

            // // Master / Product
            // 'read master/game',
            // 'create master/game',
            // 'update master/game',
            // 'delete master/game',
        ];

        foreach ($permissions as $item) {
            Permission::firstOrCreate(['name' => $item]);
        }

        // === GIVE ALL PERMISSIONS TO ROLE ===
        $role_admin->syncPermissions($permissions);

        // === ASSIGN ROLE TO USER ===
        $admin->assignRole('Administrator');
    }
}
