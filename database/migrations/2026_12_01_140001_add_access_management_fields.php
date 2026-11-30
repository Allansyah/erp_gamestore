<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', fn (Blueprint $table) => $table->string('description', 500)->nullable());
        Schema::table('navigations', fn (Blueprint $table) => $table->string('required_permission')->nullable());

        Schema::create('retired_erp_permissions', function (Blueprint $table) {
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->primary(['name', 'guard_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retired_erp_permissions');
        Schema::table('navigations', fn (Blueprint $table) => $table->dropColumn('required_permission'));
        Schema::table('roles', fn (Blueprint $table) => $table->dropColumn('description'));
    }
};
