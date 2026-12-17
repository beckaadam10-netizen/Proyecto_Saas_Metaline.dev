<?php

namespace App\Services\Subscriptions;

use App\Enums\PaymentBacking;
use App\Enums\SubscriptionEventType;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionRenewal;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\SubscriptionPeriod;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

/**
 * Activación y renovación de períodos.
 *
 * Las registra una persona, con la cuenta del período pagada y confirmada
 * (ver SubscriptionChargeService) o con una autorización. Una
 * automatización futura deberá llamar a estos mismos métodos.
 */
class SubscriptionRenewalService
{
    public function __construct(
        private SubscriptionEngine $engine,
        private SubscriptionChargeService $charges,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  string|null  $authorization  Motivo para registrarlo sin pago; null si está pagado.
     */
    public function activate(Subscription $subscription, string $startsOn, ?string $authorization, User $actor): SubscriptionRenewal
    {
        return $this->engine->locked($subscription, function () use ($subscription, $startsOn, $authorization, $actor) {
            if ($subscription->status !== SubscriptionStatus::Pending) {
                throw ValidationException::withMessages(['record' => 'Solo se puede activar una suscripción Pendiente.']);
            }

            SubscriptionService::ensureClientActive($subscription->client);

            $start = Date::parse($startsOn)->startOfDay();
            $subscription->starts_on = $start;

            $renewal = $this->registerPeriod($subscription, $subscription->currentTerms()->firstOrFail(), $start, $start, $authorization, $actor);
            $this->engine->transition($subscription, SubscriptionStatus::Active, null, SubscriptionEventType::Activated);

            return $renewal;
        });
    }

    /**
     * Si está activa o en gracia, continúa desde el último día cubierto. Si
     * estaba vencida o suspendida, empieza en la fecha indicada.
     *
     * @param  string  $expectedEnd  Vencimiento que veía quien renueva: evita registrar dos veces.
     * @param  string|null  $authorization  Motivo para registrarlo sin pago; null si está pagado.
     */
    public function renew(Subscription $subscription, string $expectedEnd, ?string $startsOn, ?string $authorization, User $actor): SubscriptionRenewal
    {
        return $this->engine->locked($subscription, function () use ($subscription, $expectedEnd, $startsOn, $authorization, $actor) {
            if ($subscription->period_ends_on?->toDateString() !== $expectedEnd) {
                throw ValidationException::withMessages(['record' => 'El período cambió mientras renovabas: es posible que ya se haya renovado. Recarga la página.']);
            }

            if (! $subscription->canRenew()) {
                throw ValidationException::withMessages([
                    'record' => $subscription->status === SubscriptionStatus::Active
                        ? 'Solo se puede renovar desde '.config('subscriptions.renewal_window_days').' días antes del vencimiento.'
                        : "Una suscripción en estado {$subscription->status->label()} no se puede renovar.",
                ]);
            }

            SubscriptionService::ensureClientActive($subscription->client);

            $previous = $subscription->status;
            $next = $subscription->period_ends_on->addDay();
            $start = $previous->grantsAccess() ? $next : $this->resumeDate($startsOn, $next);

            $scheduled = $subscription->scheduledTerms()->first();
            $terms = $scheduled ?? $subscription->currentTerms()->firstOrFail();

            // El día de referencia se conserva mientras el contrato sea continuo.
            $continuous = $start->equalTo($next) && $terms->billing_period === $subscription->billing_period;
            $renewal = $this->registerPeriod($subscription, $terms, $start, $continuous ? $subscription->anchor_on : $start, $authorization, $actor);

            if ($scheduled !== null) {
                $scheduled->update(['effective_on' => $start]);

                // Si se renueva por adelantado, la tarea diaria lo aplica al empezar.
                if ($start->lessThanOrEqualTo(today())) {
                    $this->engine->applyTerms($subscription, $scheduled);
                }
            }

            if ($previous === SubscriptionStatus::Active) {
                $this->engine->record($subscription, SubscriptionEventType::Renewed);
            } else {
                $this->engine->transition(
                    $subscription,
                    SubscriptionStatus::Active,
                    'Renovación registrada',
                    $previous === SubscriptionStatus::Suspended ? SubscriptionEventType::Reactivated : SubscriptionEventType::Renewed,
                );
            }

            return $renewal;
        });
    }

    private function resumeDate(?string $startsOn, CarbonInterface $next): CarbonInterface
    {
        if (blank($startsOn)) {
            throw ValidationException::withMessages(['starts_on' => 'Indica desde qué fecha se retoma el servicio.']);
        }

        $start = Date::parse($startsOn)->startOfDay();

        if ($start->lessThan($next) || $start->greaterThan(today())) {
            throw ValidationException::withMessages([
                'starts_on' => "La fecha debe estar entre el {$next->format('d/m/Y')} y hoy.",
            ]);
        }

        return $start;
    }

    /**
     * @param  string|null  $authorization  Motivo para registrarlo sin pago; null si está pagado.
     */
    private function registerPeriod(
        Subscription $subscription,
        SubscriptionHistory $terms,
        CarbonInterface $start,
        CarbonInterface $anchor,
        ?string $authorization,
        User $actor,
    ): SubscriptionRenewal {
        $end = SubscriptionPeriod::endFor($anchor, $start, $terms->billing_period);

        if ($end->lessThan(today())) {
            throw ValidationException::withMessages([
                'starts_on' => "Con esa fecha el período terminaría el {$end->format('d/m/Y')}, que ya pasó. Elige una más reciente.",
            ]);
        }

        $support = $this->charges->backing($subscription, $terms, $authorization, $actor);
        $number = (int) $subscription->renewals()->max('number') + 1;

        /** @var SubscriptionRenewal $renewal */
        $renewal = $subscription->renewals()->create([
            'history_id' => $terms->id,
            'number' => $number,
            'starts_on' => $start,
            'ends_on' => $end,
            'billing_period' => $terms->billing_period,
            'currency' => $terms->currency,
            'amount' => $terms->price,
            'backing' => $authorization === null ? PaymentBacking::Paid : PaymentBacking::Authorized,
            ...$support,
            'confirmed_by' => $actor->id,
        ]);

        $subscription->anchor_on = $anchor;
        $subscription->period_starts_on = $start;
        $subscription->period_ends_on = $end;
        $subscription->save();

        $this->audit->record($subscription, $number === 1 ? 'activated' : 'renewed', null, new: [
            'period' => "{$start->format('d/m/Y')} – {$end->format('d/m/Y')}",
            'amount' => "{$renewal->amount} {$renewal->currency->value}",
            'backing' => $renewal->backing->label(),
            'detail' => $renewal->payment_reference ?? $renewal->authorization_reason,
        ]);

        return $renewal;
    }
}
