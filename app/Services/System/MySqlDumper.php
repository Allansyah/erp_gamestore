<?php

namespace App\Services\System;

use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Dump database MySQL/MariaDB memakai binary `mysqldump`.
 * Password tidak pernah masuk ke argumen proses (dipakai env MYSQL_PWD) agar
 * tidak terlihat di daftar proses server.
 */
class MySqlDumper
{
    public function dump(string $target): void
    {
        $config = config('database.connections.mysql', []);

        if (($config['driver'] ?? 'mysql') !== 'mysql') {
            throw new RuntimeException('Backup hanya mendukung koneksi database MySQL/MariaDB.');
        }

        $binary = $this->binary();
        $handle = fopen($target, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Berkas backup tidak bisa dibuat di '.dirname($target).'.');
        }

        try {
            try {
                $this->run($binary, $this->arguments($config, true), $handle, $config);
            } catch (RuntimeException $e) {
                // Sebagian MariaDB tidak mengenal --no-tablespaces. Coba sekali lagi tanpa opsi itu.
                if (ftruncate($handle, 0) === false) {
                    throw $e;
                }
                rewind($handle);
                $this->run($binary, $this->arguments($config, false), $handle, $config);
            }
        } finally {
            fclose($handle);
        }
    }

    /** @return string[] */
    private function arguments(array $config, bool $withTablespacesOption): array
    {
        $arguments = [
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? '3306'),
            '--user='.($config['username'] ?? 'root'),
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--default-character-set=utf8mb4',
        ];

        if ($withTablespacesOption) {
            $arguments[] = '--no-tablespaces';
        }

        $arguments[] = $config['database'];

        return $arguments;
    }

    private function run(string $binary, array $arguments, $handle, array $config): void
    {
        $process = new Process(
            array_merge([$binary], $arguments),
            null,
            ['MYSQL_PWD' => (string) ($config['password'] ?? '')],
            null,
            (float) config('backup.timeout', 300),
        );

        $process->run(function ($type, $buffer) use ($handle): void {
            fwrite($handle, $buffer);
        });

        if (! $process->isSuccessful()) {
            $error = trim($process->getErrorOutput()) ?: 'mysqldump berhenti tanpa pesan kesalahan.';
            throw new RuntimeException('Backup database gagal: '.mb_substr($error, 0, 400));
        }
    }

    private function binary(): string
    {
        $configured = (string) config('backup.mysqldump', '');
        if ($configured !== '' && is_executable($configured)) {
            return $configured;
        }

        try {
            $process = Process::fromShellCommandline('command -v mysqldump');
            $process->run();
            $found = trim($process->getOutput());
            if ($found !== '' && is_executable($found)) {
                return $found;
            }
        } catch (Throwable) {
            // Lanjut ke daftar lokasi umum di bawah.
        }

        $candidates = [
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            '/opt/homebrew/bin/mysqldump',
            '/usr/local/mysql/bin/mysqldump',
            '/Applications/MAMP/Library/bin/mysqldump',
        ];

        foreach (glob('/Users/Shared/DBngin/mysql/*/bin/mysqldump') ?: [] as $path) {
            $candidates[] = $path;
        }

        foreach ($candidates as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        throw new RuntimeException('mysqldump tidak ditemukan. Isi BACKUP_MYSQLDUMP_PATH di .env (contoh: /usr/bin/mysqldump).');
    }
}
