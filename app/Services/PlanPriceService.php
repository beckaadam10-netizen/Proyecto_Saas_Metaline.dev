<?php

namespace App\Services;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Precios de un plan. Un precio nunca se sobrescribe: al cambiarlo se cierra
 * el vigente y se registra otro, de modo que lo contratado se conserva.
 */
class PlanPriceService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Fija el precio vigente de un período. Si el importe no cambia, no
     * registra nada.
     */
    public function set(Plan $plan, BillingPeriod $period, string $amount, ?string $reason, User $actor): void
    {
        DB::transaction(function () use ($plan, $period, $amount, $reason, $actor) {
            $this->lock($plan);

            $amount = number_format((float) $amount, 2, '.', '');
            $current = $this->current($plan, $period);

            if ($current?->amount === $amount) {
                return;
            }

            if ($current !== null && $plan->status !== PlanStatus::Draft && blank($reason)) {
                throw ValidationException::withMessages([
                    'reason' => 'Indica el motivo del cambio de precio.',
                ]);
            }

            $now = now();
            $current?->update(['valid_until' => $now]);

            $price = new PlanPrice([
                'billing_period' => $period,
                'currency' => $plan->currency,
                'amount' => $amount,
                'valid_from' => $now,
                'reason' => $reason,
            ]);
            $price->created_by = $actor->id;
            $plan->prices()->save($price);

            $this->audit->record(
                $plan,
                'price_changed',
                $reason ? "Motivo: {$reason}" : null,
                $current ? [$period->value => $this->describe($current)] : [],
                [$period->value => $this->describe($price)],
            );
        });
    }

    /**
     * Deja de ofrecer el plan en un período de facturación.
     */
    public function retire(Plan $plan, PlanPrice $price): void
    {
        DB::transaction(function () use ($plan, $price) {
            $this->lock($plan);
            $price->refresh();

            if ($price->valid_until !== null) {
                return;
            }

            if ($plan->status === PlanStatus::Active && $plan->currentPrices()->count() === 1) {
                throw ValidationException::withMessages([
                    'record' => 'Un plan activo necesita al menos un precio. Registra otro antes de retirar este.',
                ]);
            }

            $this->close($plan, $price, 'Se deja de ofrecer en este período');
        });
    }

    /**
     * Cierra todos los precios vigentes (cambio de moneda de un borrador).
     */
    public function closeAll(Plan $plan, string $reason): void
    {
        DB::transaction(fn () => $plan->currentPrices()->get()
            ->each(fn (PlanPrice $price) => $this->close($plan, $price, $reason)));
    }

    private function close(Plan $plan, PlanPrice $price, string $reason): void
    {
        $price->update(['valid_until' => now()]);

        $this->audit->record($plan, 'price_retired', $reason, [$price->billing_period->value => $this->describe($price)]);
    }

    private function current(Plan $plan, BillingPeriod $period): ?PlanPrice
    {
        return $plan->currentPrices()->where('billing_period', $period->value)->first();
    }

    private function describe(PlanPrice $price): string
    {
        return "{$price->amount} {$price->currency->value}";
    }

    private function lock(Plan $plan): void
    {
        Plan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
        $plan->refresh();
    }
}
