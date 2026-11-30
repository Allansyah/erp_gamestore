<?php

namespace App\Support\Finance;

use Illuminate\Support\Facades\DB;

class AccountCostBackfill
{
    public static function run(): int
    {
        return DB::table('transactions')
            ->join('akun_game', 'akun_game.id', '=', 'transactions.akun_game_id')
            ->whereIn('transactions.status', FinanceMetrics::PAID_ACCOUNT)
            ->whereNull('transactions.cost_at_sale')
            ->where('akun_game.harga_beli', '>=', 0)
            ->update([
                'transactions.cost_at_sale' => DB::raw('akun_game.harga_beli'),
                'transactions.cost_is_estimate' => true,
            ]);
    }
}
