<?php

namespace App\Services\Billing;

use App\Enums\MovementType;
use App\Enums\PaymentStatus;
use App\Models\FinancialMovement;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Refund;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

/**
 * Pagos: registro, confirmación, rechazo, anulación, reembolso y saldo a
 * favor.
 *
 * Registrar un pago no mueve dinero. Al confirmarlo se anota el ingreso en
 * el libro y baja el saldo de las cuentas. Cada operación bloquea primero la
 * cuenta del cliente: ver LocksClientAccount.
 */
class PaymentService
{
    use LocksClientAccount;

    private const EDITABLE = [
        'payment_method_id', 'service_type', 'concept', 'description',
        'currency', 'amount', 'paid_on', 'reference', 'notes',
    ];

    public function __construct(private AuditLogger $audit) {}

    /**
     * Registra un pago pendiente de confirmar. Si el mismo formulario llega
     * dos veces, devuelve el pago ya registrado.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $allocations  Importe por id de cuenta.
     */
    public function register(int $clientId, array $data, array $allocations, string $submissionId, User $actor): Payment
    {
        $existing = Payment::query()->where('submission_id', $submissionId)->first();

        if ($existing !== null) {
            return $existing;
        }

        try {
            return $this->forClient($clientId, function () use ($clientId, $data, $allocations, $submissionId, $actor) {
                $payment = new Payment(Arr::only($data, self::EDITABLE));
                $payment->forceFill([
                    'client_id' => $clientId,
                    'reference_key' => Payment::referenceKeyFor((int) $data['payment_method_id'], $data['reference'] ?? null),
                    'submission_id' => $submissionId,
                    'status' => PaymentStatus::Pending,
                    'registered_by' => $actor->id,
                ])->save();
                $payment->forceFill(['code' => Payment::codeFor($payment->id)])->save();

                $this->replaceAllocations($payment, $allocations, $actor);

                $this->audit->record($payment, 'created', "Pago {$payment->code} registrado, pendiente de confirmar", new: $this->summary($payment));

                return $payment;
            });
        } catch (UniqueConstraintViolationException) {
            // Dos envíos a la vez: gana el primero.
            return Payment::query()->where('submission_id', $submissionId)->first() ?? throw self::duplicatedReference();
        }
    }

