<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $active = DB::table('refund_requests')->whereIn('status', ['requested', 'approved', 'transferring']);
        if ((clone $active)->selectRaw('1')->groupBy('refundable_type', 'refundable_id')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Ada pengajuan refund aktif ganda. Selesaikan duplikat sebelum migrasi.');
        }

        Schema::table('refund_requests', function (Blueprint $table) {
            $table->string('reason_code', 30)->nullable();
            $table->json('evidence_paths')->nullable();
            $table->boolean('store_fault')->default(false);
            $table->foreignId('claimed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->string('open_key', 80)->nullable()->unique();
        });

        $active->update(['open_key' => DB::raw("CONCAT(refundable_type, ':', refundable_id)")]);

        Schema::table('transactions', function (Blueprint $table) {
            $table->timestamp('credentials_viewed_at')->nullable();
        });

        Schema::table('akun_game', function (Blueprint $table) {
            $table->timestamp('quarantined_at')->nullable();
            $table->timestamp('secured_at')->nullable();
            $table->foreignId('secured_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('akun_game', function (Blueprint $table) {
            $table->dropConstrainedForeignId('secured_by');
            $table->dropColumn(['quarantined_at', 'secured_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('credentials_viewed_at');
        });

        Schema::table('refund_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('claimed_by');
            $table->dropUnique(['open_key']);
            $table->dropColumn(['reason_code', 'evidence_paths', 'store_fault', 'claimed_at', 'open_key']);
        });
    }
};
