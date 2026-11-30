<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('list_jokis', function (Blueprint $table) {
            $table->string('package_requirement')->nullable();
            $table->string('package_target')->nullable();
        });

        Schema::table('joki_orders', function (Blueprint $table) {
            $table->dateTime('estimated_start_at')->nullable();
            $table->dateTime('estimated_finish_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('joki_orders', function (Blueprint $table) {
            $table->dropColumn(['estimated_start_at', 'estimated_finish_at']);
        });

        Schema::table('list_jokis', function (Blueprint $table) {
            $table->dropColumn(['package_requirement', 'package_target']);
        });
    }
};
