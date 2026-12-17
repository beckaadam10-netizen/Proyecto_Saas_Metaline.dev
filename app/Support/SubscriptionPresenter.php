<?php

namespace App\Support;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\FinancialObligation;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionLimit;
use App\Models\SubscriptionRenewal;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Convierte las suscripciones en los datos que recibe React.
 */
final class SubscriptionPresenter
{
    /**
     * Requiere client, product y currentTerms ya cargados.
     *
     * @return array<string, mixed>
     */
    public static function listItem(Subscription $subscription): array
    {
        return [
            'id' => $subscription->id,
            'code' => $subscription->code,
            'client' => ['id' => $subscription->client_id, 'name' => $subscription->client->trade_name],
            'product' => ['id' => $subscription->product_id, 'name' => $subscription->product->name],
            // Nombre contratado: no cambia aunque el plan se renombre.
            'plan' => ['id' => $subscription->plan_id, 'name' => $subscription->currentTerms->planName()],
            'tenantName' => $subscription->tenant_name,
            'status' => $subscription->status->value,
            'statusLabel' => $subscription->status->label(),
            'price' => (float) $subscription->price,
            'currency' => $subscription->currency->value,
            'billingPeriod' => $subscription->billing_period->value,
            'billingPeriodLabel' => $subscription->billing_period->label(),
            'periodEndsOn' => $subscription->period_ends_on?->toDateString(),
            'daysLeft' => $subscription->period_ends_on
                ? (int) today()->diffInDays($subscription->period_ends_on)
                : null,
            'graceEndsOn' => $subscription->grace_ends_on?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Subscription $subscription): array
    {
        $next = $subscription->period_ends_on?->addDay();
        $status = $subscription->status;

        return [
            ...self::listItem($subscription),
            'uuid' => $subscription->uuid,
            'tenantUuid' => $subscription->tenant_uuid,
            'contractedOn' => $subscription->contracted_on->toDateString(),
            'startsOn' => $subscription->starts_on?->toDateString(),
            'periodStartsOn' => $subscription->period_starts_on?->toDateString(),
            'graceDays' => $subscription->grace_days,
            'notes' => $subscription->notes,
            'createdBy' => $subscription->creator?->name,
            'createdAt' => $subscription->created_at?->toIso8601String(),
            'terms' => self::terms($subscription->currentTerms),
            'scheduled' => $subscription->scheduledTerms ? self::history($subscription->scheduledTerms) : null,
            // Solo para mostrar botones: los servicios vuelven a comprobarlo.
            'actions' => [
                'activate' => $status === SubscriptionStatus::Pending,
                'renew' => $subscription->canRenew(),
                // Al retomar hay que elegir la fecha; si no, continúa sola.
                'resumes' => in_array($status, [SubscriptionStatus::Expired, SubscriptionStatus::Suspended], true),
                'suspend' => $status->canBecome(SubscriptionStatus::Suspended),
                'reactivate' => $status === SubscriptionStatus::Suspended && $subscription->isCovered(),
                'cancel' => $status->canBecome(SubscriptionStatus::Cancelled),
                'change' => $status !== SubscriptionStatus::Cancelled && $subscription->scheduledTerms === null,
                'edit' => $status !== SubscriptionStatus::Cancelled,
            ],
            'nextPeriodStartsOn' => $next?->toDateString(),
            'renewableFrom' => $subscription->period_ends_on?->subDays(config('subscriptions.renewal_window_days'))->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function terms(SubscriptionHistory $history): array
    {
        return [
            'planName' => $history->planName(),
            'listPrice' => (float) $history->terms['price']['amount'],
            'priceReason' => $history->price_reason,
            'features' => array_map(fn (array $feature) => [
                'key' => $feature['key'],
                'name' => $feature['name'],
                'mode' => $feature['mode'],
                'values' => collect($feature['values'])->map(fn ($value, $name) => ['name' => $name, 'value' => $value])->values()->all(),
            ], $history->terms['features']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function history(SubscriptionHistory $history): array
    {
        return [
            'id' => $history->id,
            'version' => $history->version,
            'type' => $history->change_type->value,
            'typeLabel' => $history->change_type->label(),
            'status' => $history->status->value,
            'statusLabel' => $history->status->label(),
            'planName' => $history->planName(),
            'price' => (float) $history->price,
            'currency' => $history->currency->value,
            'billingPeriodLabel' => $history->billing_period->label(),
            'priceReason' => $history->price_reason,
            'reason' => $history->reason,
            'effectiveOn' => $history->effective_on?->toDateString(),
            'endedOn' => $history->ended_on?->toDateString(),
            'limits' => array_map(fn (array $limit) => [
                'name' => $limit['name'],
                'value' => $limit['unlimited'] ? 'Ilimitado' : "{$limit['value']} {$limit['unit']}",
            ], $history->terms['limits']),
            'featuresCount' => count($history->terms['features']),
            'author' => $history->author?->name,
            'createdAt' => $history->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function limit(SubscriptionLimit $limit): array
    {
        return [
            'id' => $limit->id,
            'key' => $limit->key,
            'name' => $limit->name,
            'valueType' => $limit->value_type->value,
            'unit' => $limit->unit,
            'isUnlimited' => $limit->is_unlimited,
            'value' => $limit->value !== null ? (float) $limit->value : null,
            'pendingValue' => $limit->pending_value !== null ? (float) $limit->pending_value : null,
            'pendingSince' => $limit->pending_since?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function renewal(SubscriptionRenewal $renewal, bool $withObligation = false): array
    {
        return [
            'id' => $renewal->id,
            'number' => $renewal->number,
            'startsOn' => $renewal->starts_on->toDateString(),
            'endsOn' => $renewal->ends_on->toDateString(),
            'amount' => (float) $renewal->amount,
            'currency' => $renewal->currency->value,
            'billingPeriodLabel' => $renewal->billing_period->label(),
            'backing' => $renewal->backing->value,
            'backingLabel' => $renewal->backing->label(),
            'paidOn' => $renewal->paid_on?->toDateString(),
            'paymentReference' => $renewal->payment_reference,
            'authorizationReason' => $renewal->authorization_reason,
            'obligation' => $withObligation && $renewal->obligation !== null ? self::charge($renewal->obligation) : null,
            'confirmedBy' => $renewal->confirmedBy?->name,
            'createdAt' => $renewal->created_at?->toIso8601String(),
        ];
    }

    /**
     * Cuenta por cobrar de un período. Requiere el scope withPaid.
     *
     * @return array<string, mixed>
     */
    public static function charge(FinancialObligation $obligation): array
    {
        return [
            'id' => $obligation->id,
            'code' => $obligation->code,
            'amount' => (float) $obligation->amount,
            'balance' => $obligation->balanceCents() / 100,
            'currency' => $obligation->currency->value,
            'dueOn' => $obligation->due_on->toDateString(),
            'status' => $obligation->status()->value,
            'statusLabel' => $obligation->status()->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function event(SubscriptionEvent $event): array
    {
        return [
            'id' => $event->id,
            'uuid' => $event->uuid,
            'sequence' => $event->sequence,
            'typeLabel' => $event->type->label(),
            'status' => $event->status->value,
            'statusLabel' => $event->status->label(),
            'attempts' => $event->attempts,
            'lastError' => $event->last_error,
            'createdAt' => $event->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function auditTrail(Collection $logs): array
    {
        $display = fn (string $field, mixed $value) => match ($field) {
            'status' => SubscriptionStatus::tryFrom($value)?->label() ?? $value,
            'billing_period' => BillingPeriod::tryFrom($value)?->label() ?? $value,
            default => is_string($value) ? Str::limit($value, 200) : $value,
        };

        return $logs
            ->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::FIELD_LABELS, $display))
            ->values()
            ->all();
    }

    private const FIELD_LABELS = [
        'status' => 'Estado',
        'tenant_name' => 'Empresa',
        'billing_period' => 'Facturación',
        'grace_days' => 'Días de gracia',
        'contracted_on' => 'Contratación',
        'notes' => 'Observaciones',
        'plan' => 'Plan',
        'price' => 'Precio',
        'period' => 'Período',
        'amount' => 'Importe',
        'backing' => 'Respaldo',
        'detail' => 'Detalle',
    ];

    /**
     * Planes que se pueden contratar ahora, con sus precios vigentes.
     *
     * @return list<array<string, mixed>>
     */
    public static function offeredPlans(?int $productId = null): array
    {
        return Plan::query()
            ->with(['product', 'currentPrices', 'planLimits.limit'])
            ->where('status', PlanStatus::Active->value)
            ->where('is_public', true)
            ->when($productId, fn ($query, $id) => $query->where('product_id', $id))
            ->orderBy('product_id')
            ->orderBy('position')
            ->get()
            ->filter(fn (Plan $plan) => $plan->isOffered())
            ->map(fn (Plan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'productId' => $plan->product_id,
                'productName' => $plan->product->name,
                'currency' => $plan->currency->value,
                'prices' => $plan->currentPrices
                    ->sortBy(fn (PlanPrice $price) => $price->billing_period->months())
                    ->map(fn (PlanPrice $price) => [
                        'period' => $price->billing_period->value,
                        'label' => $price->billing_period->label(),
                        'months' => $price->billing_period->months(),
                        'amount' => (float) $price->amount,
                    ])->values()->all(),
                'limits' => $plan->planLimits->sortBy('limit.position')->map(fn ($limit) => [
                    'name' => $limit->limit->name,
                    'value' => $limit->is_unlimited ? 'Ilimitado' : "{$limit->formattedValue()} {$limit->limit->unit}",
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
