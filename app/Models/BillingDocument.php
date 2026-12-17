<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\DocumentStatus;
use App\Enums\DocumentType;
use App\Enums\ObligationStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Proforma, recibo o factura registrada. No se modifica ni se elimina: se
 * anula y se genera otra.
 *
 * @property int $id
 * @property DocumentType $type
 * @property int $number
 * @property string $code
 * @property int $client_id
 * @property int|null $obligation_id
 * @property int|null $payment_id
 * @property array<string, string|null> $issuer
 * @property array<string, string|null> $recipient
 * @property string $concept
 * @property array<string, mixed> $details
 * @property string|null $notes
 * @property Currency $currency
 * @property string $subtotal
 * @property string $discount
 * @property string $tax
 * @property string $total
 * @property Carbon $issued_on
 * @property Carbon|null $due_on
 * @property string|null $fiscal_series
 * @property string|null $fiscal_number
 * @property string|null $live_key
 * @property Carbon|null $voided_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class BillingDocument extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(function (self $document) {
            if (array_diff(array_keys($document->getDirty()), ['voided_at', 'live_key', 'updated_at']) !== []) {
                throw new LogicException('Un documento emitido no se modifica: se anula.');
            }
        });
        static::deleting(fn () => throw new LogicException('Los documentos no se eliminan: se anulan.'));
    }

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'number' => 'integer',
            'issuer' => 'array',
            'recipient' => 'array',
            'details' => 'array',
            'currency' => Currency::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'issued_on' => 'date',
            'due_on' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<FinancialObligation, $this>
     */
    public function obligation(): BelongsTo
    {
        return $this->belongsTo(FinancialObligation::class, 'obligation_id');
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * PDF de una factura registrada.
     *
     * @return MorphOne<Attachment, $this>
     */
    public function file(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * Deja de valer también si se anuló el pago del recibo o se canceló la
     * cuenta de la proforma.
     */
    public function isVoid(): bool
    {
        return $this->voided_at !== null
            || ($this->type === DocumentType::Receipt && $this->payment?->status === PaymentStatus::Voided)
            || ($this->type === DocumentType::Proforma && $this->obligation?->cancelled_at !== null);
    }

    /**
     * Para no consultar de más, obligation debe cargarse con withPaid.
     */
    public function status(): DocumentStatus
    {
        if ($this->isVoid()) {
            return DocumentStatus::Voided;
        }

        if ($this->type === DocumentType::Receipt) {
            return DocumentStatus::Issued;
        }

        if ($this->obligation === null) {
            return $this->payment?->status->isReceived() ? DocumentStatus::Paid : DocumentStatus::Issued;
        }

        return match ($this->obligation->status()) {
            ObligationStatus::Paid => DocumentStatus::Paid,
            ObligationStatus::Partial => DocumentStatus::Partial,
            ObligationStatus::Overdue => DocumentStatus::Overdue,
            default => DocumentStatus::Issued,
        };
    }

    /**
     * Equivale a isVoid(), pero en SQL.
     *
     * @param  Builder<self>  $query
     */
    public function scopeVoided(Builder $query, bool $voided = true): void
    {
        $query->{$voided ? 'where' : 'whereNot'}(fn (Builder $query) => $query
            ->whereNotNull('voided_at')
            ->orWhere(fn (Builder $query) => $query
                ->where('type', DocumentType::Receipt->value)
                ->whereHas('payment', fn (Builder $payment) => $payment->where('status', PaymentStatus::Voided->value)))
            ->orWhere(fn (Builder $query) => $query
                ->where('type', DocumentType::Proforma->value)
                ->whereHas('obligation', fn (Builder $obligation) => $obligation->whereNotNull('cancelled_at'))));
    }

    /**
     * Datos para mostrar un listado sin consultas repetidas.
     *
     * @param  Builder<self>  $query
     */
    public function scopeForList(Builder $query): void
    {
        $query->with(['client:id,trade_name', 'payment:id,status', 'obligation' => fn ($obligation) => $obligation->withPaid(), 'file']);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(fn (Builder $query) => $query
            ->where('code', 'like', $like)
            ->orWhere('concept', 'like', $like)
            ->orWhere('fiscal_number', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client
                ->where('trade_name', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_id', 'like', $like)));
    }
}
