<?php

namespace App\Services\Subscriptions;

use App\Enums\BillingPeriod;
use App\Enums\ClientStatus;
use App\Enums\SubscriptionEventType;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTermsStatus;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Contratación, datos editables, suspensión, reactivación y cancelación.
 *
 * Los períodos están en SubscriptionRenewalService y los cambios de plan,
 * precio y límites en SubscriptionTermsService.
 */
class SubscriptionService
{
    use LocksClientAccount;

    public function __construct(
        private SubscriptionEngine $engine,
        private SubscriptionTermsService $terms,
        private SubscriptionChargeService $charges,
        private AuditLogger $audit,
    ) {}

    /**
     * Toda suscripción nace Pendiente, con la copia de lo contratado y el
     * cobro de su primer período.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Client $client, Plan $plan, BillingPeriod $period, array $data, User $actor): Subscription
    {
        self::ensureClientActive($client);

        try {
            return $this->forClient($client->id, function () use ($client, $plan, $period, $data, $actor) {
                $subscription = new Subscription(Arr::only($data, ['tenant_name', 'grace_days', 'notes']));
                $subscription->forceFill([
                    'uuid' => (string) Str::uuid(),
                    'tenant_uuid' => (string) Str::uuid(),
                    'client_id' => $client->id,
                    'product_id' => $plan->product_id,
                    'plan_id' => $plan->id,
                    'status' => SubscriptionStatus::Pending,
                    'billing_period' => $period,
                    'currency' => $plan->currency,
                    'price' => $data['price'],
                    'contracted_on' => $data['contracted_on'],
                    'live_key' => Subscription::liveKeyFor($client->id, $plan->product_id, $data['tenant_name']),
                    'created_by' => $actor->id,
                ])->save();
                $subscription->forceFill(['code' => Subscription::codeFor($subscription->id)])->save();

                $this->terms->contract($subscription, $plan, $period, (string) $data['price'], $data['price_reason'] ?? null, $actor);

                $this->audit->record($subscription, 'created', "Contratación {$subscription->code}: {$plan->name}", new: [
                    ...$subscription->only(['tenant_name', 'billing_period', 'grace_days', 'contracted_on', 'status']),
                    'plan' => $plan->name,
                    'price' => "{$subscription->price} {$subscription->currency->value}",
                ]);

                $this->charges->ensure($subscription, $actor);

                return $subscription;
            });
        } catch (UniqueConstraintViolationException) {
            throw self::duplicated();
        }
    }

    /**
     * Datos que no alteran lo contratado.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDetails(Subscription $subscription, array $data): void
    {
        try {
            $this->engine->locked($subscription, function () use ($subscription, $data) {
                $this->ensureNotCancelled($subscription);

                $subscription->fill(Arr::only($data, ['tenant_name', 'grace_days', 'notes']));

                if (! $subscription->isDirty()) {
                    return;
                }

                $changes = array_keys($subscription->getDirty());
                $old = Arr::only($subscription->getOriginal(), $changes);

                $subscription->live_key = Subscription::liveKeyFor($subscription->client_id, $subscription->product_id, $subscription->tenant_name);

                if ($subscription->status === SubscriptionStatus::Grace) {
                    $subscription->grace_ends_on = $subscription->period_ends_on->addDays($subscription->grace_days);
                }

                $subscription->save();
                $this->audit->record($subscription, 'updated', 'Datos de la suscripción actualizados', $old, $subscription->only($changes));

                if (array_intersect($changes, ['tenant_name', 'grace_days']) !== []) {
                    $this->engine->record($subscription, SubscriptionEventType::TermsChanged);
                }

                // Al acortar la gracia puede haber terminado ya.
                $this->engine->syncDates($subscription);
            });
        } catch (UniqueConstraintViolationException) {
            throw self::duplicated();
        }
    }

    public function suspend(Subscription $subscription, string $reason): void
    {
        $this->engine->locked($subscription, fn () => $this->engine->transition(
            $subscription, SubscriptionStatus::Suspended, $reason, SubscriptionEventType::Suspended,
        ));
    }

    /**
     * Solo si el período pagado sigue vigente; si no, hay que renovar.
     */
    public function reactivate(Subscription $subscription, ?string $reason): void
    {
        $this->engine->locked($subscription, function () use ($subscription, $reason) {
            if ($subscription->status !== SubscriptionStatus::Suspended) {
                throw ValidationException::withMessages(['record' => 'Solo se puede reactivar una suscripción Suspendida.']);
            }

            if (! $subscription->isCovered()) {
                throw ValidationException::withMessages(['record' => 'El período ya terminó: registra una renovación para reactivarla.']);
            }

            self::ensureClientActive($subscription->client);

            $this->engine->transition($subscription, SubscriptionStatus::Active, $reason, SubscriptionEventType::Reactivated);
        });
    }

    /**
     * Definitiva. Conserva todo el historial y libera a la empresa para una
     * contratación nueva.
     */
    public function cancel(Subscription $subscription, string $reason): void
    {
        $this->engine->locked($subscription, function () use ($subscription, $reason) {
            $this->ensureNotCancelled($subscription);
            $this->charges->cancelNext($subscription);

            $subscription->scheduledTerms()->first()?->update(['status' => SubscriptionTermsStatus::Discarded]);
            $subscription->cancelled_at = now();
            $subscription->live_key = null;

            $this->engine->transition($subscription, SubscriptionStatus::Cancelled, $reason, SubscriptionEventType::Cancelled);
        });
    }

    public static function ensureClientActive(Client $client): void
    {
        if ($client->status !== ClientStatus::Active) {
            throw ValidationException::withMessages([
                'client_id' => 'El cliente debe estar Activo.',
                'record' => "El cliente está en estado {$client->status->label()}: debe estar Activo.",
            ]);
        }
    }

    private function ensureNotCancelled(Subscription $subscription): void
    {
        if ($subscription->status === SubscriptionStatus::Cancelled) {
            throw ValidationException::withMessages(['record' => 'La suscripción está Cancelada y ya no se puede modificar.']);
        }
    }

    private static function duplicated(): ValidationException
    {
        return ValidationException::withMessages([
            'tenant_name' => 'Este cliente ya tiene una suscripción de este producto para esa empresa. Renuévala o cambia su plan.',
        ]);
    }
}
