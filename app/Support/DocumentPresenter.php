<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\BillingDocument;
use App\Models\BillingIssuer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Convierte los documentos comerciales en los datos que recibe React.
 */
final class DocumentPresenter
{
    /**
     * Requiere el scope forList.
     *
     * @return array<string, mixed>
     */
    public static function item(BillingDocument $document): array
    {
        return [
            'id' => $document->id,
            'code' => $document->code,
            'type' => $document->type->value,
            'typeLabel' => $document->type->label(),
            'client' => ['id' => $document->client_id, 'name' => $document->client->trade_name],
            'concept' => $document->concept,
            'fiscalNumber' => collect([$document->fiscal_series, $document->fiscal_number])->filter()->implode(' ') ?: null,
            'currency' => $document->currency->value,
            'total' => (float) $document->total,
            'issuedOn' => $document->issued_on->toDateString(),
            'dueOn' => $document->due_on?->toDateString(),
            'status' => $document->status()->value,
            'statusLabel' => $document->status()->label(),
            // Los que genera el sistema siempre tienen PDF; una factura, si se adjuntó.
            'hasFile' => $document->type->isGenerated() || $document->file !== null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(BillingDocument $document): array
    {
        $link = fn ($record) => $record ? ['id' => $record->id, 'code' => $record->code] : null;

        return [
            ...self::item($document),
            'subtotal' => (float) $document->subtotal,
            'discount' => (float) $document->discount,
            'tax' => (float) $document->tax,
            'notes' => $document->notes,
            'issuer' => $document->issuer,
            'recipient' => $document->recipient,
            'obligation' => $link($document->obligation),
            'payment' => $link($document->payment),
            'createdBy' => $document->creator?->name,
            'createdAt' => $document->created_at?->toIso8601String(),
        ];
    }

    /**
     * Los últimos documentos de una cuenta, un pago o un cliente.
     *
     * @param  array<string, int>  $where
     * @return list<array<string, mixed>>
     */
    public static function listFor(array $where): array
    {
        return BillingDocument::query()
            ->forList()
            ->where(fn (Builder $query) => $query->where($where))
            ->latest('id')
            ->limit(self::RECENT)
            ->get()
            ->map(fn (BillingDocument $document) => self::item($document))
            ->all();
    }

    private const RECENT = 20;

    /**
     * @return array<string, string>
     */
    public static function issuer(): array
    {
        return array_map(strval(...), BillingIssuer::current()->only(BillingIssuer::FIELDS));
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, [], fn (string $field, mixed $value) => $value))->values()->all();
    }
}
