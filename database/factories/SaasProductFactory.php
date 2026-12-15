<?php

namespace Database\Factories;

use App\Enums\ProductArchitecture;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Models\ProductCategory;
use App\Models\ProductModule;
use App\Models\ProductVersion;
use App\Models\SaasProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<SaasProduct>
 */
class SaasProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $name = 'Producto '.fake()->unique()->numberBetween(1, 99999),
            'slug' => Str::slug($name),
            'short_description' => 'Descripción corta de prueba.',
            'category_id' => null,
            'status' => ProductStatus::Draft,
            'availability' => ProductAvailability::Unavailable,
            'architecture' => ProductArchitecture::SharedDatabase,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (SaasProduct $product) {
            if ($product->code === null) {
                $product->forceFill(['code' => SaasProduct::codeFor($product->id)])->saveQuietly();
            }
        });
    }

    /**
     * Cumple todos los requisitos de activación.
     */
    public function ready(): static
    {
        return $this
            ->state(fn () => ['category_id' => ProductCategory::factory()])
            ->has(ProductVersion::factory()->current(), 'versions')
            ->has(ProductModule::factory(), 'modules');
    }

    public function status(ProductStatus $status): static
    {
        return $this->ready()->state(fn () => ['status' => $status]);
    }
}
