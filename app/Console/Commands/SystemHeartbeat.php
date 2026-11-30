<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Denyut penjadwal: ditulis tiap menit oleh schedule:run.
 * Halaman Status Sistem memakai waktu berkas ini untuk memastikan cron hidup.
 */
class SystemHeartbeat extends Command
{
    protected $signature = 'system:heartbeat';

    protected $description = 'Catat denyut penjadwal untuk pemantauan status sistem';

    public function handle(): int
    {
        $path = storage_path('framework/system-heartbeat');
        File::ensureDirectoryExists(dirname($path));
        file_put_contents($path, now()->toIso8601String());

        return self::SUCCESS;
    }
}
