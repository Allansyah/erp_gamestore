<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;

class ExpirePendingTransactions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transactions:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire transaksi pending yang melewati batas waktu dan lepas kunci akun';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $count = Transaction::expireStalePending();

        $this->info("{$count} transaksi pending di-expire.");

        return self::SUCCESS;
    }
}
