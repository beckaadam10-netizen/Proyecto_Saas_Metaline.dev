<?php

namespace Database\Factories;

use App\Models\ProductVersion;
use App\Models\SaasProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<ProductVersion>
 */
class ProductVersionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => SaasProduct::factory(),
            'number' => '1.'.fake()->unique()->numberBetween(0, 99999).'.0',
            'released_at' => now()->toDateString(),
            'notes' => null,
            'is_current' => false,
        ];
    }

    public function current(): static
    {
        return $this->state(fn () => ['is_current' => true]);
    }
}
