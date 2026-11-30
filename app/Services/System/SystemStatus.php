<?php

namespace App\Services\System;

use App\Support\StoreSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ringkasan kesehatan sistem untuk halaman Status Sistem (Owner/Admin).
 * Setiap bagian dibungkus try/catch supaya satu pemeriksaan gagal tidak
 * membuat seluruh halaman error.
 */
class SystemStatus
{
    public static function snapshot(): array
    {
        $sections = [
            self::application(),
            self::database(),
            self::queue(),
            self::scheduler(),
            self::storage(),
            self::mail(),
            self::backup(),
            self::payments(),
        ];

        $statuses = collect($sections)->flatMap(fn ($section) => $section['checks'])->pluck('status');

        return [
            'overall' => $statuses->contains('fail') ? 'fail' : ($statuses->contains('warn') ? 'warn' : 'ok'),
            'sections' => $sections,
            'generated_at' => now(),
        ];
    }

    private static function application(): array
    {
        return self::section('app', 'Aplikasi', 'Versi, lingkungan, dan mode perawatan.', function () {
            $debug = (bool) config('app.debug');
            $production = app()->environment('production');
            $until = StoreSettings::get('maintenance.until');
            $maintenance = $until ? Carbon::parse($until) : null;
            $maintenanceActive = $maintenance?->isFuture() ?? false;

            return [
                self::check('Laravel', app()->version()),
                self::check('PHP', PHP_VERSION, version_compare(PHP_VERSION, '8.2.0', '>=') ? 'ok' : 'warn',
                    version_compare(PHP_VERSION, '8.2.0', '>=') ? null : 'Disarankan PHP 8.2 atau lebih baru.'),
                self::check('Lingkungan', app()->environment()),
                self::check('Mode debug', $debug ? 'Aktif' : 'Mati', $debug && $production ? 'fail' : 'ok',
                    $debug && $production ? 'Matikan APP_DEBUG di server produksi agar detail error tidak terbuka.' : null),
                self::check('Zona waktu', (string) config('app.timezone')),
                self::check('Mode perawatan', $maintenanceActive ? 'Aktif sampai '.$maintenance->format('d/m/Y H:i') : 'Nonaktif',
                    $maintenanceActive ? 'warn' : 'ok',
                    $maintenanceActive ? 'Toko sedang ditutup sementara untuk pembeli.' : null),
            ];
        });
    }

    private static function database(): array
    {
        return self::section('database', 'Database', 'Koneksi, ukuran, dan migrasi tertunda.', function () {
            DB::select('select 1');

            $info = DB::selectOne(
                'select round(sum(data_length + index_length) / 1024 / 1024, 2) as mb, count(*) as tables
                 from information_schema.tables where table_schema = database()'
            );

            $pending = count(app('migrator')->getPendingMigrations());

            return [
                self::check('Koneksi', 'Tersambung'),
                self::check('Ukuran data', number_format((float) ($info->mb ?? 0), 2, ',', '.').' MB'),
                self::check('Jumlah tabel', (string) ($info->tables ?? 0)),
                self::check('Migrasi tertunda', (string) $pending, $pending === 0 ? 'ok' : 'warn',
                    $pending === 0 ? null : 'Jalankan php artisan migrate --force di server.'),
            ];
        });
    }

