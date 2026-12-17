<?php

namespace App\Models;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\ObligationStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTermsStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use LogicException;

/**
 * Suscripción de un cliente a un producto SaaS.
 *
 * Solo la modifican los servicios App\Services\Subscriptions\*, que validan
 * las transiciones, guardan el historial y registran los avisos. No se
 * elimina nunca: se cancela.
 *
 * @property int $id
 * @property string $uuid
 * @property string|null $code
 * @property int $client_id
 * @property int $product_id
 * @property int $plan_id
 * @property string $tenant_uuid
 * @property string $tenant_name
 * @property SubscriptionStatus $status
 * @property BillingPeriod $billing_period
 * @property Currency $currency
 * @property string $price
 * @property Carbon $contracted_on
 * @property Carbon|null $starts_on
 * @property Carbon|null $anchor_on
 * @property Carbon|null $period_starts_on
 * @property Carbon|null $period_ends_on
 * @property int $grace_days
 * @property Carbon|null $grace_ends_on
 * @property Carbon|null $suspended_at
 * @property Carbon|null $cancelled_at
 * @property string|null $notes
 * @property string|null $live_key
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Subscription extends Model
{
    public const CODE_PREFIX = 'SUS-';

    protected $fillable = ['tenant_name', 'grace_days', 'notes'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Las suscripciones no se eliminan: se cancelan.'));
    }

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'billing_period' => BillingPeriod::class,
            'currency' => Currency::class,
            'price' => 'decimal:2',
            'contracted_on' => 'date',
            'starts_on' => 'date',
            'anchor_on' => 'date',
            'period_starts_on' => 'date',
            'period_ends_on' => 'date',
            'grace_days' => 'integer',
            'grace_ends_on' => 'date',
            'suspended_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Identifica una contratación vigente. No distingue mayúsculas, acentos
     * ni espacios en el nombre de la empresa.
     */
    public static function liveKeyFor(int $clientId, int $productId, string $tenantName): string
    {
        return hash('sha256', "{$clientId}|{$productId}|".(Str::slug($tenantName) ?: Str::lower(trim($tenantName))));
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Versiones de lo contratado.
     *
     * @return HasMany<SubscriptionHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(SubscriptionHistory::class);
    }

    /**
     * @return HasOne<SubscriptionHistory, $this>
     */
    public function currentTerms(): HasOne
    {
        return $this->hasOne(SubscriptionHistory::class)->where('status', SubscriptionTermsStatus::Current->value);
    }

    /**
     * Cambio acordado que entrará en vigor al renovar.
     *
     * @return HasOne<SubscriptionHistory, $this>
     */
    public function scheduledTerms(): HasOne
    {
        return $this->hasOne(SubscriptionHistory::class)->where('status', SubscriptionTermsStatus::Scheduled->value);
    }

    /**
     * @return HasMany<SubscriptionLimit, $this>
     */
    public function limits(): HasMany
    {
        return $this->hasMany(SubscriptionLimit::class)->orderBy('position');
    }

    /**
     * Períodos: el primero es la activación.
     *
     * @return HasMany<SubscriptionRenewal, $this>
     */
    public function renewals(): HasMany
    {
        return $this->hasMany(SubscriptionRenewal::class);
    }

    /**
     * Cuentas por cobrar de sus períodos.
     *
     * @return MorphMany<FinancialObligation, $this>
     */
    public function charges(): MorphMany
    {
        return $this->morphMany(FinancialObligation::class, 'source');
    }

    /**
     * @return HasMany<SubscriptionEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(SubscriptionEvent::class);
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
     * El período pagado todavía cubre el día de hoy.
     */
    public function isCovered(): bool
    {
        return $this->period_ends_on !== null && $this->period_ends_on->greaterThanOrEqualTo(today());
    }

    /**
     * Se puede registrar el período siguiente.
     */
    public function canRenew(): bool
    {
        return match ($this->status) {
            SubscriptionStatus::Active => $this->period_ends_on->lessThanOrEqualTo(today()->addDays(config('subscriptions.renewal_window_days'))),
            SubscriptionStatus::Grace, SubscriptionStatus::Expired => true,
            SubscriptionStatus::Suspended => ! $this->isCovered(),
            default => false,
        };
    }

    /**
     * Activas cuyo período termina dentro de los próximos días.
     *
     * @param  Builder<self>  $query
     */
    public function scopeEndingWithin(Builder $query, int $days): void
    {
        $query->where('status', SubscriptionStatus::Active->value)
            ->whereDate('period_ends_on', '>=', today())
            ->whereDate('period_ends_on', '<=', today()->addDays($days));
    }

    /**
     * Con el próximo período ya pagado, a la espera de que se registre.
     *
     * @param  Builder<self>  $query
     */
    public function scopePaidAhead(Builder $query): void
    {
        $query->where('status', '!=', SubscriptionStatus::Cancelled->value)
            ->whereHas('charges', fn (Builder $charge) => $charge
                ->inStatus(ObligationStatus::Paid)
                ->whereDoesntHave('renewal'));
    }

    /**
     * Búsqueda por código, empresa, cliente o NIT.
     *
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
            ->orWhere('tenant_name', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client
                ->where('trade_name', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_id', 'like', $like)));
    }
}
