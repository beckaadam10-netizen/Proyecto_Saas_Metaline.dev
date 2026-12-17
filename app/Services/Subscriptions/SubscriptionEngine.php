<?php

namespace App\Services\Subscriptions;

use App\Enums\SubscriptionEventStatus;
use App\Enums\SubscriptionEventType;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTermsStatus;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionLimit;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Núcleo compartido por los servicios de suscripciones.
 *
 * Es el único lugar que cambia el estado, aplica condiciones y registra
 * avisos para las aplicaciones SaaS.
 */
class SubscriptionEngine
{
    use LocksClientAccount;

    public function __construct(private AuditLogger $audit) {}

    /**
     * Ejecuta una operación con la suscripción bloqueada y al día: si ya
     * venció pero la tarea programada aún no corrió, primero lo refleja.
     * Bloquea antes la cuenta del cliente, en el mismo orden que los pagos.
     *
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    public function locked(Subscription $subscription, Closure $operation): mixed
    {
        return $this->forClient($subscription->client_id, function () use ($subscription, $operation) {
            Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            $subscription->refresh();
            $this->syncDates($subscription);

            return $operation();
        });
    }

    /**
     * Aplica lo que depende de la fecha: cambios programados ya pagados,
     * inicio de gracia y vencimiento. Repetirla no tiene efecto. Nunca
     * suspende ni cancela.
     */
    public function syncDates(Subscription $subscription): void
    {
        $scheduled = $subscription->scheduledTerms()->first();

        if ($scheduled !== null && $subscription->renewals()
            ->where('history_id', $scheduled->id)
            ->whereDate('starts_on', '<=', today())
            ->exists()) {
            $this->applyTerms($subscription, $scheduled);
            $this->record($subscription, SubscriptionEventType::TermsChanged);
        }

        if ($subscription->status === SubscriptionStatus::Active && ! $subscription->isCovered()) {
            $graceEnd = $subscription->period_ends_on->addDays($subscription->grace_days);

            if ($graceEnd->greaterThanOrEqualTo(today())) {
                $subscription->grace_ends_on = $graceEnd;
                $this->transition($subscription, SubscriptionStatus::Grace, 'Terminó el período sin renovación', SubscriptionEventType::GraceStarted);
            } else {
                $this->transition($subscription, SubscriptionStatus::Expired, 'Terminó el período sin renovación', SubscriptionEventType::Expired);
            }
        }

        if ($subscription->status === SubscriptionStatus::Grace && $subscription->grace_ends_on->lessThan(today())) {
            $this->transition($subscription, SubscriptionStatus::Expired, 'Terminó el período de gracia', SubscriptionEventType::Expired);
        }
    }

    /**
     * Cambia el estado si la transición está permitida. Guarda también los
     * demás cambios pendientes del modelo.
     */
    public function transition(Subscription $subscription, SubscriptionStatus $status, ?string $reason, SubscriptionEventType $event): void
    {
        $previous = $subscription->status;

        if (! $previous->canBecome($status)) {
            throw ValidationException::withMessages([
                'record' => "Una suscripción en estado {$previous->label()} no puede pasar a {$status->label()}.",
            ]);
        }

        if ($status !== SubscriptionStatus::Grace) {
            $subscription->grace_ends_on = null;
        }

        $subscription->status = $status;
        $subscription->suspended_at = $status === SubscriptionStatus::Suspended ? now() : null;
        $subscription->save();

        $this->audit->record(
            $subscription,
            'status_changed',
            $reason ? "Motivo: {$reason}" : null,
            ['status' => $previous],
            ['status' => $status],
        );
        $this->record($subscription, $event);
    }

    /**
     * Pone en vigor una versión de las condiciones. Los límites que bajan
     * quedan pendientes: ver SubscriptionLimit.
     */
    public function applyTerms(Subscription $subscription, SubscriptionHistory $terms): void
    {
        $subscription->currentTerms()->whereKeyNot($terms->id)->first()?->update([
            'status' => SubscriptionTermsStatus::Replaced,
            'ended_on' => today(),
        ]);

        $terms->update([
            'status' => SubscriptionTermsStatus::Current,
            'effective_on' => $terms->effective_on ?? today(),
        ]);

        $subscription->plan_id = $terms->plan_id;
        $subscription->billing_period = $terms->billing_period;
        $subscription->currency = $terms->currency;
        $subscription->price = $terms->price;
        $subscription->save();

        $this->applyLimits($subscription, $terms->terms['limits']);
        $subscription->unsetRelations();
    }

