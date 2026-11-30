<?php

use App\Support\Finance\AccountCostBackfill;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDEXES = [
        'transactions' => [
            'finance_tx_status_paid_at' => ['status', 'paid_at'],
            'finance_tx_status_refunded_at' => ['status', 'refunded_at'],
            'finance_tx_created_at' => ['created_at'],
        ],
        'joki_orders' => [
            'finance_joki_payment_paid_at' => ['payment_status', 'paid_at'],
            'finance_joki_payment_refunded_at' => ['payment_status', 'refunded_at'],
            'finance_joki_status_completed_at' => ['status', 'completed_at'],
        ],
    ];

    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('cost_at_sale')->nullable();
            $table->boolean('cost_is_estimate')->default(false);
        });

        foreach (self::INDEXES as $table => $indexes) {
            $existing = Schema::getIndexes($table);
            $missing = array_filter($indexes, fn (array $columns) => ! collect($existing)->contains(
                fn (array $index) => array_slice($index['columns'], 0, count($columns)) === $columns
            ));

            if ($missing) {
                Schema::table($table, function (Blueprint $blueprint) use ($missing) {
                    foreach ($missing as $name => $columns) {
                        $blueprint->index($columns, $name);
                    }
                });
            }
        }

        AccountCostBackfill::run();
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            foreach (array_keys($indexes) as $name) {
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex($name));
                }
            }
        }

        Schema::table('transactions', fn (Blueprint $table) => $table->dropColumn(['cost_at_sale', 'cost_is_estimate']));
    }
};
