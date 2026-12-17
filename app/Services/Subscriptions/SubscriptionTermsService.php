<?php

namespace App\Services\Subscriptions;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\SubscriptionChangeType;
use App\Enums\SubscriptionEventType;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTermsStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionLimit;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PlanSnapshot;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Condiciones contratadas: plan, precio y límites.
 *
 * Cada cambio crea una versión; las anteriores no se tocan. Si sube, se
 * aplica de inmediato; si baja, al renovar. El precio nuevo se cobra desde
 * el período siguiente: no se calculan prorrateos.
 */
class SubscriptionTermsService
{
    public function __construct(
        private SubscriptionEngine $engine,
        private SubscriptionChargeService $charges,
        private AuditLogger $audit,
    ) {}

    /**
     * Primera versión, al contratar. La llama SubscriptionService dentro de
     * su transacción.
     */
    public function contract(Subscription $subscription, Plan $plan, BillingPeriod $period, string $price, ?string $priceReason, User $actor): void
    {
        $history = $this->version($subscription, SubscriptionChangeType::Contract, [
            ...$this->planTerms($plan, $period, $price, $priceReason),
            'effective_on' => $subscription->contracted_on,
        ], $actor);

        $this->engine->applyTerms($subscription, $history);
    }

    public function changePlan(Subscription $subscription, Plan $plan, BillingPeriod $period, string $price, ?string $priceReason, string $reason, User $actor): SubscriptionHistory
    {
        return $this->engine->locked($subscription, function () use ($subscription, $plan, $period, $price, $priceReason, $reason, $actor) {
            $this->ensureCanChange($subscription);
            $this->charges->ensureCanChange($subscription);

            if ($plan->product_id !== $subscription->product_id) {
                throw ValidationException::withMessages(['plan_id' => 'El plan debe ser del mismo producto.']);
            }

            $type = self::classify($subscription, $plan->currency, $period, $price);
            $immediate = self::appliesNow($subscription, $type, $plan->currency, $period);

            return $this->register($subscription, $type, [
                ...$this->planTerms($plan, $period, $price, $priceReason),
                'reason' => $reason,
            ], $immediate, $actor);
        });
    }

    /**
     * Conserva las condiciones contratadas y solo cambia el precio, desde la
     * próxima renovación.
     */
    public function changePrice(Subscription $subscription, string $price, string $reason, User $actor): SubscriptionHistory
    {
        return $this->engine->locked($subscription, function () use ($subscription, $price, $reason, $actor) {
            $this->ensureCanChange($subscription);
            $this->charges->ensureCanChange($subscription);

            if ((float) $price === (float) $subscription->price) {
                throw ValidationException::withMessages(['price' => 'Es el mismo precio que ya está acordado.']);
            }

            return $this->register($subscription, SubscriptionChangeType::Price, [
                ...$this->currentAttributes($subscription),
                'price' => $price,
                'price_reason' => $reason,
                'reason' => $reason,
            ], $subscription->status === SubscriptionStatus::Pending, $actor);
        });
    }

    /**
     * Acuerda límites distintos a los del plan. Los que suben se aplican ya;
     * los que bajan quedan pendientes de confirmar.
     *
     * @param  array<string, array{is_unlimited: bool, value: string|null}>  $limits  Por clave.
     */
    public function adjustLimits(Subscription $subscription, array $limits, string $reason, User $actor): void
    {
        $this->engine->locked($subscription, function () use ($subscription, $limits, $reason, $actor) {
            $this->ensureCanChange($subscription);

            $attributes = $this->currentAttributes($subscription);
            $changed = false;

            foreach ($attributes['terms']['limits'] as &$limit) {
                $new = $limits[$limit['key']] ?? null;

                if ($new === null) {
                    continue;
                }

                $value = $new['is_unlimited'] ? null : SubscriptionLimit::format($new['value']);

                if ($new['is_unlimited'] !== $limit['unlimited'] || $value !== $limit['value']) {
                    $limit['unlimited'] = $new['is_unlimited'];
                    $limit['value'] = $value;
                    $changed = true;
                }
            }
            unset($limit);

            if (! $changed) {
                throw ValidationException::withMessages(['limits' => 'No cambiaste ningún límite.']);
            }

            $this->register($subscription, SubscriptionChangeType::Limits, [...$attributes, 'reason' => $reason], true, $actor);
        });
    }