    private static function queue(): array
    {
        return self::section('queue', 'Antrean & Email', 'Pekerjaan menunggu, gagal, dan email gagal.', function () {
            $connection = (string) config('queue.default');
            $checks = [self::check('Koneksi antrean', $connection)];

            if ($connection === 'database') {
                $pending = DB::table('jobs')->count();
                $failed = DB::table('failed_jobs')->count();
                $oldest = DB::table('jobs')->min('created_at');
                $age = $oldest ? now()->timestamp - (int) $oldest : null;

                $checks[] = self::check('Menunggu diproses', $pending.' pekerjaan', $pending > 100 ? 'warn' : 'ok',
                    $pending > 100 ? 'Antrean menumpuk. Pastikan queue worker berjalan.' : null);
                $checks[] = self::check('Gagal', $failed.' pekerjaan', $failed > 0 ? 'warn' : 'ok',
                    $failed > 0 ? 'Periksa dengan php artisan queue:failed lalu queue:retry.' : null);
                $checks[] = self::check('Pekerjaan tertua', $age === null ? '—' : self::duration($age),
                    $age !== null && $age > 3600 ? 'warn' : 'ok',
                    $age !== null && $age > 3600 ? 'Ada pekerjaan menunggu lebih dari 1 jam.' : null);

                $mailFailed = DB::table('failed_jobs')
                    ->where(fn ($query) => $query->where('payload', 'like', '%Mail%')->orWhere('payload', 'like', '%Notification%'))
                    ->count();
                $checks[] = self::check('Email gagal', $mailFailed.' pekerjaan', $mailFailed > 0 ? 'warn' : 'ok',
                    $mailFailed > 0 ? 'Email tidak terkirim. Cek kredensial SMTP lalu kirim ulang dari antrean gagal.' : null);
            } else {
                $checks[] = self::check('Pemroses', 'Tidak diperiksa untuk koneksi '.$connection.'.', 'warn',
                    'Halaman ini memeriksa detail antrean hanya untuk QUEUE_CONNECTION=database.');
            }

            return $checks;
        });
    }

    private static function scheduler(): array
    {
        return self::section('scheduler', 'Penjadwal (Cron)', 'Denyut tugas terjadwal tiap menit.', function () {
            $path = storage_path('framework/system-heartbeat');

            if (! is_file($path)) {
                return [self::check('Denyut terakhir', 'Belum pernah', 'fail',
                    'Pasang cron: * * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1')];
            }

            $age = max(0, now()->timestamp - (int) filemtime($path));
            $status = $age <= 300 ? 'ok' : ($age <= 900 ? 'warn' : 'fail');

            return [
                self::check('Denyut terakhir', self::duration($age).' lalu', $status,
                    $status === 'ok' ? null : 'Penjadwal tidak berjalan. Periksa cron server dan log scheduler.'),
                self::check('Berkas denyut', $path),
            ];
        });
    }

    private static function storage(): array
    {
        return self::section('storage', 'Penyimpanan', 'Izin tulis, tautan publik, dan ruang disk.', function () {
            $checks = [];

            foreach (['storage/app' => storage_path('app'), 'storage/framework' => storage_path('framework')] as $label => $path) {
                $writable = is_dir($path) && is_writable($path);
                $checks[] = self::check($label, $writable ? 'Bisa ditulis' : 'Tidak bisa ditulis', $writable ? 'ok' : 'fail',
                    $writable ? null : 'Perbaiki izin folder (chown/chmod) agar upload dan cache berjalan.');
            }

            $link = public_path('storage');
            $checks[] = self::check('Tautan public/storage', is_dir($link) ? 'Ada' : 'Belum ada', is_dir($link) ? 'ok' : 'warn',
                is_dir($link) ? null : 'Jalankan php artisan storage:link agar foto akun tampil.');

            $free = @disk_free_space(storage_path());
            $total = @disk_total_space(storage_path());
            if ($free !== false && $total !== false && $total > 0) {
                $usedPercent = 100 * ($total - $free) / $total;
                $status = $free < 500 * 1024 * 1024 || $usedPercent >= 90 ? 'warn' : 'ok';
                $checks[] = self::check('Ruang disk', self::bytes($free).' bebas dari '.self::bytes($total), $status,
                    $status === 'ok' ? null : 'Ruang disk menipis. Kosongkan berkas lama atau tambah kapasitas.');
            }

            return $checks;
        });
    }

