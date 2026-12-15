<?php

namespace Database\Factories;

use App\Enums\LimitValueType;
use App\Models\ProductLimit;
use App\Models\SaasProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<ProductLimit>
 */
class ProductLimitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => SaasProduct::factory(),
            'name' => $name = 'Límite '.fake()->unique()->numberBetween(1, 99999),
            'key' => Str::slug($name),
            'description' => null,
            'value_type' => LimitValueType::Integer,
            'unit' => 'unidades',
            'allows_unlimited' => false,
            'position' => 1,
        ];
    }
}