    /**
     * Corrige un pago que todavía no se confirmó.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $allocations
     */
    public function update(Payment $payment, array $data, array $allocations, User $actor): void
    {
        try {
            $this->forClient($payment->client_id, function () use ($payment, $data, $allocations, $actor) {
                $this->reload($payment);
                $this->ensureStatus($payment, PaymentStatus::Pending, 'Solo se puede corregir un pago Pendiente. Uno confirmado se anula o se reembolsa.');

                $before = $this->summary($payment);

                $payment->fill(Arr::only($data, self::EDITABLE));
                $payment->reference_key = Payment::referenceKeyFor($payment->payment_method_id, $payment->reference);
                $payment->save();
                $this->replaceAllocations($payment, $allocations, $actor);
                $payment->unsetRelations();

                $after = $this->summary($payment);

                if ($before !== $after) {
                    $this->audit->record($payment, 'updated', 'Pago corregido antes de confirmar', array_diff_assoc($before, $after), array_diff_assoc($after, $before));
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw self::duplicatedReference();
        }
    }

    /**
     * El dinero se comprobó: se anota el ingreso y baja el saldo.
     */
    public function confirm(Payment $payment, User $actor): void
    {
        $this->forClient($payment->client_id, function () use ($payment, $actor) {
            $this->reload($payment);
            $this->ensureStatus($payment, PaymentStatus::Pending, 'Solo se puede confirmar un pago Pendiente.');

            $obligations = $this->obligations($payment->allocations->pluck('obligation_id')->all());

            // Otra confirmación pudo cubrir la cuenta mientras tanto.
            foreach ($payment->allocations as $allocation) {
                $this->ensureFits($obligations->find($allocation->obligation_id), Money::cents($allocation->amount), 'record');
            }

            $payment->forceFill([
                'status' => PaymentStatus::Confirmed,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ])->save();

            $this->move($payment, MovementType::Income, "payment:{$payment->id}:in", Money::cents($payment->amount), $payment->paid_on, $actor);

            $this->audit->record($payment, 'confirmed', null, ['status' => PaymentStatus::Pending], ['status' => PaymentStatus::Confirmed]);
        });
    }

    /**
     * El pago no se pudo comprobar. Nunca contó como ingreso.
     */
    public function reject(Payment $payment, string $reason): void
    {
        $this->forClient($payment->client_id, function () use ($payment, $reason) {
            $this->reload($payment);
            $this->ensureStatus($payment, PaymentStatus::Pending, 'Solo se puede rechazar un pago Pendiente.');

            $payment->forceFill(['status' => PaymentStatus::Rejected, 'reference_key' => null])->save();

            $this->audit->record($payment, 'rejected', "Motivo: {$reason}", ['status' => PaymentStatus::Pending], ['status' => PaymentStatus::Rejected]);
        });
    }

    /**
     * El pago se confirmó por error: el dinero nunca entró. Se revierte en la
     * misma fecha del pago, para que ese período quede bien. Si el dinero sí
     * entró y se devolvió, corresponde un reembolso.
     */
    public function void(Payment $payment, string $reason, User $actor): void
    {
        $this->forClient($payment->client_id, function () use ($payment, $reason, $actor) {
            $this->reload($payment);
            $this->ensureStatus($payment, PaymentStatus::Confirmed, 'Solo se puede anular un pago Confirmado y sin reembolsos.');

            $payment->forceFill(['status' => PaymentStatus::Voided, 'reference_key' => null])->save();

            $this->move($payment, MovementType::Void, "payment:{$payment->id}:void", -Money::cents($payment->amount), $payment->paid_on, $actor);

            $this->audit->record($payment, 'voided', "Motivo: {$reason}", ['status' => PaymentStatus::Confirmed], ['status' => PaymentStatus::Voided]);
        });
    }

    /**
     * Devuelve dinero: de una cuenta concreta, que vuelve a deber ese
     * importe, o del saldo a favor.
     *
     * @param  array{allocation_id: int|null, payment_method_id: int, amount: string, refunded_on: string, reference?: string|null, reason: string}  $data
     */
    public function refund(Payment $payment, array $data, string $submissionId, User $actor): Refund
    {
        $existing = Refund::query()->where('submission_id', $submissionId)->first();

        if ($existing !== null) {
            return $existing;
        }

        try {
            return $this->forClient($payment->client_id, function () use ($payment, $data, $submissionId, $actor) {
                $this->reload($payment);

                if (! in_array($payment->status, [PaymentStatus::Confirmed, PaymentStatus::PartiallyRefunded], true)) {
                    throw ValidationException::withMessages(['record' => 'Solo se puede reembolsar un pago confirmado.']);
                }

                $cents = Money::cents($data['amount']);
                $available = $payment->creditCents();

                if ($data['allocation_id'] !== null) {
                    /** @var PaymentAllocation $allocation */
                    $allocation = $payment->allocations->find($data['allocation_id'])
                        ?? throw ValidationException::withMessages(['allocation_id' => 'Esa cuenta no corresponde a este pago.']);
                    $available = $allocation->netCents();
                }

                if ($cents > $available) {
                    throw ValidationException::withMessages([
                        'amount' => 'Como máximo se pueden devolver '.Money::fromCents($available)." {$payment->currency->value} de ese concepto.",
                    ]);
                }

                $date = Date::parse($data['refunded_on'])->startOfDay();

                if ($date->lessThan($payment->paid_on)) {
                    throw ValidationException::withMessages(['refunded_on' => 'El reembolso no puede ser anterior al pago.']);
                }

                /** @var Refund $refund */
                $refund = $payment->refunds()->create([
                    'allocation_id' => $data['allocation_id'],
                    'payment_method_id' => $data['payment_method_id'],
                    'amount' => Money::fromCents($cents),
                    'refunded_on' => $date,
                    'reference' => $data['reference'] ?? null,
                    'reason' => $data['reason'],
                    'submission_id' => $submissionId,
                    'created_by' => $actor->id,
                ]);
                $payment->load('refunds');

                $previous = $payment->status;
                $payment->status = $payment->refundedCents() >= Money::cents($payment->amount)
                    ? PaymentStatus::Refunded
                    : PaymentStatus::PartiallyRefunded;
                $payment->save();

                $this->move($payment, MovementType::Refund, "refund:{$refund->id}", -$cents, $date, $actor, $refund);

                $this->audit->record(
                    $payment,
                    'refunded',
                    "Motivo: {$data['reason']}",
                    ['status' => $previous],
                    ['status' => $payment->status, 'refund' => "{$refund->amount} {$payment->currency->value}"],
                );

                return $refund;
            });
        } catch (UniqueConstraintViolationException) {
            return Refund::query()->where('submission_id', $submissionId)->firstOrFail();
        }
    }

    /**
     * Aplica el saldo a favor a otras cuentas. El ingreso ya se anotó: no
     * genera movimientos.
     *
     * @param  array<int, string>  $allocations
     */
    public function applyCredit(Payment $payment, array $allocations, User $actor): void
    {
        $this->forClient($payment->client_id, function () use ($payment, $allocations, $actor) {
            $this->reload($payment);

            $wanted = $this->positive($allocations);
            $credit = $payment->creditCents();

            if ($wanted === []) {
                throw ValidationException::withMessages(['allocations' => 'Indica a qué cuentas aplicar el saldo.']);
            }

            if (array_sum($wanted) > $credit) {
                throw ValidationException::withMessages([
                    'allocations' => 'El saldo a favor disponible es '.Money::fromCents($credit)." {$payment->currency->value}.",
                ]);
            }

            $obligations = $this->obligations(array_keys($wanted));
            $details = [];

            foreach ($wanted as $id => $cents) {
                $obligation = $this->matching($payment, $obligations, $id);
                $this->ensureFits($obligation, $cents, "allocations.{$id}");

                $allocation = $payment->allocations->firstWhere('obligation_id', $id);

                if ($allocation !== null) {
                    $allocation->update(['amount' => Money::fromCents(Money::cents($allocation->amount) + $cents)]);
                } else {
                    $payment->allocations()->create(['obligation_id' => $id, 'amount' => Money::fromCents($cents), 'created_by' => $actor->id]);
                }

                $details[$obligation->code] = Money::fromCents($cents)." {$payment->currency->value}";
            }

            $this->audit->record($payment, 'credit_applied', new: $details);
        });
    }

    // ── Apoyo ────────────────────────────────────────────────────────

    /**
     * @param  array<int, string>  $allocations
     */
    private function replaceAllocations(Payment $payment, array $allocations, User $actor): void
    {
        $wanted = $this->positive($allocations);

        if (array_sum($wanted) > Money::cents($payment->amount)) {
            throw ValidationException::withMessages(['allocations' => 'Lo aplicado a las cuentas supera el monto del pago.']);
        }

        $obligations = $this->obligations(array_keys($wanted));

        foreach ($wanted as $id => $cents) {
            $this->ensureFits($this->matching($payment, $obligations, $id), $cents, "allocations.{$id}");
        }

        $payment->allocations()->get()->each->delete();

        foreach ($wanted as $id => $cents) {
            $payment->allocations()->create(['obligation_id' => $id, 'amount' => Money::fromCents($cents), 'created_by' => $actor->id]);
        }
    }

    /**
     * @param  array<int, string|null>  $allocations
     * @return array<int, int> Centavos por id de cuenta, sin los vacíos.
     */
    private function positive(array $allocations): array
    {
        return array_filter(
            array_map(fn ($amount) => Money::cents($amount), $allocations),
            fn (int $cents, $id) => $cents > 0 && is_int($id),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * @param  Collection<int, FinancialObligation>  $obligations
     */
    private function matching(Payment $payment, Collection $obligations, int $id): FinancialObligation
    {
        $obligation = $obligations->find($id);

        if ($obligation === null || $obligation->client_id !== $payment->client_id) {
            throw ValidationException::withMessages(["allocations.{$id}" => 'Esa cuenta no es de este cliente.']);
        }

        if ($obligation->currency !== $payment->currency) {
            throw ValidationException::withMessages(["allocations.{$id}" => 'La cuenta está en otra moneda.']);
        }

        return $obligation;
    }

    private function ensureFits(?FinancialObligation $obligation, int $cents, string $field): void
    {
        $balance = $obligation?->balanceCents() ?? 0;

        if ($cents > $balance) {
            throw ValidationException::withMessages([
                $field => "La cuenta {$obligation?->code} solo tiene un saldo de ".Money::fromCents($balance)." {$obligation?->currency->value}. Corrige la distribución del pago.",
            ]);
        }
    }

    private function move(Payment $payment, MovementType $type, string $key, int $cents, CarbonInterface $date, User $actor, ?Refund $refund = null): void
    {
        FinancialMovement::create([
            'movement_key' => $key,
            'type' => $type,
            'client_id' => $payment->client_id,
            'payment_id' => $payment->id,
            'refund_id' => $refund?->id,
            'currency' => $payment->currency,
            'amount' => Money::fromCents($cents),
            'occurred_on' => $date,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * Datos legibles para el historial.
     *
     * @return array<string, string|null>
     */
    private function summary(Payment $payment): array
    {
        $payment->load(['method', 'allocations.obligation']);

        return [
            'amount' => "{$payment->amount} {$payment->currency->value}",
            'method' => $payment->method->name,
            'reference' => $payment->reference,
            'paid_on' => $payment->paid_on->format('Y-m-d'),
            'concept' => $payment->concept,
            'service_type' => $payment->service_type->value,
            'description' => $payment->description,
            'notes' => $payment->notes,
            ...$payment->allocations->mapWithKeys(fn (PaymentAllocation $item) => [
                $item->obligation->code => "{$item->amount} {$payment->currency->value}",
            ])->all(),
        ];
    }

    private function ensureStatus(Payment $payment, PaymentStatus $status, string $message): void
    {
        if ($payment->status !== $status) {
            throw ValidationException::withMessages(['record' => "{$message} Estado actual: {$payment->status->label()}."]);
        }
    }

    private function reload(Payment $payment): void
    {
        $payment->refresh()->load(['allocations.refunds', 'refunds']);
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, FinancialObligation>
     */
    private function obligations(array $ids): Collection
    {
        return FinancialObligation::query()->whereKey($ids)->withPaid()->get();
    }

    private static function duplicatedReference(): ValidationException
    {
        return ValidationException::withMessages([
            'reference' => 'Ya hay un pago registrado con esa referencia y ese método.',
        ]);
    }
}
