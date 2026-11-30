<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\StaffSecurity;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $signature = 'two-factor:reset {email}';

    protected $description = 'Reset 2FA akun staf dan cabut sesinya';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user?->isStaff()) {
            $this->error('Akun staf tidak ditemukan.');

            return self::FAILURE;
        }

        StaffSecurity::resetTwoFactor($user);
        $this->info('2FA direset dan sesi staf dicabut.');

        return self::SUCCESS;
    }
}
