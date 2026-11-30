<?php

namespace App\Console\Commands;

use App\Models\JokiOrder;
use Illuminate\Console\Command;

class JokiAutoComplete extends Command
{
    protected $signature = 'joki:auto-complete';

    protected $description = 'Selesaikan otomatis order joki yang melewati batas konfirmasi toko';

    public function handle(): int
    {
        $this->info('Order joki selesai otomatis: ' . JokiOrder::autoCompleteStale());

        return self::SUCCESS;
    }
}
