<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\Rules\Password;

/**
 * Aturan kekuatan password (keputusan owner 29-11-2026).
 * - Semua pengguna: minimal 8 karakter, wajib huruf dan angka (dipasang sebagai Password::defaults()).
 * - Superuser/Administrator: minimal 12 karakter, huruf besar & kecil, angka, dan simbol.
 * Password lama tetap berlaku sampai diganti; aturan berlaku saat daftar, ganti, dan reset password.
 */
class PasswordRules
{
    public const ADMIN_ROLES = ['Superuser', 'Administrator'];

    public static function standard(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    public static function admin(): Password
    {
        return Password::min(12)->mixedCase()->numbers()->symbols();
    }

    public static function for(?User $user): Password
    {
        return $user && $user->hasAnyRole(self::ADMIN_ROLES) ? self::admin() : self::standard();
    }
}
