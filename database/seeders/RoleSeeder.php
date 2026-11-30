<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles
        $superuser = Role::firstOrCreate(['name' => 'Superuser', 'guard_name' => 'web']);
        $admin     = Role::firstOrCreate(['name' => 'Administrator', 'guard_name' => 'web']);
        $manager   = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
        $sales     = Role::firstOrCreate(['name' => 'Sales', 'guard_name' => 'web']);
        // Role default pelanggan (tanpa permission admin) — Phase 0
        Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web']);
        // Penjoki (Phase 3): hanya order joki yang ditugaskan kepadanya
        Role::firstOrCreate(['name' => 'Joki', 'guard_name' => 'web'])
            ->syncPermissions(Permission::whereIn('name', ['read joki', 'read joki/orders'])->pluck('name')->toArray());


        /**
         * ============================
         *  SUPERUSER → ALL PERMISSIONS
         * ============================
         */
        $superuser->syncPermissions(
            Permission::all()->pluck('name')->toArray()
        );


        /**
         * ======================================================
         *  ADMINISTRATOR: Semua Permission Kecuali Konfigurasi
         * ======================================================
         */
        $admin->syncPermissions(
            Permission::whereNotIn('name', [
                // Konfigurasi Role
                'read konfigurasi/role',
                'create konfigurasi/role',
                'update konfigurasi/role',
                'delete konfigurasi/role',

                // Konfigurasi Menu
                'read konfigurasi/menu',
                'create konfigurasi/menu',
                'update konfigurasi/menu',
                'delete konfigurasi/menu',

                // Konfigurasi Permission
                'read konfigurasi/permissions',
                'create konfigurasi/permissions',
                'update konfigurasi/permissions',
                'delete konfigurasi/permissions',

                // Akses Role
                'read konfigurasi/akses-role',
                'update konfigurasi/akses-role',

                // User Management
                'read konfigurasi/user',
                'create konfigurasi/user',
                'update konfigurasi/user',
                'delete konfigurasi/user',

                'update store-settings',
            ])->pluck('name')->toArray()
        );


        /**
         * ======================
         *  MANAGER PERMISSIONS
         * ======================
         * Manager → read master + pembelian
         */
        $managerPermissions = Permission::where(function ($q) {
            $q->where('name', 'like', 'read master%')
                ->orWhere('name', 'like', 'read pembelian%')
                ->orWhere('name', 'like', '%dashboard%');
        })->pluck('name')->toArray();

        $manager->syncPermissions($managerPermissions);


        /**
         * ======================
         *  SALES PERMISSIONS
         * ======================
         * Sales hanya bisa akses:
         * - dashboard
         * - read master/produk
         * - read & create pelanggan (opsional)
         */
        $salesPermissions = Permission::whereIn('name', [
            'read dashboard',

            'read master/produk',
            'read master/kategori-produk',

            'read master/pelanggan',
            'create master/pelanggan', // opsional
            'update master/pelanggan', // opsional
        ])->pluck('name')->toArray();

        $sales->syncPermissions($salesPermissions);
    }
}
