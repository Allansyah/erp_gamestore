<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Expire transaksi pending yang melewati batas waktu + lepas kunci akun
Schedule::command('transactions:expire')->everyMinute();

// Phase 3: tutup tagihan joki yang kedaluwarsa; auto-selesai order joki tanpa respons (keputusan owner: 3 hari)
Schedule::command('joki:expire-payments')->everyMinute();
Schedule::command('joki:auto-complete')->hourly();

// Phase 5: pengingat SLA refund (keputusan owner: tinjau 24 jam, transfer 2x24 jam)
Schedule::command('refunds:remind-overdue')->hourly();

// Status sistem: denyut penjadwal tiap menit + backup database harian 02.00 WIB.
// Retensi diatur BACKUP_KEEP_DAYS (bawaan 14 hari).
Schedule::command('system:heartbeat')->everyMinute();
Schedule::command('system:backup')->timezone('Asia/Jakarta')->dailyAt('02:00')->withoutOverlapping();
