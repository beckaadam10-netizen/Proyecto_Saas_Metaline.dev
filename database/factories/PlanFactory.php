<?php

namespace Database\Factories;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\PlanFeatureMode;
use App\Enums\PlanStatus;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Models\Plan;
use App\Models\ProductFeature;
use App\Models\SaasProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => SaasProduct::factory(),
            'name' => 'Plan '.fake()->unique()->numberBetween(1, 99999),
            'description' => null,
            'currency' => Currency::Boliviano,
            'status' => PlanStatus::Draft,
            'is_public' => false,
            'position' => 1,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Plan $plan) {
            if ($plan->code === null) {
                $plan->forceFill(['code' => Plan::codeFor($plan->id)])->saveQuietly();
            }
        });
    }

    public function withPrice(string $amount = '100.00', BillingPeriod $period = BillingPeriod::Monthly): static
    {
        return $this->afterCreating(fn (Plan $plan) => $plan->prices()->create([
            'billing_period' => $period,
            'currency' => $plan->currency,
            'amount' => $amount,
            'valid_from' => now(),
        ]));
    }

    /**
     * Cumple todos los requisitos: producto activo y disponible, un precio
     * mensual y una funcionalidad incluida.
     */
    public function ready(): static
    {
        return $this
            ->state(fn () => [
                'product_id' => SaasProduct::factory()
                    ->status(ProductStatus::Active)
                    ->state(['availability' => ProductAvailability::Available]),
            ])
            ->withPrice()
            ->afterCreating(function (Plan $plan) {
                $module = $plan->product->modules()->firstOrFail();
                $feature = $module->features()->first()
                    ?? ProductFeature::factory()->for($module, 'module')->create();

                $plan->planFeatures()->create(['feature_id' => $feature->id, 'mode' => PlanFeatureMode::Included]);
            });
    }

    public function status(PlanStatus $status): static
    {
        return $this->ready()->state(fn () => ['status' => $status]);
    }
}
