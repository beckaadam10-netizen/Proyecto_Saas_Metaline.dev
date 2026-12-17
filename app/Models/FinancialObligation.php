<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\ObligationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Cuenta por cobrar. Lo pagado sale siempre de los pagos confirmados menos
 * sus reembolsos (scope withPaid). No se elimina: se cancela.
 *
 * @property int $id
 * @property string|null $code
 * @property int $client_id
 * @property ServiceType $service_type
 * @property string|null $source_type
 * @property int|null $source_id
 * @property string|null $source_key
 * @property string $concept
 * @property string|null $description
 * @property Currency $currency
 * @property string $amount
 * @property Carbon $issued_on
 * @property Carbon $due_on
 * @property Carbon|null $cancelled_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property string|null $paid_amount Solo con el scope withPaid.
 */
class FinancialObligation extends Model
{
    public const CODE_PREFIX = 'CXC-';

    protected $fillable = ['service_type', 'concept', 'description', 'currency', 'amount', 'issued_on', 'due_on'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Las cuentas por cobrar no se eliminan: se cancelan.'));
    }

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'currency' => Currency::class,
            'amount' => 'decimal:2',
            'issued_on' => 'date',
            'due_on' => 'date',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Período de suscripción que se registró con esta cuenta.
     *
     * @return HasOne<SubscriptionRenewal, $this>
     */
    public function renewal(): HasOne
    {
        return $this->hasOne(SubscriptionRenewal::class, 'obligation_id');
    }

    /**
     * @return HasMany<PaymentAllocation, $this>
     */
    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'obligation_id');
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
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Expresión SQL de lo pagado: pagos recibidos menos lo reembolsado.
     */
    public static function paidSql(): string
    {
        $received = implode(',', array_map(fn (PaymentStatus $status) => "'{$status->value}'", PaymentStatus::received()));

        return <<<SQL
            (COALESCE((
                SELECT SUM(payment_allocations.amount) FROM payment_allocations
                INNER JOIN payments ON payments.id = payment_allocations.payment_id
                WHERE payment_allocations.obligation_id = financial_obligations.id
                AND payments.status IN ({$received})
            ), 0) - COALESCE((
                SELECT SUM(refunds.amount) FROM refunds
                INNER JOIN payment_allocations ON payment_allocations.id = refunds.allocation_id
                WHERE payment_allocations.obligation_id = financial_obligations.id
            ), 0))
            SQL;
    }

    /**
     * Agrega paid_amount en la misma consulta.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithPaid(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('financial_obligations.*');
        }

        $query->selectRaw(self::paidSql().' as paid_amount');
    }

    /**
     * Con saldo pendiente de cobro.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('cancelled_at')->whereRaw(self::paidSql().' < financial_obligations.amount');
    }

    /**
     * Equivale a status(), pero en SQL.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInStatus(Builder $query, ObligationStatus $status): void
    {
        match ($status) {
            ObligationStatus::Cancelled => $query->whereNotNull('cancelled_at'),
            ObligationStatus::Paid => $query->whereNull('cancelled_at')->whereRaw(self::paidSql().' >= financial_obligations.amount'),
            ObligationStatus::Overdue => $query->open()->whereDate('due_on', '<', today()),
            ObligationStatus::Partial => $query->open()->whereDate('due_on', '>=', today())->whereRaw(self::paidSql().' > 0'),
            ObligationStatus::Pending => $query->open()->whereDate('due_on', '>=', today())->whereRaw(self::paidSql().' <= 0'),
        };
    }

    /**
     * Lo pagado, en centavos. Consulta la base si no se cargó con withPaid.
     */
    public function paidCents(): int
    {
        return Money::cents($this->attributes['paid_amount']
            ?? self::query()->whereKey($this->id)->selectRaw(self::paidSql().' as paid_amount')->value('paid_amount'));
    }

    public function balanceCents(): int
    {
        return $this->cancelled_at !== null ? 0 : max(0, Money::cents($this->amount) - $this->paidCents());
    }

    /**
     * La usa un pago pendiente de confirmar o uno recibido que no se haya
     * reembolsado por completo.
     */
    public function isInUse(): bool
    {
        return $this->paidCents() > 0
            || $this->allocations()
                ->whereHas('payment', fn ($payment) => $payment->where('status', PaymentStatus::Pending->value))
                ->exists();
    }

    public function status(): ObligationStatus
    {
        return match (true) {
            $this->cancelled_at !== null => ObligationStatus::Cancelled,
            $this->balanceCents() === 0 => ObligationStatus::Paid,
            $this->due_on->lessThan(today()) => ObligationStatus::Overdue,
            $this->paidCents() > 0 => ObligationStatus::Partial,
            default => ObligationStatus::Pending,
        };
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
            ->orWhereHas('client', fn (Builder $client) => $client
                ->where('trade_name', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_id', 'like', $like)));
    }
}
