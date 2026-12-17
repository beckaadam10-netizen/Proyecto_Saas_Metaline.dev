<?php

namespace App\Services\Billing;

use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\FinancialObligation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use App\Support\Money;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Cuentas por cobrar: alta, corrección y cancelación. Lo pagado no se
 * escribe nunca aquí: se calcula desde los pagos.
 */
class ObligationService
{
    use LocksClientAccount;

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Client $client, array $data, User $actor): FinancialObligation
    {
        return $this->forClient($client->id, function () use ($client, $data, $actor) {
            $obligation = new FinancialObligation(Arr::only($data, [
                'service_type', 'concept', 'description', 'currency', 'amount', 'issued_on', 'due_on',
            ]));
            $obligation->client_id = $client->id;
            $obligation->created_by = $actor->id;
            $obligation->save();
            $obligation->forceFill(['code' => FinancialObligation::codeFor($obligation->id)])->save();

            $this->audit->record($obligation, 'created', "Cuenta por cobrar {$obligation->code}", new: [
                ...$obligation->only(['concept', 'issued_on', 'due_on']),
                'amount' => $this->describe($obligation),
            ]);

            return $obligation;
        });
    }

    /**
     * El importe solo se corrige mientras ningún pago la usa.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(FinancialObligation $obligation, array $data): void
    {
        $this->forClient($obligation->client_id, function () use ($obligation, $data) {
            $obligation->refresh();
            $this->ensureNotCancelled($obligation);

            $oldAmount = $this->describe($obligation);
            $obligation->fill(Arr::only($data, ['service_type', 'concept', 'description', 'amount', 'due_on']));

            if (! $obligation->isDirty()) {
                return;
            }

            if ($obligation->isDirty('amount') && $this->isInUse($obligation)) {
                throw ValidationException::withMessages([
                    'amount' => 'Hay pagos aplicados a esta cuenta: el importe ya no se puede cambiar.',
                ]);
            }

            $changes = array_keys($obligation->getDirty());
            $old = Arr::only($obligation->getOriginal(), $changes);
            $obligation->save();
            $new = $obligation->only($changes);

            if (in_array('amount', $changes, true)) {
                [$old['amount'], $new['amount']] = [$oldAmount, $this->describe($obligation)];
            }

            $this->audit->record($obligation, 'updated', 'Datos corregidos', $old, $new);
        });
    }

    public function cancel(FinancialObligation $obligation, string $reason): void
    {
        $this->forClient($obligation->client_id, function () use ($obligation, $reason) {
            $obligation->refresh();
            $this->ensureNotCancelled($obligation);

            if ($this->isInUse($obligation)) {
                throw ValidationException::withMessages([
                    'record' => 'Tiene pagos aplicados. Anúlalos, recházalos o reembólsalos antes de cancelar la cuenta.',
                ]);
            }

            $obligation->forceFill(['cancelled_at' => now()])->save();

            $this->audit->record($obligation, 'cancelled', "Motivo: {$reason}");
        });
    }

    /**
     * La usa un pago pendiente de confirmar o uno recibido que no se haya
     * reembolsado por completo.
     */
    private function isInUse(FinancialObligation $obligation): bool
    {
        return $obligation->paidCents() > 0
            || $obligation->allocations()
                ->whereHas('payment', fn ($payment) => $payment->where('status', PaymentStatus::Pending->value))
                ->exists();
    }

    private function ensureNotCancelled(FinancialObligation $obligation): void
    {
        if ($obligation->cancelled_at !== null) {
            throw ValidationException::withMessages(['record' => 'La cuenta está cancelada y ya no se puede modificar.']);
        }
    }

    private function describe(FinancialObligation $obligation): string
    {
        return Money::fromCents(Money::cents($obligation->amount)).' '.$obligation->currency->value;
    }
}
