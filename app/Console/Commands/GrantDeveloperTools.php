<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;

class GrantDeveloperTools extends Command
{
    protected $signature = 'dev:grant-tools {email}';

    protected $description = 'Beri izin halaman teknis langsung ke pengguna';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('User tidak ditemukan.');

            return self::FAILURE;
        }

        $user->givePermissionTo(Permission::findOrCreate('manage developer-tools', 'web'));
        activity('akses')->performedOn($user)->causedByAnonymous()
            ->withProperties(['permission' => 'manage developer-tools', 'via' => 'cli'])->log('Izin halaman teknis diberikan');
        $this->info('Izin halaman teknis diberikan.');

        return self::SUCCESS;
    }
}
