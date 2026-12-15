<?php

namespace Database\Factories;

use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<ProductCategory>
 */
class ProductCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $name = 'Categoría '.fake()->unique()->numberBetween(1, 99999),
            'slug' => Str::slug($name),
            'description' => null,
            'position' => 1,
            'is_active' => true,
        ];
    }
}
