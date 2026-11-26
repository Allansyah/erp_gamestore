<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

/**
 * Beri role Superuser (owner) ke user lewat CLI. Dipakai owner untuk akun sendiri
 * atau untuk memulihkan akses bila admin terkunci. Tidak bisa dipanggil dari web.
 */
class GrantSuperuser extends Command
{
    protected $signature = 'app:grant-superuser {email}';

    protected $description = 'Beri role Superuser ke user berdasarkan email (khusus owner)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('User tidak ditemukan.');
            return self::FAILURE;
        }

        if (! $this->confirm("Jadikan {$user->name} <{$user->email}> sebagai Superuser?")) {
            return self::FAILURE;
        }

        $user->assignRole(Role::findOrCreate('Superuser', 'web'));
        activity('akses')->performedOn($user)->withProperties(['role' => 'Superuser', 'via' => 'cli'])->log('role diberikan');
        $this->info('Role Superuser diberikan.');

        return self::SUCCESS;
    }
}
