<?php

namespace App\Services\Infrastructure;

use App\Enums\CostCycle;
use App\Enums\CostStatus;
use App\Models\InfrastructureCost;
use App\Models\InfrastructureCostPayment;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gastos de infraestructura: lo esperado y lo pagado. No toca los cobros a
 * clientes ni paga nada a los proveedores.
 */
class CostService
{
    private const SUMMARY = ['name', 'category', 'provider_id', 'server_id', 'installation_id', 'product_id', 'cycle', 'amount', 'currency'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): InfrastructureCost
    {
        return DB::transaction(function () use ($data, $actor) {
            $cost = new InfrastructureCost($data);
            $cost->forceFill(['due_day' => $cost->next_due_on?->day, 'status' => CostStatus::Active, 'created_by' => $actor->id])->save();
            $this->audit->record($cost, 'created', "Costo {$cost->name}", new: array_filter($cost->only(self::SUMMARY), fn ($value) => $value !== null));

            return $cost;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(InfrastructureCost $cost, array $data): void
    {
        DB::transaction(function () use ($cost, $data) {
            $cost = InfrastructureCost::query()->lockForUpdate()->findOrFail($cost->id);
            $cost->fill($data);

            if (! $cost->isDirty()) {
                return;
            }

            $changes = array_keys($cost->getDirty());
            $old = Arr::only($cost->getOriginal(), $changes);

            if ($cost->isDirty('next_due_on')) {
                $cost->due_day = $cost->next_due_on?->day;
            }

            $cost->save();
            $this->audit->record($cost, 'updated', null, $old, $cost->only($changes));
        });
    }

    public function changeStatus(InfrastructureCost $cost, CostStatus $status, ?string $note): void
    {
        DB::transaction(function () use ($cost, $status, $note) {
            if ($cost->status === $status) {
                throw ValidationException::withMessages(['status' => "El costo ya está {$status->label()}."]);
            }

            $old = $cost->status;
            $cost->forceFill(['status' => $status])->save();
            $this->audit->record($cost, 'status_changed', $note, ['status' => $old], ['status' => $status]);
        });
    }

    /**
     * Registra un pago ya hecho y mueve el próximo vencimiento un periodo.
     *
     * @param  array<string, mixed>  $data
     */
    public function pay(InfrastructureCost $cost, array $data, User $actor): void
    {
        DB::transaction(function () use ($cost, $data, $actor) {
            $cost = InfrastructureCost::query()->lockForUpdate()->findOrFail($cost->id);

            if ($cost->status === CostStatus::Ended) {
                throw ValidationException::withMessages(['record' => 'El costo está finalizado: actívalo para registrar otro pago.']);
            }

            $due = $cost->next_due_on;
            $next = $due === null ? null : $cost->dueAfter($due);

            /** @var InfrastructureCostPayment $payment */
            $payment = $cost->payments()->make($data);
            $payment->forceFill(['due_on' => $due, 'next_due_on' => $next, 'created_by' => $actor->id])->save();

            $cost->forceFill(['next_due_on' => $next, 'status' => $cost->cycle === CostCycle::Once ? CostStatus::Ended : $cost->status])->save();

            $this->audit->record($cost, 'paid', $payment->reference ? "Referencia {$payment->reference}" : null, new: $payment->only(['amount', 'currency', 'paid_on']));
        });
    }

    public function voidPayment(InfrastructureCost $cost, InfrastructureCostPayment $payment, string $reason, User $actor): void
    {
        DB::transaction(function () use ($cost, $payment, $reason, $actor) {
            $cost = InfrastructureCost::query()->lockForUpdate()->findOrFail($cost->id);
            $payment = InfrastructureCostPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->voided_at !== null) {
                throw ValidationException::withMessages(['record' => 'El pago ya está anulado.']);
            }

            $payment->forceFill(['voided_at' => now(), 'voided_by' => $actor->id, 'void_reason' => $reason])->save();

            // Ese periodo vuelve a estar pendiente, salvo que la fecha ya haya cambiado después.
            if ($payment->due_on !== null && $cost->next_due_on?->toDateString() === $payment->next_due_on?->toDateString()) {
                $cost->next_due_on = $payment->due_on;
            }

            if ($cost->cycle === CostCycle::Once && $cost->status === CostStatus::Ended) {
                $cost->status = CostStatus::Active;
            }

            $cost->save();
            $this->audit->record($cost, 'payment_voided', $reason, $payment->only(['amount', 'currency', 'paid_on']));
        });
    }

    public function delete(InfrastructureCost $cost): void
    {
        DB::transaction(function () use ($cost) {
            if (! $cost->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'El costo tiene pagos: finalízalo en lugar de eliminarlo.']);
            }

            $this->audit->record($cost, 'deleted', "Costo {$cost->name} eliminado", $cost->only(self::SUMMARY));
            $cost->delete();
        });
    }
}
