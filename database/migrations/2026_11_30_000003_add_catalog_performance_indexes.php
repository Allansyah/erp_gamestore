<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index aditif untuk katalog: tidak mengubah atau menghapus kolom apa pun.
     */
    public function up(): void
    {
        Schema::table('akun_game', function (Blueprint $table) {
            $table->index(['status', 'game_id', 'created_at'], 'akun_game_status_game_created_idx');
            $table->index(['status', 'created_at'], 'akun_game_status_created_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['status', 'expired_at'], 'transactions_status_expired_idx');
            $table->index(['akun_game_id', 'status'], 'transactions_akun_status_idx');
        });

        Schema::table('list_jokis', function (Blueprint $table) {
            $table->index(['is_active', 'status', 'game_id'], 'list_jokis_active_status_game_idx');
        });
    }

    public function down(): void
    {
        Schema::table('akun_game', function (Blueprint $table) {
            $table->dropIndex('akun_game_status_game_created_idx');
            $table->dropIndex('akun_game_status_created_idx');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_status_expired_idx');
            $table->dropIndex('transactions_akun_status_idx');
        });

        Schema::table('list_jokis', function (Blueprint $table) {
            $table->dropIndex('list_jokis_active_status_game_idx');
        });
    }
};
