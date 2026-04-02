<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
            Schema::create('produk', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kategori_id', 50)->constrained('kategori_produk')->onDelete('cascade');
                $table->string('name', 150);
                $table->string('barcode', 255)->unique();
                $table->integer('quantity'); 
                $table->decimal('price', 10, 2);
                $table->integer('is_active')->nullable(); 
                $table->string('slug', 150)->unique();
                $table->string('image', 255)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
