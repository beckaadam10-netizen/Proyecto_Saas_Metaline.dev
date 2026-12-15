<?php

namespace App\Support;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\PlanStatus;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanLimit;
use App\Models\PlanPrice;
use App\Models\ProductFeature;
use App\Models\ProductLimit;
use App\Models\ProductModule;
use App\Models\SaasProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Convierte los planes en los datos que recibe React.
 */
final class PlanPresenter
{
    /**
     * Requiere product y currentPrices ya cargados.
     *
     * @return array<string, mixed>
     */
    public static function listItem(Plan $plan): array
    {
        $prices = $plan->currentPrices->keyBy(fn (PlanPrice $price) => $price->billing_period->value);
        $monthly = $prices->get(BillingPeriod::Monthly->value)?->amount;
        $annual = $prices->get(BillingPeriod::Annual->value)?->amount;

        return [
            'id' => $plan->id,
            'code' => $plan->code,
            'name' => $plan->name,
            'product' => $plan->product->only(['id', 'name']),
            'currency' => $plan->currency->value,
            'status' => $plan->status->value,
            'statusLabel' => $plan->status->label(),
            'isPublic' => $plan->is_public,
            'isOffered' => $plan->isOffered(),
            'monthlyPrice' => $monthly !== null ? (float) $monthly : null,
            'annualPrice' => $annual !== null ? (float) $annual : null,
            'annualSaving' => self::annualSaving($monthly, $annual),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Plan $plan): array
    {
        return [
            ...self::listItem($plan),
            'description' => $plan->description,
            'currencyLabel' => $plan->currency->label(),
            'offerNote' => self::offerNote($plan),
            'missingLimits' => $plan->missingLimitsCount(),
            'createdBy' => $plan->creator?->name,
            'createdAt' => $plan->created_at?->toIso8601String(),
            'updatedAt' => $plan->updated_at?->toIso8601String(),
            'requirements' => $plan->activationRequirements(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function form(Plan $plan): array
    {
        return [
            'id' => $plan->id,
            'code' => $plan->code,
            'name' => $plan->name,
            'description' => $plan->description ?? '',
            'currency' => $plan->currency->value,
            'product' => $plan->product->only(['id', 'name']),
            'canChangeCurrency' => $plan->status === PlanStatus::Draft,
            'hasPrices' => $plan->currentPrices()->exists(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function price(PlanPrice $price): array
    {
        return [
            'id' => $price->id,
            'period' => $price->billing_period->value,
            'periodLabel' => $price->billing_period->label(),
            'amount' => (float) $price->amount,
            'currency' => $price->currency->value,
            'validFrom' => $price->valid_from->toIso8601String(),
            'validUntil' => $price->valid_until?->toIso8601String(),
            'reason' => $price->reason,
            'author' => $price->author?->name,
        ];
    }

    /**
     * Módulos y funcionalidades del producto (base del editor, del detalle y
     * de la comparación).
     *
     * @return list<array<string, mixed>>
     */
    public static function catalog(SaasProduct $product): array
    {
        return $product->modules->map(fn (ProductModule $module) => [
            'id' => $module->id,
            'name' => $module->name,
            'isActive' => $module->is_active,
            'features' => $module->features->map(fn (ProductFeature $feature) => [
                'id' => $feature->id,
                'name' => $feature->name,
                'description' => $feature->description,
                'isActive' => $feature->is_active && $module->is_active,
            ])->values()->all(),
        ])->values()->all();
    }

    /**
     * Lo que el plan ofrece, por id de funcionalidad.
     *
     * @return array<int, array{mode: string, values: list<array{name: string, value: string}>}>|object
     */
    public static function planFeatures(Plan $plan): array|object
    {
        return self::map($plan->planFeatures->mapWithKeys(fn (PlanFeature $item) => [
            $item->feature_id => [
                'mode' => $item->mode->value,
                'values' => $item->values->map(fn ($value) => $value->only(['name', 'value']))->values()->all(),
            ],
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public static function limit(ProductLimit $limit): array
    {
        return [
            'id' => $limit->id,
            'key' => $limit->key,
            'name' => $limit->name,
            'description' => $limit->description,
            'valueType' => $limit->value_type->value,
            'valueTypeLabel' => $limit->value_type->label(),
            'unit' => $limit->unit,
            'allowsUnlimited' => $limit->allows_unlimited,
        ];
    }

    /**
     * Cantidades del plan, por id de límite.
     *
     * @return array<int, array{isUnlimited: bool, value: float|null}>|object
     */
    public static function planLimits(Plan $plan): array|object
    {
        return self::map($plan->planLimits->mapWithKeys(fn (PlanLimit $item) => [
            $item->limit_id => [
                'isUnlimited' => $item->is_unlimited,
                'value' => $item->value !== null ? (float) $item->value : null,
            ],
        ]));
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $display = fn (string $field, mixed $value) => match ($field) {
            'status' => PlanStatus::tryFrom($value)?->label() ?? $value,
            'currency' => Currency::tryFrom($value)?->label() ?? $value,
            'is_public' => $value ? 'Publicado' : 'Oculto',
            default => is_string($value) ? Str::limit($value, 200) : $value,
        };

        return $logs
            ->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::FIELD_LABELS, $display))
            ->values()
            ->all();
    }

    private const FIELD_LABELS = [
        'name' => 'Nombre',
        'description' => 'Descripción',
        'currency' => 'Moneda',
        'status' => 'Estado',
        'is_public' => 'Publicación',
        'product' => 'Producto',
        'mensual' => 'Precio mensual',
        'anual' => 'Precio anual',
    ];

    /**
     * Productos que se pueden elegir. Los retirados solo aparecen al filtrar.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function productOptions(bool $includeRetired): array
    {
        return SaasProduct::query()
            ->when(! $includeRetired, fn ($query) => $query->whereNot('status', ProductStatus::Retired->value))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (SaasProduct $product) => ['value' => (string) $product->id, 'label' => $product->name])
            ->all();
    }

    /**
     * Ahorro (en %) del pago anual frente a doce meses. Solo informativo.
     */
    private static function annualSaving(?string $monthly, ?string $annual): ?int
    {
        if ($monthly === null || $annual === null || (float) $monthly <= 0.0) {
            return null;
        }

        $saving = (int) round((1 - (float) $annual / ((float) $monthly * BillingPeriod::Annual->months())) * 100);

        return $saving > 0 ? $saving : null;
    }

    /**
     * Por qué un plan activo todavía no se puede contratar.
     */
    private static function offerNote(Plan $plan): ?string
    {
        return match (true) {
            $plan->status !== PlanStatus::Active, $plan->isOffered() => null,
            $plan->product->status !== ProductStatus::Active => 'No se puede contratar: el producto no está Activo.',
            $plan->product->availability !== ProductAvailability::Available => 'No se puede contratar: la disponibilidad comercial del producto no es “Disponible”.',
            default => 'No se puede contratar: el plan está oculto.',
        };
    }

    /**
     * Un mapa vacío debe llegar a React como {} y no como [].
     *
     * @param  Collection<int, mixed>  $items
     * @return array<int, mixed>|object
     */
    private static function map(Collection $items): array|object
    {
        return $items->isEmpty() ? (object) [] : $items->all();
    }
}
