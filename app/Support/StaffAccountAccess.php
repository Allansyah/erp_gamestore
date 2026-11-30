<?php

namespace App\Support;

use App\Models\User;

class StaffAccountAccess
{
    public static function blockedReason(User $actor, User $target, string $action, int $activeOwners): ?string
    {
        if ($target->hasRole('Superuser') && ! $actor->hasRole('Superuser')) {
            return 'Hanya Owner yang dapat mengubah akun Owner';
        }

        if ($actor->is($target) && in_array($action, ['disable', 'role', 'delete', 'reset-two-factor'], true)) {
            return 'Anda tidak dapat mengubah akun sendiri';
        }

        if ($target->hasRole('Superuser') && $target->isActive() && $activeOwners <= 1
            && in_array($action, ['disable', 'role', 'delete'], true)) {
            return 'Owner aktif terakhir harus dipertahankan';
        }

        return null;
    }

    public static function activeOwners(): int
    {
        return User::role('Superuser')->active()->count();
    }
}
