<?php

namespace Database\Factories;

use App\Models\ProductFeature;
use App\Models\ProductModule;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<ProductFeature>
 */
class ProductFeatureFactory extends Factory
{
    public function definition(): array
    {
        return [
            'module_id' => ProductModule::factory(),
            'name' => $name = 'Funcionalidad '.fake()->unique()->numberBetween(1, 99999),
            'key' => Str::slug($name),
            'description' => null,
            'position' => 1,
            'is_active' => true,
        ];
    }
}
