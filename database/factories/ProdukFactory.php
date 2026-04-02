<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Branch>
 */

class ProdukFactory extends Factory
{
    /**
     * Run the database seeds.
     */
    public function definition(): array
    {
        return [
            'kategori_id' => 1,
            'name' => $name = fake()->word() . " genshin",
            'barcode' => fake()->ean13(),
            'quantity' => fake()->numberBetween(1, 8),
            'price' => fake()->randomFloat(2, 0, 1000),
            'is_active' => 1,
            'slug' => Str::slug($name),
        ];
    }
}
