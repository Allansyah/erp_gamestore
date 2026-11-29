<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Siarkan event realtime tanpa pernah menggagalkan proses utama.
 * Bila Reverb mati/tidak terjangkau, error dicatat dan klien tetap mendapat data lewat polling cadangan.
 */
class Realtime
{
    public static function send(object $event): void
    {
        try {
            broadcast($event);
        } catch (\Throwable $e) {
            Log::warning('Siaran realtime gagal: ' . class_basename($event) . ' — ' . $e->getMessage());
        }
    }
}
