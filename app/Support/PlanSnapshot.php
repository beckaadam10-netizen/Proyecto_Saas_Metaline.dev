<?php

namespace App\Support;

use App\Enums\BillingPeriod;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanLimit;
use DomainException;

/**
 * Copia de lo que un plan ofrece en este momento.
 *
 * El módulo de suscripciones la guardará al contratar: así el cliente
 * conserva su precio, sus funcionalidades y sus límites aunque el plan
 * cambie después. Usa las claves estables del catálogo, no los nombres.
 */
final class PlanSnapshot
{
    /** Aumentar si cambia la forma de los datos. */
    public const SCHEMA = 1;

    /**
     * @return array{
     *     schema: int,
     *     taken_at: string,
     *     plan: array{id: int, code: string|null, name: string},
     *     product: array{id: int, code: string|null, name: string},
     *     price: array{id: int, billing_period: string, currency: string, amount: string},
     *     features: list<array{key: string, name: string, mode: string, values: array<string, string>}>,
     *     limits: list<array{key: string, name: string, value_type: string, unit: string, unlimited: bool, value: string|null}>
     * }
     */
    public static function take(Plan $plan, BillingPeriod $period): array
    {
        $plan->load(['product', 'planFeatures.feature.module', 'planFeatures.values', 'planLimits.limit']);

        $price = $plan->currentPrices()->where('billing_period', $period->value)->first()
            ?? throw new DomainException("El plan {$plan->code} no tiene un precio {$period->value} vigente.");

        return [
            'schema' => self::SCHEMA,
            'taken_at' => now()->toIso8601String(),
            'plan' => $plan->only(['id', 'code', 'name']),
            'product' => $plan->product->only(['id', 'code', 'name']),
            'price' => [
                'id' => $price->id,
                'billing_period' => $price->billing_period->value,
                'currency' => $price->currency->value,
                // Texto, para no perder precisión.
                'amount' => $price->amount,
            ],
            // Lo desactivado en el producto no se ofrece.
            'features' => $plan->planFeatures
                ->filter(fn (PlanFeature $item) => $item->feature->is_active && $item->feature->module->is_active)
                ->sortBy(fn (PlanFeature $item) => [$item->feature->module->position, $item->feature->position])
                ->map(fn (PlanFeature $item) => [
                    'key' => "{$item->feature->module->key}.{$item->feature->key}",
                    'name' => $item->feature->name,
                    'mode' => $item->mode->value,
                    'values' => $item->values->pluck('value', 'name')->all(),
                ])
                ->values()
                ->all(),
            'limits' => $plan->planLimits
                ->sortBy(fn (PlanLimit $item) => $item->limit->position)
                ->map(fn (PlanLimit $item) => [
                    'key' => $item->limit->key,
                    'name' => $item->limit->name,
                    'value_type' => $item->limit->value_type->value,
                    'unit' => $item->limit->unit,
                    'unlimited' => $item->is_unlimited,
                    'value' => $item->formattedValue(),
                ])
                ->values()
                ->all(),
        ];
    }
}
