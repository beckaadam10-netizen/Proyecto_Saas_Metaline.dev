<?php

namespace App\Services\Subscriptions;

use App\Enums\ServiceType;
use App\Enums\SubscriptionStatus;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Une las suscripciones con las cuentas por cobrar: cada período tiene una,
 * que se genera antes de activarlo o renovarlo.
 *
 * Pagarla nunca activa ni renueva por sí sola, y un reembolso posterior
 * nunca suspende: solo vuelve a abrir la deuda.
 *
 * Todos los métodos que escriben se llaman dentro de SubscriptionEngine::
 * locked, que ya bloqueó la cuenta del cliente.
 */
class SubscriptionChargeService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Cuenta del próximo período sin registrar, aunque esté cancelada.
     */
    public function next(Subscription $subscription): ?FinancialObligation
    {
        return FinancialObligation::query()->withPaid()->where('source_key', $this->nextKey($subscription))->first();
    }

    /**
     * La tarea programada debe generar la cuenta. Una que se canceló no se
     * vuelve a generar sola.
     */
    public function isDue(Subscription $subscription): bool
    {
        return in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::Grace], true)
            && $subscription->period_ends_on->lessThanOrEqualTo(today()->addDays(config('subscriptions.charge_days_before')))
            && Money::cents($this->nextTerms($subscription)->price) > 0
            && ! FinancialObligation::query()->where('source_key', $this->nextKey($subscription))->exists();
    }

    /**
     * Se puede generar a mano: la suscripción admite un período nuevo y no
     * tiene una cuenta abierta para él.
     */
    public function canGenerate(Subscription $subscription, ?FinancialObligation $next): bool
    {
        return ($subscription->status === SubscriptionStatus::Pending || $subscription->canRenew())
            && ($next === null || $next->cancelled_at !== null)
            && Money::cents($this->nextTerms($subscription)->price) > 0;
    }

    /**
     * Genera la cuenta del próximo período si todavía no existe.
     */
    public function ensure(Subscription $subscription, ?User $actor): ?FinancialObligation
    {
        return $this->next($subscription) ?? $this->generate($subscription, $actor);
    }

    /**
     * A pedido de una persona: reemplaza también a una cancelada.
     */
    public function regenerate(Subscription $subscription, User $actor): FinancialObligation
    {
        $next = $this->next($subscription);

        if (! $this->canGenerate($subscription, $next)) {
            throw ValidationException::withMessages([
                'record' => $next !== null && $next->cancelled_at === null
                    ? "El próximo período ya tiene su cobro: {$next->code}."
                    : 'Todavía no se puede generar el cobro del próximo período.',
            ]);
        }

        // La cancelada conserva su historial, pero cede su lugar.
        $next?->forceFill(['source_key' => "{$next->source_key}:cancelada:{$next->id}"])->save();

        return $this->generate($subscription, $actor);
    }

    /**
     * Antes de cambiar lo que se cobrará: si ya hay pagos para el próximo
     * período, el precio de ese período no se puede mover.
     */
    public function ensureCanChange(Subscription $subscription): void
    {
        $next = $this->next($subscription);

        if ($next !== null && $next->cancelled_at === null && $next->isInUse()) {
            throw ValidationException::withMessages([
                'record' => "El próximo período ya tiene pagos ({$next->code}). ".($subscription->starts_on === null
                    ? 'Activa la suscripción antes de cambiar sus condiciones.'
                    : 'Regístralo como renovado antes de cambiar las condiciones.'),
            ]);
        }
    }

    /**
     * Ajusta la cuenta abierta a las condiciones vigentes o programadas.
     */
    public function refresh(Subscription $subscription): void
    {
        $next = $this->next($subscription);
        $terms = $this->nextTerms($subscription);

        if ($next === null || $next->cancelled_at !== null || $next->isInUse()) {
            return;
        }

        if (Money::cents($terms->price) === 0) {
            $this->close($next, 'El nuevo precio es cero');

            return;
        }

        $old = "{$next->amount} {$next->currency->value}";
        $next->fill(['concept' => $this->concept($subscription, $terms), 'currency' => $terms->currency, 'amount' => $terms->price]);

        if ($next->isDirty()) {
            $next->save();
            $this->audit->record($next, 'updated', "Cambiaron las condiciones de {$subscription->code}", ['amount' => $old], ['amount' => "{$next->amount} {$next->currency->value}"]);
        }
    }

    /**
     * Al cancelar la suscripción ya no hay próximo período que cobrar.
     */
    public function cancelNext(Subscription $subscription): void
    {
        $next = $this->next($subscription);

        if ($next === null || $next->cancelled_at !== null) {
            return;
        }

        if ($next->isInUse()) {
            throw ValidationException::withMessages([
                'record' => "El próximo período ya tiene pagos ({$next->code}). Anúlalos, recházalos o reembólsalos antes de cancelar.",
            ]);
        }

        $this->close($next, "Se canceló {$subscription->code}");
    }

    /**
     * Respaldo del período a registrar. El pago se comprueba aquí, contra
     * los pagos confirmados: no basta con declararlo.
     *
     * @param  string|null  $authorization  Motivo para registrarlo sin pago.
     * @return array<string, mixed> Columnas de subscription_renewals.
     */
    public function backing(Subscription $subscription, SubscriptionHistory $terms, ?string $authorization, User $actor): array
    {
        // Al autorizar sin pago, la deuda debe quedar registrada.
        $next = $authorization === null ? $this->next($subscription) : $this->ensure($subscription, $actor);
        $open = $next !== null && $next->cancelled_at === null;
        $paid = $open && $next->balanceCents() === 0;

        if ($authorization !== null) {
            if ($paid) {
                throw ValidationException::withMessages(['backing' => "Este período ya está pagado ({$next->code}): no hace falta autorizarlo."]);
            }

            return [
                'authorization_reason' => $authorization,
                // La deuda sigue abierta: autorizar no es perdonar.
                'obligation_id' => $open ? $next->id : null,
            ];
        }

        if (! $paid) {
            throw ValidationException::withMessages(['backing' => match (true) {
                $next === null && Money::cents($terms->price) === 0 => 'Este período no tiene importe que cobrar: un administrador debe autorizarlo.',
                $next === null => 'Todavía no se generó el cobro de este período.',
                ! $open => "El cobro {$next->code} está cancelado. Genera uno nuevo o pide una autorización.",
                default => "Falta confirmar el pago de {$next->code}: queda un saldo de ".Money::fromCents($next->balanceCents())." {$next->currency->value}.",
            }]);
        }

        if ($next->currency !== $terms->currency || Money::cents($next->amount) !== Money::cents($terms->price)) {
            throw ValidationException::withMessages(['backing' => "El cobro {$next->code} no coincide con el precio acordado."]);
        }

        $payments = $next->allocations()->with('payment')->get()
            ->map(fn (PaymentAllocation $item) => $item->payment)
            ->filter(fn (Payment $payment) => $payment->status->isReceived());

        return [
            'paid_on' => $payments->max('paid_on'),
            'payment_reference' => Str::limit($payments->pluck('code')->unique()->implode(', '), 97),
            'obligation_id' => $next->id,
        ];
    }

    /**
     * Suscripciones que un pago recién confirmado dejó listas para activar o
     * renovar.
     *
     * @return list<string> Códigos.
     */
    public function readyAfter(Payment $payment): array
    {
        return FinancialObligation::query()
            ->withPaid()
            ->with('source')
            ->where('source_type', (new Subscription)->getMorphClass())
            ->whereNull('cancelled_at')
            ->whereDoesntHave('renewal')
            ->whereIn('id', $payment->allocations()->select('obligation_id'))
            ->get()
            ->filter(fn (FinancialObligation $obligation) => $obligation->balanceCents() === 0)
            ->map(fn (FinancialObligation $obligation) => $obligation->source->code)
            ->values()
            ->all();
    }

    private function generate(Subscription $subscription, ?User $actor): ?FinancialObligation
    {
        $terms = $this->nextTerms($subscription);

        if (Money::cents($terms->price) === 0) {
            return null;
        }

        $obligation = new FinancialObligation([
            'service_type' => ServiceType::Subscription,
            'concept' => $this->concept($subscription, $terms),
            'description' => "Empresa: {$subscription->tenant_name}",
            'currency' => $terms->currency,
            'amount' => $terms->price,
            'issued_on' => today(),
            // Activa: el último día cubierto. Si no, unos días para pagar.
            'due_on' => $subscription->status === SubscriptionStatus::Active && $subscription->isCovered()
                ? $subscription->period_ends_on
                : today()->addDays(config('subscriptions.charge_payment_days')),
        ]);
        $obligation->forceFill([
            'client_id' => $subscription->client_id,
            'source_type' => $subscription->getMorphClass(),
            'source_id' => $subscription->id,
            'source_key' => $this->nextKey($subscription),
            'created_by' => $actor?->id,
        ])->save();
        $obligation->forceFill(['code' => FinancialObligation::codeFor($obligation->id)])->save();

        $this->audit->record($obligation, 'created', "Cobro de {$subscription->code}", new: [
            'concept' => $obligation->concept,
            'due_on' => $obligation->due_on,
            'amount' => "{$obligation->amount} {$obligation->currency->value}",
        ]);

        return $obligation;
    }

    private function close(FinancialObligation $obligation, string $reason): void
    {
        $obligation->forceFill(['cancelled_at' => now()])->save();
        $this->audit->record($obligation, 'cancelled', "Motivo: {$reason}");
    }

    private function nextTerms(Subscription $subscription): SubscriptionHistory
    {
        // Uno ya cobrado que aún no entra en vigor también rige los siguientes.
        return $subscription->scheduledTerms()->first() ?? $subscription->currentTerms()->firstOrFail();
    }

    private function nextNumber(Subscription $subscription): int
    {
        return (int) $subscription->renewals()->max('number') + 1;
    }

    private function nextKey(Subscription $subscription): string
    {
        return "suscripcion:{$subscription->id}:periodo:{$this->nextNumber($subscription)}";
    }

    private function concept(Subscription $subscription, SubscriptionHistory $terms): string
    {
        return Str::limit("{$subscription->code}: {$terms->planName()} de {$terms->terms['product']['name']}, {$terms->billing_period->label()}, período {$this->nextNumber($subscription)}", 147);
    }
}
