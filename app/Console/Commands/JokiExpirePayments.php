<?php

namespace App\Console\Commands;

use App\Models\JokiOrder;
use Illuminate\Console\Command;

class JokiExpirePayments extends Command
{
    protected $signature = 'joki:expire-payments';

    protected $description = 'Tutup order joki yang tagihannya melewati batas waktu pembayaran';

    public function handle(): int
    {
        $this->info('Order joki kedaluwarsa: ' . JokiOrder::expireStalePayments());

        return self::SUCCESS;
    }
}
