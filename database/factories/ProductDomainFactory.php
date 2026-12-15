<?php

namespace Database\Factories;

use App\Enums\DomainEnvironment;
use App\Models\ProductDomain;
use App\Models\SaasProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<ProductDomain>
 */
class ProductDomainFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => SaasProduct::factory(),
            'domain' => 'app'.fake()->unique()->numberBetween(1, 99999).'.example.com',
            'environment' => DomainEnvironment::Production,
            'notes' => null,
            'is_primary' => false,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn () => ['is_primary' => true]);
    }
}
