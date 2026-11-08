<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ditusi_games', function (Blueprint $table) {
            $table->id();
            $table->string('game_code')->unique();
            $table->string('title');
            $table->integer('product_amount')->default(0);
            $table->json('user_information')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ditusi_products', function (Blueprint $table) {
            $table->id();
            $table->string('product_code')->unique();
            $table->string('game_name');
            $table->string('game_code');
            $table->string('name');
            $table->string('description')->nullable();
            $table->bigInteger('price');
            $table->string('in_game_currency')->nullable();
            $table->enum('status', ['available', 'out_of_stock'])->default('available');
            $table->string('region')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ditusi_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('ditusi_transaction_id')->nullable()->unique();
            $table->string('reference_id')->unique();
            $table->string('product_code');
            $table->string('product_name')->nullable();
            $table->string('game_name')->nullable();
            $table->integer('amount')->default(1);
            $table->bigInteger('initial_price')->nullable();
            $table->bigInteger('gross_amount')->nullable();
            $table->enum('status', ['PENDING ORDER', 'PROCESS', 'SUCCESS', 'REFUNDED'])->default('PENDING ORDER');
            $table->json('form_details')->nullable();
            $table->string('end_user_ip')->nullable();
            $table->string('error_message')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ditusi_transactions');
        Schema::dropIfExists('ditusi_products');
        Schema::dropIfExists('ditusi_games');
    }
};
