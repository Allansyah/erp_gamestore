<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StaffSecurity
{
    // Call with the user locked in a transaction.
    public static function revokeSessions(User $user): void
    {
        $user->forceFill([
            'remember_token' => Str::random(60),
            'staff_session_version' => $user->staff_session_version + 1,
        ])->save();

        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)->delete();
    }

    public static function resetTwoFactor(User $user, ?User $actor = null): void
    {
        DB::transaction(function () use ($user, $actor) {
            $target = User::lockForUpdate()->findOrFail($user->id);
            $target->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);

            self::revokeSessions($target);

            $entry = activity('akses')->performedOn($target);
            $entry = $actor ? $entry->causedBy($actor) : $entry->causedByAnonymous();
            $entry->log('2FA dinonaktifkan melalui reset');
        });
    }
}
