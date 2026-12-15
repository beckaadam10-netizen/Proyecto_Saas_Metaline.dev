<?php

namespace Database\Factories;

use App\Models\ProductModule;
use App\Models\SaasProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<ProductModule>
 */
class ProductModuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => SaasProduct::factory(),
            'name' => $name = 'Módulo '.fake()->unique()->numberBetween(1, 99999),
            'key' => Str::slug($name),
            'description' => null,
            'position' => 1,
            'is_active' => true,
        ];
    }
}
