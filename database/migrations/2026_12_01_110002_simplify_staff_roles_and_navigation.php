<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const ROLES = ['Manager', 'Sales'];

    private const TECHNICAL_MENUS = [
        'konfigurasi/role', 'konfigurasi/permissions', 'konfigurasi/menu', 'konfigurasi/akses-role',
    ];

    public function up(): void
    {
        [$detached, $disabled] = DB::transaction(function () {
            $roleIds = DB::table('roles')->whereIn('name', self::ROLES)->pluck('id');
            $users = DB::table('model_has_roles')->where('model_type', (new User)->getMorphClass())
                ->whereIn('role_id', $roleIds)->distinct()->pluck('model_id');

            $onlyRetired = $users->diff(DB::table('model_has_roles')
                ->where('model_type', (new User)->getMorphClass())
                ->whereIn('model_id', $users)->whereNotIn('role_id', $roleIds)->pluck('model_id'));

            DB::table('users')->whereIn('id', $onlyRetired)->update([
                'is_active' => false,
                'staff_session_version' => DB::raw('staff_session_version + 1'),
                'remember_token' => null,
            ]);

            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
                ->whereIn('user_id', $onlyRetired)->delete();

            // Foreign keys remove role_has_permissions and model_has_roles for retired roles.
            DB::table('roles')->whereIn('id', $roleIds)->delete();

            DB::table('permissions')->insertOrIgnore([
                'name' => 'manage developer-tools', 'guard_name' => 'web',
                'created_at' => now(), 'updated_at' => now(),
            ]);

            DB::table('navigations')->whereIn('url', self::TECHNICAL_MENUS)->update(['is_hidden' => true]);
            DB::table('navigations')->where('url', 'konfigurasi/user')->update([
                'name' => 'Kelola Staf', 'updated_at' => now(),
            ]);

            return [$users->count(), $onlyRetired->count()];
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Log::info('Peran Manager dan Sales dihapus', ['users_detached' => $detached, 'users_disabled' => $disabled]);
    }

    public function down(): void
    {
        DB::transaction(function () {
            foreach (self::ROLES as $name) {
                DB::table('roles')->insertOrIgnore([
                    'name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('permissions')->where('name', 'manage developer-tools')->where('guard_name', 'web')->delete();
            DB::table('navigations')->where('url', 'konfigurasi/user')->update(['name' => 'Users', 'updated_at' => now()]);

            DB::table('navigations')->whereIn('url', self::TECHNICAL_MENUS)->update(['is_hidden' => false]);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
