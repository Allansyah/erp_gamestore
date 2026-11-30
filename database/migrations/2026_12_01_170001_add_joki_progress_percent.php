<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Joki gelombang 2: progres pengerjaan numerik (0–100) per pesanan.
 * Ditampilkan ke pembeli sebagai bilah progres; 100% otomatis saat bukti selesai dikirim.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('joki_orders', function (Blueprint $table) {
            $table->unsignedTinyInteger('progress_percent')->nullable()->after('estimated_finish_at');
        });
    }

    public function down(): void
    {
        Schema::table('joki_orders', function (Blueprint $table) {
            $table->dropColumn('progress_percent');
        });
    }
};
