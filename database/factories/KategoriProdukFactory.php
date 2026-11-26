<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Branch>
 */

class KategoriProdukFactory extends Factory
{
    /**
     * Run the database seeds.
     */
    public function definition(): array
    {
        return [
            'category_code' => strtoupper(fake()->unique()->bothify('CAT-###')),
            'name' => $name = fake()->unique()->word(),
            'slug' => Str::slug($name),
            'description' => fake()->sentence()
        ];
    }
}
