<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use LogicException;

/**
 * Pago recibido de un cliente. Solo lo modifica App\Services\Billing\
 * PaymentService; después de confirmarse, sus datos ya no cambian.
 *
 * @property int $id
 * @property string|null $code
 * @property int $client_id
 * @property int $payment_method_id
 * @property ServiceType $service_type
 * @property string $concept
 * @property string|null $description
 * @property Currency $currency
 * @property string $amount
 * @property Carbon $paid_on
 * @property string|null $reference
 * @property string|null $reference_key
 * @property string $submission_id
 * @property PaymentStatus $status
 * @property string|null $notes
 * @property int|null $registered_by
 * @property int|null $confirmed_by
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $created_at
 */
class Payment extends Model
{
    public const CODE_PREFIX = 'PAG-';

    /** Lo único que puede cambiar en un pago que ya se confirmó. */
    private const MUTABLE_AFTER_CONFIRMATION = ['status', 'reference_key', 'updated_at'];

    protected $fillable = [
        'payment_method_id', 'service_type', 'concept', 'description',
        'currency', 'amount', 'paid_on', 'reference', 'notes',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $payment) {
            if ($payment->getOriginal('confirmed_at') !== null
                && array_diff(array_keys($payment->getDirty()), self::MUTABLE_AFTER_CONFIRMATION) !== []) {
                throw new LogicException('Un pago confirmado no se modifica: se anula o se reembolsa.');
            }
        });
        static::deleting(fn () => throw new LogicException('Los pagos no se eliminan: se rechazan o se anulan.'));
    }

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'currency' => Currency::class,
            'amount' => 'decimal:2',
            'paid_on' => 'date',
            'status' => PaymentStatus::class,
            'confirmed_at' => 'datetime',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Identifica una operación bancaria: no distingue espacios, guiones ni
     * mayúsculas. Sin referencia (efectivo) no hay nada que comparar.
     */
    public static function referenceKeyFor(int $methodId, ?string $reference): ?string
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii((string) $reference)));

        return $normalized === '' ? null : hash('sha256', "{$methodId}|{$normalized}");
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<PaymentMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    /**
     * @return HasMany<FinancialMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(FinancialMovement::class);
    }

    /**
     * Comprobantes.
     *
     * @return MorphMany<Attachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Parte del pago sin aplicar ni reembolsar: saldo a favor del cliente.
     * Usa las relaciones allocations y refunds.
     */
    public function creditCents(): int
    {
        if (! $this->status->isReceived()) {
            return 0;
        }

        return Money::cents($this->amount)
            - $this->allocations->sum(fn (PaymentAllocation $item) => Money::cents($item->amount))
            - $this->refunds->whereNull('allocation_id')->sum(fn (Refund $refund) => Money::cents($refund->amount));
    }

    /**
     * Equivale a creditCents(), pero en SQL.
     */
    public static function creditSql(): string
    {
        $received = implode(',', array_map(fn (PaymentStatus $status) => "'{$status->value}'", PaymentStatus::received()));

        return <<<SQL
            (CASE WHEN payments.status IN ({$received}) THEN payments.amount
                - COALESCE((SELECT SUM(payment_allocations.amount) FROM payment_allocations WHERE payment_allocations.payment_id = payments.id), 0)
                - COALESCE((SELECT SUM(refunds.amount) FROM refunds WHERE refunds.payment_id = payments.id AND refunds.allocation_id IS NULL), 0)
            ELSE 0 END)
            SQL;
    }

    public function refundedCents(): int
    {
        return $this->refunds->sum(fn (Refund $refund) => Money::cents($refund->amount));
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
            ->orWhere('reference', 'like', $like)
            ->orWhere('concept', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client
                ->where('trade_name', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_id', 'like', $like)));
    }
}
