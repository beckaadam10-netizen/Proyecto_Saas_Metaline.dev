<?php

namespace App\Support;

use App\Enums\CostCategory;
use App\Enums\CostCycle;
use App\Enums\CostStatus;
use App\Enums\Currency;
use App\Models\AuditLog;
use App\Models\InfrastructureCost;
use App\Models\InfrastructureCostPayment;
use App\Models\InfrastructureProvider;
use App\Models\Installation;
use App\Models\SaasProduct;
use App\Models\Server;
use Illuminate\Support\Collection;

/**
 * Datos de los costos que recibe React. De servidores e instalaciones solo
 * salen sus nombres: Facturación no ve datos técnicos.
 */
final class CostPresenter
{
    /** Relaciones que usa cost(). */
    public const WITH = ['provider:id,name', 'server:id,name', 'product:id,name', 'installation:id,code,client_id', 'installation.client:id,trade_name'];

    /**
     * @return array<string, mixed>
     */
    public static function cost(InfrastructureCost $cost): array
    {
        $monthly = $cost->monthlyAmount();

        return [
            'id' => $cost->id,
            'name' => $cost->name,
            'category' => $cost->category->value,
            'categoryLabel' => $cost->category->label(),
            'provider' => $cost->provider?->name,
            'server' => $cost->server?->name,
            'product' => $cost->product?->name,
            'installation' => $cost->installation ? "{$cost->installation->code} · {$cost->installation->client->trade_name}" : null,
            'cycle' => $cost->cycle->value,
            'cycleLabel' => $cost->cycle->label(),
            'amount' => (float) $cost->amount,
            'monthlyAmount' => $monthly === null ? null : round($monthly, 2),
            'currency' => $cost->currency->value,
            'nextDueOn' => $cost->next_due_on?->toDateString(),
            'dueState' => $cost->dueState(),
            'status' => $cost->status->value,
            'statusLabel' => $cost->status->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(InfrastructureCost $cost): array
    {
        return [
            ...self::cost($cost),
            'providerId' => $cost->provider_id,
            'serverId' => $cost->server_id,
            'installationId' => $cost->installation_id,
            'productId' => $cost->product_id,
            'notes' => $cost->notes,
            'createdBy' => $cost->creator?->name,
            'createdAt' => $cost->created_at?->toIso8601String(),
            'payments' => $cost->payments->map(fn (InfrastructureCostPayment $payment) => [
                'id' => $payment->id,
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency->value,
                'paidOn' => $payment->paid_on->toDateString(),
                'dueOn' => $payment->due_on?->toDateString(),
                'reference' => $payment->reference,
                'notes' => $payment->notes,
                'createdBy' => $payment->creator?->name,
                'voidedAt' => $payment->voided_at?->toIso8601String(),
                'voidedBy' => $payment->voider?->name,
                'voidReason' => $payment->void_reason,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function form(): array
    {
        $option = fn ($record) => ['value' => (string) $record->id, 'label' => $record->name];

        return [
            'categories' => CostCategory::options(),
            'cycles' => CostCycle::options(),
            'currencies' => Currency::options(),
            'providers' => InfrastructureProvider::query()->orderBy('name')->get(['id', 'name'])->map($option),
            'servers' => Server::query()->orderBy('name')->get(['id', 'name'])->map($option),
            'products' => SaasProduct::query()->orderBy('name')->get(['id', 'name'])->map($option),
            'installations' => Installation::query()->with(['client:id,trade_name', 'product:id,name', 'project:id,name'])->orderBy('code')->get()
                ->map(fn (Installation $installation) => [
                    'value' => (string) $installation->id,
                    'label' => "{$installation->code} · {$installation->targetName()} · {$installation->client->trade_name}",
                ]),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $ids = fn (string $field) => $logs->flatMap(fn (AuditLog $log) => [($log->old_values ?? [])[$field] ?? null, ($log->new_values ?? [])[$field] ?? null])->filter()->unique();
        $names = [
            'provider_id' => InfrastructureProvider::query()->whereIn('id', $ids('provider_id'))->pluck('name', 'id'),
            'server_id' => Server::query()->whereIn('id', $ids('server_id'))->pluck('name', 'id'),
            'installation_id' => Installation::query()->whereIn('id', $ids('installation_id'))->pluck('code', 'id'),
            'product_id' => SaasProduct::query()->whereIn('id', $ids('product_id'))->pluck('name', 'id'),
        ];

        $display = fn (string $field, mixed $value) => match ($field) {
            'provider_id', 'server_id', 'installation_id', 'product_id' => $names[$field][$value] ?? "#{$value}",
            'category' => CostCategory::tryFrom($value)?->label() ?? $value,
            'cycle' => CostCycle::tryFrom($value)?->label() ?? $value,
            'status' => CostStatus::tryFrom($value)?->label() ?? $value,
            default => $value,
        };

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::LABELS, $display))->values()->all();
    }

    private const LABELS = [
        'name' => 'Nombre',
        'category' => 'Servicio',
        'provider_id' => 'Proveedor',
        'server_id' => 'Servidor',
        'installation_id' => 'Instalación',
        'product_id' => 'Producto',
        'cycle' => 'Frecuencia',
        'amount' => 'Importe',
        'currency' => 'Moneda',
        'next_due_on' => 'Próximo vencimiento',
        'paid_on' => 'Pagado el',
        'status' => 'Estado',
        'notes' => 'Observaciones',
    ];
}
