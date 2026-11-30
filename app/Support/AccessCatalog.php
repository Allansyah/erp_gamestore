<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class AccessCatalog
{
    public const FULL_ACCESS_ROLES = ['Superuser', 'Administrator'];

    public const ACTIONS = [
        'read' => 'Lihat',
        'create' => 'Tambah',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'manage' => 'Kelola',
    ];

    public const RETIRED_MODULES = [
        'master/branch', 'master/company', 'master/customer', 'master/customers',
        'master/driver', 'master/kategori-produk', 'master/produk', 'master/sales',
        'master/supplier', 'master/vehicle', 'master/warehouse', 'purchasing/invoice',
        'purchasing/order',
    ];

    public static function names(): Collection
    {
        return collect(config('access_modules'))->flatMap(
            fn ($module) => array_map(fn ($action) => $action.' '.$module['key'], $module['actions'])
        );
    }

    public static function describe(string $permission): array
    {
        [$action, $key] = array_pad(explode(' ', $permission, 2), 2, '');
        $module = config('access_modules.'.$key);

        return [
            'name' => $permission,
            'key' => $key,
            'module' => $module['label'] ?? ($key ?: $permission),
            'action' => self::ACTIONS[$action] ?? $action,
        ];
    }

    public static function sync(): int
    {
        $now = now();
        $created = DB::table('permissions')->insertOrIgnore(self::names()->map(fn ($name) => [
            'name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now,
        ])->all());

        self::grantFullAccess();

        return $created;
    }

    public static function grantFullAccess(?int $permissionId = null): void
    {
        $roles = DB::table('roles')->where('guard_name', 'web')->whereIn('name', self::FULL_ACCESS_ROLES)->pluck('id');
        $permissions = DB::table('permissions')->where('guard_name', 'web')
            ->when($permissionId, fn ($query) => $query->where('id', $permissionId))->pluck('id');

        foreach ($roles as $role) {
            foreach ($permissions->chunk(500) as $chunk) {
                DB::table('role_has_permissions')->insertOrIgnore(
                    $chunk->map(fn ($id) => ['permission_id' => $id, 'role_id' => $role])->all()
                );
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());
    }
}