    private static function mail(): array
    {
        return self::section('mail', 'Email', 'Pengirim dan kegagalan email terakhir.', function () {
            $mailer = (string) config('mail.default');
            $production = app()->environment('production');
            $checks = [
                self::check('Pengirim', $mailer),
                self::check('Alamat pengirim', (string) (config('mail.from.address') ?: '—')),
            ];

            if ($mailer === 'log' && $production) {
                $checks[] = self::check('Pengiriman', 'Hanya ditulis ke log', 'warn',
                    'Email tidak benar-benar terkirim di produksi. Atur MAIL_MAILER=smtp.');
            }

            return $checks;
        });
    }

    private static function backup(): array
    {
        return self::section('backup', 'Backup Database', 'Backup terjadwal dan retensi berkas.', function () {
            $manager = app(BackupManager::class);
            $files = $manager->files();
            $keepDays = $manager->keepDays();
            $directory = $manager->directory();

            $checks = [
                self::check('Folder', $directory),
                self::check('Retensi', $keepDays.' hari'),
            ];

            if ($files->isEmpty()) {
                $checks[] = self::check('Backup terakhir', 'Belum ada', 'warn',
                    'Buat backup pertama lewat tombol di halaman ini atau php artisan system:backup.');

                return $checks;
            }

            $last = $files->first();
            $ageHours = (int) round(max(0, now()->diffInHours($last['modified_at'])));
            $status = $ageHours <= 48 ? 'ok' : ($ageHours <= $keepDays * 24 ? 'warn' : 'fail');

            $checks[] = self::check('Backup terakhir', $last['name'].' · '.self::bytes($last['bytes']).' · '.self::duration($ageHours * 3600).' lalu',
                $status, $status === 'ok' ? null : 'Backup terjadwal mungkin tidak berjalan. Periksa cron system:backup.');
            $checks[] = self::check('Jumlah backup', $files->count().' berkas · total '.self::bytes($files->sum('bytes')));

            return $checks;
        });
    }

    private static function payments(): array
    {
        return self::section('payments', 'Pembayaran', 'Mode Xendit dan status top-up.', function () {
            $key = (string) config('xendit.secret_key');
            $mode = str_starts_with($key, 'xnd_development_') ? 'Sandbox'
                : (str_starts_with($key, 'xnd_production_') ? 'Live' : 'Tidak dikenali');
            $status = $key === '' ? 'fail' : ($mode === 'Tidak dikenali' ? 'warn' : 'ok');

            return [
                self::check('Xendit', $mode, $status,
                    $key === '' ? 'Isi XENDIT_SECRET_KEY di .env.' : ($mode === 'Tidak dikenali' ? 'Periksa format kunci Xendit.' : null)),
                self::check('Alamat API', (string) config('xendit.api_url')),
                self::check('Top-up', config('topup.enabled') ? 'Aktif' : 'Nonaktif (sesuai aturan)',
                    config('topup.enabled') ? 'warn' : 'ok',
                    config('topup.enabled') ? 'Aturan owner: top-up harus tetap mati sampai diputuskan.' : null),
            ];
        });
    }

    private static function section(string $key, string $title, string $description, callable $checks): array
    {
        try {
            return ['key' => $key, 'title' => $title, 'description' => $description, 'checks' => $checks()];
        } catch (Throwable $e) {
            return [
                'key' => $key,
                'title' => $title,
                'description' => $description,
                'checks' => [self::check('Pemeriksaan gagal', 'Tidak bisa dibaca', 'fail', mb_substr($e->getMessage(), 0, 200))],
            ];
        }
    }

    private static function check(string $label, string $value, string $status = 'ok', ?string $hint = null): array
    {
        return compact('label', 'value', 'status', 'hint');
    }

    private static function bytes(float|int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = max(0, (float) $bytes);
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return number_format($value, $unit === 0 ? 0 : 1, ',', '.').' '.$units[$unit];
    }

    private static function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds.' detik';
        }
        if ($seconds < 3600) {
            return intdiv($seconds, 60).' menit';
        }
        if ($seconds < 86400) {
            return intdiv($seconds, 3600).' jam';
        }

        return intdiv($seconds, 86400).' hari';
    }
}
