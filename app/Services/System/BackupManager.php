<?php

namespace App\Services\System;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Membuat, mendaftar, dan meretensi berkas backup database.
 * Dumper bisa diganti lewat constructor agar mudah diuji tanpa mysqldump.
 */
class BackupManager
{
    private const PREFIX = 'mandor_';

    public function __construct(private ?Closure $dumper = null)
    {
    }

    /**
     * @return array{path: string, name: string, bytes: int, created_at: Carbon}
     */
    public function run(?int $keepDays = null): array
    {
        $directory = $this->directory();
        File::ensureDirectoryExists($directory, 0700, true);

        $target = $directory.'/'.self::PREFIX.now()->timezone((string) config('backup.timezone', 'Asia/Jakarta'))->format('Ymd_His').'.sql';
        $temp = $target.'.tmp';

        try {
            if ($this->dumper) {
                ($this->dumper)($temp);
            } else {
                (new MySqlDumper)->dump($temp);
            }

            if (! is_file($temp) || filesize($temp) === 0) {
                throw new RuntimeException('Berkas backup kosong. Periksa akses mysqldump dan kredensial database.');
            }

            if (! rename($temp, $target)) {
                throw new RuntimeException('Berkas backup gagal dipindahkan ke '.$target.'.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }

        $this->prune($keepDays);

        return [
            'path' => $target,
            'name' => basename($target),
            'bytes' => (int) filesize($target),
            'created_at' => Carbon::createFromTimestamp((int) filemtime($target)),
        ];
    }

    /**
     * Daftar backup terbaru lebih dulu.
     *
     * @return Collection<int, array{name: string, path: string, bytes: int, modified_at: Carbon}>
     */
    public function files(): Collection
    {
        $directory = $this->directory();
        if (! is_dir($directory)) {
            return collect();
        }

        return collect(File::files($directory))
            ->filter(fn ($file) => $file->getExtension() === 'sql')
            ->map(fn ($file) => [
                'name' => $file->getFilename(),
                'path' => $file->getPathname(),
                'bytes' => $file->getSize(),
                'modified_at' => Carbon::createFromTimestamp($file->getMTime()),
            ])
            ->sortByDesc(fn ($file) => $file['modified_at']->getTimestamp())
            ->values();
    }

    public function directory(): string
    {
        return rtrim((string) config('backup.path'), DIRECTORY_SEPARATOR);
    }

    public function keepDays(): int
    {
        return max(1, (int) config('backup.keep_days', 14));
    }

    /** Hapus backup lebih tua dari batas retensi, tetapi selalu sisakan yang terbaru. */
    public function prune(?int $keepDays = null): int
    {
        $days = max(1, $keepDays ?? $this->keepDays());
        $cutoff = now()->subDays($days)->getTimestamp();
        $files = $this->files()->values();
        $files->shift(); // backup terbaru selalu disimpan
        $deleted = 0;

        foreach ($files as $file) {
            if ($file['modified_at']->getTimestamp() < $cutoff && @unlink($file['path'])) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