    /**
     * Aplica una reducción una vez que se comprobó el consumo. Si el cliente
     * usa más de lo permitido, sigue pendiente: no se elimina nada.
     */
    public function confirmReduction(Subscription $subscription, SubscriptionLimit $limit, string $usage): void
    {
        $this->engine->locked($subscription, function () use ($subscription, $limit, $usage) {
            $limit->refresh();

            if ($limit->pending_value === null) {
                throw ValidationException::withMessages(['record' => 'Este límite ya no tiene una reducción pendiente.']);
            }

            $pending = SubscriptionLimit::format($limit->pending_value);

            if ((float) $usage > (float) $limit->pending_value) {
                throw ValidationException::withMessages([
                    'usage' => "El consumo supera el nuevo límite ({$pending} {$limit->unit}). La reducción sigue pendiente hasta que el cliente lo reduzca.",
                ]);
            }

            $old = $limit->describe();
            $limit->update([
                'is_unlimited' => false,
                'value' => $limit->pending_value,
                'pending_value' => null,
                'pending_since' => null,
            ]);

            $this->audit->record(
                $subscription,
                'limit_reduced',
                'Consumo comprobado: '.SubscriptionLimit::format($usage)." {$limit->unit}",
                [$limit->name => $old],
                [$limit->name => $limit->describe()],
            );
            $this->engine->record($subscription, SubscriptionEventType::TermsChanged);
        });
    }

    /**
     * Anula un cambio que todavía no entró en vigor.
     */
    public function discardScheduled(Subscription $subscription): void
    {
        $this->engine->locked($subscription, function () use ($subscription) {
            $scheduled = $subscription->scheduledTerms()->first()
                ?? throw ValidationException::withMessages(['record' => 'No hay ningún cambio programado.']);

            if ($subscription->renewals()->where('history_id', $scheduled->id)->exists()) {
                throw ValidationException::withMessages([
                    'record' => 'Ya se registró una renovación con estas condiciones: el cambio no se puede anular.',
                ]);
            }

            $this->charges->ensureCanChange($subscription);
            $scheduled->update(['status' => SubscriptionTermsStatus::Discarded]);
            $this->charges->refresh($subscription);

            $this->audit->record($subscription, 'change_discarded', "{$scheduled->change_type->label()}: {$scheduled->planName()}");
        });
    }

    /**
     * Compara el precio acordado por mes. Con otra moneda no es comparable.
     */
    private static function classify(Subscription $subscription, Currency $currency, BillingPeriod $period, string $price): SubscriptionChangeType
    {
        if ($currency !== $subscription->currency) {
            return SubscriptionChangeType::Switch;
        }

        $current = round((float) $subscription->price / $subscription->billing_period->months(), 4);
        $new = round((float) $price / $period->months(), 4);

        return match (true) {
            $new > $current => SubscriptionChangeType::Upgrade,
            $new < $current => SubscriptionChangeType::Downgrade,
            default => SubscriptionChangeType::Switch,
        };
    }

