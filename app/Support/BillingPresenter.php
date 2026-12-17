<?php

namespace App\Support;

use App\Enums\ObligationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentMethod;
use App\Models\Refund;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Convierte los datos financieros en lo que recibe React.
 */
final class BillingPresenter
{
    /**
     * Requiere client y el scope withPaid.
     *
     * @return array<string, mixed>
     */
    public static function obligation(FinancialObligation $obligation): array
    {
        return [
            'id' => $obligation->id,
            'code' => $obligation->code,
            'client' => ['id' => $obligation->client_id, 'name' => $obligation->client->trade_name],
            'serviceType' => $obligation->service_type->value,
            'serviceTypeLabel' => $obligation->service_type->label(),
            'concept' => $obligation->concept,
            'currency' => $obligation->currency->value,
            'amount' => (float) $obligation->amount,
            'paid' => $obligation->paidCents() / 100,
            'balance' => $obligation->balanceCents() / 100,
            'issuedOn' => $obligation->issued_on->toDateString(),
            'dueOn' => $obligation->due_on->toDateString(),
            'daysLeft' => (int) today()->diffInDays($obligation->due_on),
            'status' => $obligation->status()->value,
            'statusLabel' => $obligation->status()->label(),
        ];
    }

    /**
     * Requiere client y method.
     *
     * @return array<string, mixed>
     */
    public static function payment(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'code' => $payment->code,
            'client' => ['id' => $payment->client_id, 'name' => $payment->client->trade_name],
            'method' => $payment->method->name,
            'reference' => $payment->reference,
            'concept' => $payment->concept,
            'currency' => $payment->currency->value,
            'amount' => (float) $payment->amount,
            'paidOn' => $payment->paid_on->toDateString(),
            'status' => $payment->status->value,
            'statusLabel' => $payment->status->label(),
        ];
    }

    /**
     * Requiere además allocations.obligation, allocations.refunds, refunds y
     * attachments.
     *
     * @return array<string, mixed>
     */
    public static function paymentDetail(Payment $payment): array
    {
        return [
            ...self::payment($payment),
            'serviceTypeLabel' => $payment->service_type->label(),
            'description' => $payment->description,
            'notes' => $payment->notes,
            'registeredBy' => $payment->registrar?->name,
            'registeredAt' => $payment->created_at?->toIso8601String(),
            'confirmedBy' => $payment->confirmer?->name,
            'confirmedAt' => $payment->confirmed_at?->toIso8601String(),
            'credit' => $payment->creditCents() / 100,
            'refunded' => $payment->refundedCents() / 100,
            'attachments' => $payment->attachments->map(fn (Attachment $attachment) => [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'size' => $attachment->size,
                'uploadedBy' => $attachment->uploader?->name,
                'createdAt' => $attachment->created_at?->toIso8601String(),
            ])->values()->all(),
            'allocations' => $payment->allocations->map(fn (PaymentAllocation $item) => [
                'id' => $item->id,
                'obligationId' => $item->obligation_id,
                'code' => $item->obligation->code,
                'concept' => $item->obligation->concept,
                'amount' => (float) $item->amount,
                'net' => $item->netCents() / 100,
            ])->values()->all(),
            'refunds' => $payment->refunds->map(fn (Refund $refund) => [
                'id' => $refund->id,
                'amount' => (float) $refund->amount,
                'refundedOn' => $refund->refunded_on->toDateString(),
                'method' => $refund->method->name,
                'reference' => $refund->reference,
                'reason' => $refund->reason,
                'source' => $refund->allocation?->obligation->code ?? 'Saldo a favor',
                'createdBy' => $refund->creator?->name,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function movement(FinancialMovement $movement): array
    {
        return [
            'id' => $movement->id,
            'typeLabel' => $movement->type->label(),
            'amount' => (float) $movement->amount,
            'currency' => $movement->currency->value,
            'occurredOn' => $movement->occurred_on->toDateString(),
            'createdAt' => $movement->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function method(PaymentMethod $method): array
    {
        return [
            'id' => $method->id,
            'name' => $method->name,
            'type' => $method->type->value,
            'typeLabel' => $method->type->label(),
            'requiresReference' => $method->requires_reference,
            'bankName' => $method->bank_name,
            'accountAlias' => $method->account_alias,
            'accountLast4' => $method->account_last4,
            'notes' => $method->notes,
            'isActive' => $method->is_active,
        ];
    }

    /**
     * Métodos que se pueden elegir: los activos y el que ya tenía el pago.
     *
     * @return list<array{value: string, label: string, requiresReference: bool}>
     */
    public static function methodOptions(?int $include = null): array
    {
        return PaymentMethod::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $include))
            ->orderBy('name')
            ->get()
            ->map(fn (PaymentMethod $method) => [
                'value' => (string) $method->id,
                'label' => $method->account_last4 ? "{$method->name} (··{$method->account_last4})" : $method->name,
                'requiresReference' => $method->requires_reference,
            ])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function clientOptions(): array
    {
        return Client::query()
            ->orderBy('trade_name')
            ->get(['id', 'trade_name', 'code'])
            ->map(fn (Client $client) => ['value' => (string) $client->id, 'label' => "{$client->trade_name} ({$client->code})"])
            ->all();
    }

    /**
     * Cuentas de un cliente con saldo pendiente, primero las más antiguas.
     *
     * @return list<array<string, mixed>>
     */
    public static function openObligations(int $clientId): array
    {
        return FinancialObligation::query()
            ->with('client:id,trade_name')
            ->withPaid()
            ->open()
            ->where('client_id', $clientId)
            ->orderBy('due_on')
            ->orderBy('id')
            ->get()
            ->map(fn (FinancialObligation $obligation) => self::obligation($obligation))
            ->all();
    }

    /**
     * Situación de un cliente: deuda, vencido y saldo a favor por moneda,
     * sus cuentas con saldo y sus últimos pagos.
     *
     * @return array<string, mixed>
     */
    public static function clientAccount(int $clientId): array
    {
        $open = self::openObligations($clientId);
        $credits = Payment::query()
            ->where('client_id', $clientId)
            ->selectRaw('currency, SUM('.Payment::creditSql().') as credit')
            ->groupBy('currency')
            ->toBase()
            ->pluck('credit', 'currency')
            ->map(fn ($credit) => Money::cents($credit) / 100)
            ->filter();

        return [
            'totals' => collect($open)->pluck('currency')->merge($credits->keys())->unique()->sort()
                ->map(fn (string $currency) => [
                    'currency' => $currency,
                    'pending' => round(collect($open)->where('currency', $currency)->sum('balance'), 2),
                    'overdue' => round(collect($open)->where('currency', $currency)->where('status', ObligationStatus::Overdue->value)->sum('balance'), 2),
                    'credit' => $credits[$currency] ?? 0,
                ])->values()->all(),
            'obligations' => $open,
            'documents' => DocumentPresenter::listFor(['client_id' => $clientId]),
            'payments' => Payment::query()
                ->with(['client:id,trade_name', 'method:id,name'])
                ->select('payments.*')
                ->selectRaw(Payment::creditSql().' as credit_amount')
                ->where('client_id', $clientId)
                // Los que tienen saldo por aplicar, primero.
                ->orderByRaw('CASE WHEN '.Payment::creditSql().' > 0 THEN 0 ELSE 1 END')
                ->latest('paid_on')
                ->latest('id')
                ->limit(self::CLIENT_PAYMENTS)
                ->get()
                ->map(fn (Payment $payment) => [
                    ...self::payment($payment),
                    'credit' => Money::cents($payment->getAttribute('credit_amount')) / 100,
                ])->all(),
        ];
    }

    private const CLIENT_PAYMENTS = 10;

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $display = fn (string $field, mixed $value) => match ($field) {
            'status' => PaymentStatus::tryFrom($value)?->label() ?? $value,
            'service_type' => ServiceType::tryFrom($value)?->label() ?? $value,
            default => is_string($value) ? Str::limit($value, 200) : $value,
        };

        return $logs
            ->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::FIELD_LABELS, $display))
            ->values()
            ->all();
    }

    private const FIELD_LABELS = [
        'status' => 'Estado',
        'amount' => 'Importe',
        'method' => 'Método',
        'reference' => 'Referencia',
        'paid_on' => 'Fecha de pago',
        'concept' => 'Concepto',
        'service_type' => 'Tipo de servicio',
        'description' => 'Descripción',
        'notes' => 'Observaciones',
        'issued_on' => 'Emisión',
        'due_on' => 'Vencimiento',
        'refund' => 'Reembolso',
    ];
}
