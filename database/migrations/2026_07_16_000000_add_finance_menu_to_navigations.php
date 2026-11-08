<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Insert Finance parent menu
        $financeId = DB::table('navigations')->insertGetId([
            'name' => 'Finance',
            'url' => 'finance',
            'icon' => 'fas fa-wallet',
            'menu_heading' => 'FINANCE',
            'main_menu' => null,
            'sort' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Insert Finance sub-menu
        DB::table('navigations')->insert([
            'name' => 'Transaksi & Keuangan',
            'url' => 'finance',
            'icon' => 'fas fa-file-invoice-dollar',
            'menu_heading' => 'FINANCE',
            'main_menu' => $financeId,
            'sort' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('navigations')->where('url', 'finance')->delete();
    }
};
