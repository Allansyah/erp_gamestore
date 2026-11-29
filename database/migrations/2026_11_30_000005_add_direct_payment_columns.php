<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['transactions', 'joki_orders'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('payment_channel', 40)->nullable();
                $table->string('xendit_payment_request_id', 64)->nullable()->index();
                $table->json('payment_action')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['transactions', 'joki_orders'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['xendit_payment_request_id']);
                $table->dropColumn(['payment_channel', 'xendit_payment_request_id', 'payment_action']);
            });
        }
    }
};
