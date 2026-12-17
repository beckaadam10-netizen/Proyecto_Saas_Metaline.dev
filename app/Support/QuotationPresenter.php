<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\ProjectQuotation;
use App\Models\ProjectQuotationItem;
use Illuminate\Support\Collection;

/**
 * Convierte las cotizaciones en los datos que recibe React.
 */
final class QuotationPresenter
{
    /**
     * Requiere client.
     *
     * @return array<string, mixed>
     */
    public static function item(ProjectQuotation $quotation): array
    {
        $status = $quotation->currentStatus();

        return [
            'id' => $quotation->id,
            'reference' => $quotation->reference(),
            'revision' => $quotation->revision,
            'client' => ['id' => $quotation->client_id, 'name' => $quotation->client->trade_name],
            'projectName' => $quotation->project_name,
            'currency' => $quotation->currency->value,
            'total' => (float) $quotation->total,
            'issuedOn' => $quotation->issued_on?->toDateString(),
            'validUntil' => $quotation->valid_until->toDateString(),
            'daysLeft' => (int) today()->diffInDays($quotation->valid_until),
            'status' => $status->value,
            'statusLabel' => $status->label(),
        ];
    }

    /**
     * Requiere además items, project, creator y decider.
     *
     * @return array<string, mixed>
     */
    public static function detail(ProjectQuotation $quotation): array
    {
        return [
            ...self::item($quotation),
            'systemTypeLabel' => $quotation->system_type->label(),
            'description' => $quotation->description,
            'subtotal' => (float) $quotation->subtotal,
            'discount' => (float) $quotation->discount,
            'taxRate' => (float) $quotation->tax_rate,
            'tax' => (float) $quotation->tax,
            'terms' => $quotation->terms,
            'notes' => $quotation->notes,
            'project' => $quotation->project ? [
                'id' => $quotation->project->id,
                'code' => $quotation->project->code,
                'name' => $quotation->project->name,
                'budget' => $quotation->project->budget !== null ? (float) $quotation->project->budget : null,
                'currency' => $quotation->project->currency->value,
            ] : null,
            'decidedOn' => $quotation->decided_on?->toDateString(),
            'decisionNote' => $quotation->decision_note,
            'decidedBy' => $quotation->decider?->name,
            'createdBy' => $quotation->creator?->name,
            'createdAt' => $quotation->created_at?->toIso8601String(),
            'items' => $quotation->items->map(fn (ProjectQuotationItem $item) => [
                'id' => $item->id,
                'module' => $item->module,
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unitPrice' => (float) $item->unit_price,
                'amount' => (float) $item->amount,
            ])->values()->all(),
        ];
    }

    /**
     * Datos para el formulario de edición.
     *
     * @return array<string, mixed>
     */
    public static function form(ProjectQuotation $quotation): array
    {
        return [
            'id' => $quotation->id,
            'reference' => $quotation->reference(),
            'client' => $quotation->client->trade_name,
            'project_name' => $quotation->project_name,
            'system_type' => $quotation->system_type->value,
            'description' => $quotation->description ?? '',
            'currency' => $quotation->currency->value,
            'valid_until' => $quotation->valid_until->toDateString(),
            'discount' => (float) $quotation->discount > 0 ? $quotation->discount : '',
            'tax_rate' => (float) $quotation->tax_rate > 0 ? $quotation->tax_rate : '',
            'terms' => $quotation->terms ?? '',
            'notes' => $quotation->notes ?? '',
            'items' => $quotation->items->map(fn (ProjectQuotationItem $item) => [
                'module' => $item->module ?? '',
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        return $logs
            ->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, ['total' => 'Total'], fn (string $field, mixed $value) => $value))
            ->values()
            ->all();
    }
}
