<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — PAY-06: refund manual tercatat (nominal, alasan, referensi bukti, aktor, waktu).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('status_before_refund', 20)->nullable()->after('status');
            $table->bigInteger('refund_amount')->nullable()->after('paid_amount');
            $table->text('refund_reason')->nullable()->after('refund_amount');
            $table->string('refund_reference')->nullable()->after('refund_reason');
            $table->timestamp('refund_requested_at')->nullable()->after('refund_reference');
            $table->timestamp('refunded_at')->nullable()->after('refund_requested_at');
            $table->foreignId('refunded_by')->nullable()->after('refunded_at')->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['refunded_by']);
            $table->dropColumn([
                'status_before_refund', 'refund_amount', 'refund_reason', 'refund_reference',
                'refund_requested_at', 'refunded_at', 'refunded_by',
            ]);
        });
    }
};
