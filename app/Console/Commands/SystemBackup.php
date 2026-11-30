<?php

namespace App\Console\Commands;

use App\Notifications\SystemNotification;
use App\Services\System\BackupManager;
use App\Support\Notify;
use Illuminate\Console\Command;
use Throwable;

/**
 * Backup database + retensi. Dijadwalkan harian lewat routes/console.php,
 * juga bisa dijalankan manual: php artisan system:backup
 */
class SystemBackup extends Command
{
    protected $signature = 'system:backup
        {--keep-days= : Simpan backup N hari terakhir (menimpa BACKUP_KEEP_DAYS)}';

    protected $description = 'Buat backup database dan hapus backup yang melewati batas retensi';

    public function handle(BackupManager $manager): int
    {
        $keepDays = $this->option('keep-days');

        try {
            $result = $manager->run($keepDays === null ? null : max(1, (int) $keepDays));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            try {
                activity('sistem')->event('backup_failed')->withProperties([
                    'error' => mb_substr($e->getMessage(), 0, 500),
                ])->log('Backup database gagal');
            } catch (Throwable) {
                // Pencatatan log tidak boleh menutupi error utama.
            }

            try {
                Notify::managers(new SystemNotification(
                    'system_backup_failed',
                    'Backup database gagal',
                    'Backup otomatis gagal: '.mb_substr($e->getMessage(), 0, 200),
                    route('system.status'),
                    false,
                    'backup-failed:'.now()->format('Y-m-d'),
                ));
            } catch (Throwable) {
                // Notifikasi bersifat pemberitahuan tambahan.
            }

            return self::FAILURE;
        }

        $this->info('Backup dibuat: '.$result['name'].' ('.$this->humanBytes($result['bytes']).')');
        $this->line('Lokasi: '.$result['path']);

        try {
            activity('sistem')->event('backup')->withProperties([
                'file' => $result['name'],
                'bytes' => $result['bytes'],
            ])->log('Backup database dibuat');
        } catch (Throwable) {
            // Backup tetap berhasil walau log aktivitas gagal ditulis.
        }

        return self::SUCCESS;
    }

    private function humanBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = max(0, $bytes);
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return number_format($value, $unit === 0 ? 0 : 1, ',', '.').' '.$units[$unit];
    }
}
