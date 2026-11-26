<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — PAY-02/03/05/06: data pembayaran tervalidasi + status baru (aditif).
 * Status baru: cancelled (dibatalkan pembeli), exception (pembayaran terlambat /
 * perlu review manual), refund_pending, refunded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('xendit_invoice_id')->nullable()->index()->after('transaction_id');
            $table->bigInteger('paid_amount')->nullable()->after('amount');
            $table->string('currency', 3)->nullable()->after('paid_amount');
            $table->json('price_snapshot')->nullable()->after('currency');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['pending', 'paid', 'failed', 'expired', 'cancelled', 'exception', 'refund_pending', 'refunded'])
                ->default('pending')->change();
        });
    }

    public function down(): void
    {
        // Jangan menghapus informasi keuangan diam-diam: tolak rollback bila sudah ada status baru yang bermakna.
        if (DB::table('transactions')->whereIn('status', ['exception', 'refund_pending', 'refunded'])->exists()) {
            throw new RuntimeException('Rollback dibatalkan: ada transaksi berstatus exception/refund. Tangani manual dulu.');
        }

        DB::table('transactions')->where('status', 'cancelled')->update(['status' => 'expired']);

        Schema::table('transactions', function (Blueprint $table) {
            $table->enum('status', ['pending', 'paid', 'failed', 'expired'])->default('pending')->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['xendit_invoice_id']);
            $table->dropColumn(['xendit_invoice_id', 'paid_amount', 'currency', 'price_snapshot']);
        });
    }
};