    /**
     * Registra un aviso para la aplicación SaaS, en la misma transacción que
     * el cambio. Solo si la suscripción llegó a activarse: antes no existe
     * para la aplicación.
     */
    public function record(Subscription $subscription, SubscriptionEventType $type): void
    {
        if ($subscription->starts_on === null) {
            return;
        }

        $uuid = (string) Str::uuid();
        $sequence = (int) $subscription->events()->max('sequence') + 1;

        $subscription->events()->create([
            'uuid' => $uuid,
            'sequence' => $sequence,
            'type' => $type,
            'payload' => $this->payload($subscription, $type, $uuid, $sequence),
            'status' => SubscriptionEventStatus::Pending,
            'next_attempt_at' => now(),
        ]);
    }

    /**
     * Estado completo, sin datos personales ni precios: la aplicación solo
     * necesita saber qué puede usar cada empresa.
     *
     * @return array<string, mixed>
     */
    private function payload(Subscription $subscription, SubscriptionEventType $type, string $uuid, int $sequence): array
    {
        $terms = $subscription->currentTerms()->firstOrFail()->terms;

        return [
            'schema' => 1,
            'event_id' => $uuid,
            'sequence' => $sequence,
            'type' => $type->value,
            'occurred_at' => now()->toIso8601String(),
            'subscription' => [
                'id' => $subscription->uuid,
                'status' => $subscription->status->value,
                'access' => $subscription->status->grantsAccess(),
                'period_ends_on' => $subscription->period_ends_on?->toDateString(),
                'grace_ends_on' => $subscription->grace_ends_on?->toDateString(),
            ],
            'tenant' => ['id' => $subscription->tenant_uuid, 'name' => $subscription->tenant_name],
            'product' => $terms['product']['code'],
            'plan' => $terms['plan']['code'],
            'features' => array_map(fn (array $feature) => [
                'key' => $feature['key'],
                'mode' => $feature['mode'],
                'values' => $feature['values'],
            ], $terms['features']),
            // Los que se aplican hoy, no las reducciones pendientes.
            'limits' => $subscription->limits()->get()->map(fn (SubscriptionLimit $limit) => [
                'key' => $limit->key,
                'unlimited' => $limit->is_unlimited,
                'value' => $limit->is_unlimited ? null : SubscriptionLimit::format($limit->value),
                'unit' => $limit->unit,
            ])->all(),
        ];
    }

    /**
     * @param  list<array{key: string, name: string, value_type: string, unit: string, unlimited: bool, value: string|null}>  $limits
     */
    private function applyLimits(Subscription $subscription, array $limits): void
    {
        $existing = $subscription->limits()->get()->keyBy('key');
        // No usar except(): en colecciones de Eloquent compara el id, no la clave.
        $existing->diffKeys(array_flip(array_column($limits, 'key')))->each->delete();

        foreach (array_values($limits) as $index => $item) {
            /** @var SubscriptionLimit $limit */
            $limit = $existing->get($item['key']) ?? $subscription->limits()->make(['key' => $item['key']]);

            // Antes de activarse nadie usa el producto: no hay consumo que cuidar.
            $wait = $limit->exists && $subscription->starts_on !== null
                && $limit->isReducedBy($item['unlimited'], $item['value']);

            $limit->fill([
                'name' => $item['name'],
                'value_type' => $item['value_type'],
                'unit' => $item['unit'],
                'position' => $index + 1,
                'pending_value' => $wait ? $item['value'] : null,
                'pending_since' => $wait ? today() : null,
            ]);

            if (! $wait) {
                $limit->fill(['is_unlimited' => $item['unlimited'], 'value' => $item['value']]);
            }

            $limit->save();
        }
    }
}