    /**
     * Cambiar la moneda o el período de facturación a mitad de un período ya
     * pagado exigiría prorratear: espera siempre a la renovación.
     */
    private static function appliesNow(Subscription $subscription, SubscriptionChangeType $type, Currency $currency, BillingPeriod $period): bool
    {
        return $subscription->status === SubscriptionStatus::Pending
            || ($subscription->status->grantsAccess()
                && $type !== SubscriptionChangeType::Downgrade
                && $currency === $subscription->currency
                && $period === $subscription->billing_period);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function register(Subscription $subscription, SubscriptionChangeType $type, array $attributes, bool $immediate, User $actor): SubscriptionHistory
    {
        $previous = $subscription->currentTerms()->firstOrFail();

        $history = $this->version($subscription, $type, [
            ...$attributes,
            'effective_on' => match (true) {
                $immediate => today(),
                // Vencida o suspendida: se sabrá al renovar.
                ! $subscription->status->grantsAccess() => null,
                default => $subscription->period_ends_on->addDay(),
            },
        ], $actor);

        [$before, $after] = [$this->summary($previous), $this->summary($history)];

        $this->audit->record(
            $subscription,
            $immediate ? 'terms_changed' : 'change_scheduled',
            "{$type->label()}. Motivo: {$attributes['reason']}",
            array_diff_assoc($before, $after),
            array_diff_assoc($after, $before),
        );

        if ($immediate) {
            $this->engine->applyTerms($subscription, $history);
            $this->engine->record($subscription, SubscriptionEventType::TermsChanged);
        }

        // El cobro abierto del próximo período sigue a las condiciones nuevas.
        $this->charges->refresh($subscription);

        return $history;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function version(Subscription $subscription, SubscriptionChangeType $type, array $attributes, User $actor): SubscriptionHistory
    {
        /** @var SubscriptionHistory */
        return $subscription->histories()->create([
            ...$attributes,
            'version' => (int) $subscription->histories()->max('version') + 1,
            'change_type' => $type,
            'status' => SubscriptionTermsStatus::Scheduled,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * Copia del plan tal como se ofrece ahora. Un precio distinto al de
     * lista exige motivo.
     *
     * @return array<string, mixed>
     */
    private function planTerms(Plan $plan, BillingPeriod $period, string $price, ?string $priceReason): array
    {
        if (! $plan->isOffered()) {
            throw ValidationException::withMessages([
                'plan_id' => 'Este plan no se puede contratar ahora: debe estar activo y publicado, y su producto, activo y disponible.',
            ]);
        }

        try {
            $terms = PlanSnapshot::take($plan, $period);
        } catch (DomainException) {
            throw ValidationException::withMessages(['billing_period' => 'El plan no se ofrece en ese período de facturación.']);
        }

        if ((float) $price !== (float) $terms['price']['amount'] && blank($priceReason)) {
            throw ValidationException::withMessages([
                'price_reason' => "El precio de lista es {$terms['price']['amount']} {$terms['price']['currency']}. Indica por qué se acordó otro.",
            ]);
        }

        return [
            'plan_id' => $plan->id,
            'plan_price_id' => $terms['price']['id'],
            'billing_period' => $period,
            'currency' => $plan->currency,
            'price' => $price,
            'price_reason' => $priceReason,
            'terms' => $terms,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function currentAttributes(Subscription $subscription): array
    {
        return $subscription->currentTerms()->firstOrFail()
            ->only(['plan_id', 'plan_price_id', 'billing_period', 'currency', 'price', 'price_reason', 'terms']);
    }

    /**
     * Resumen legible de una versión, para registrar las diferencias.
     *
     * @return array<string, string>
     */
    private function summary(SubscriptionHistory $history): array
    {
        return [
            'plan' => $history->planName(),
            'price' => "{$history->price} {$history->currency->value}",
            'billing_period' => $history->billing_period->value,
            ...collect($history->terms['limits'])->mapWithKeys(fn (array $limit) => [
                $limit['name'] => $limit['unlimited'] ? 'Ilimitado' : "{$limit['value']} {$limit['unit']}",
            ])->all(),
        ];
    }

    private function ensureCanChange(Subscription $subscription): void
    {
        if ($subscription->status === SubscriptionStatus::Cancelled) {
            throw ValidationException::withMessages(['record' => 'La suscripción está Cancelada y ya no se puede modificar.']);
        }

        if ($subscription->scheduledTerms()->exists()) {
            throw ValidationException::withMessages(['record' => 'Ya hay un cambio programado. Anúlalo antes de registrar otro.']);
        }
    }
}
