<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Phase 5 / SLA refund (keputusan owner 2026-11-27: maks. 2×24 jam setelah disetujui & rekening lengkap). Aditif.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refund_requests', function (Blueprint $table) {
            $table->timestamp('bank_completed_at')->nullable()->after('account_holder');
        });

        // Data lama: rekening yang sudah terisi dianggap lengkap sejak pengajuan dibuat
        DB::table('refund_requests')->whereNotNull('bank_name')->whereNotNull('account_holder')->whereNull('bank_completed_at')
            ->update(['bank_completed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('refund_requests', function (Blueprint $table) {
            $table->dropColumn('bank_completed_at');
        });
    }
};
