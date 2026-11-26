<?php

namespace App\Console\Commands;

use App\Models\JokiOrder;
use Illuminate\Console\Command;

class JokiAutoComplete extends Command
{
    protected $signature = 'joki:auto-complete';

    protected $description = 'Selesaikan otomatis order joki yang menunggu konfirmasi lebih dari ' . JokiOrder::AUTO_COMPLETE_DAYS . ' hari';

    public function handle(): int
    {
        $this->info('Order joki selesai otomatis: ' . JokiOrder::autoCompleteStale());

        return self::SUCCESS;
    }
}
