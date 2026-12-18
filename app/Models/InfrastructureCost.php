<?php

namespace App\Models;

use App\Enums\CostCategory;
use App\Enums\CostCycle;
use App\Enums\CostStatus;
use App\Enums\Currency;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Servicio que Metaline paga. `amount` es lo que se espera pagar cada
 * periodo (estimado); lo real son sus pagos.
 *
 * @property int $id
 * @property string $name
 * @property CostCategory $category
 * @property int|null $provider_id
 * @property int|null $server_id
 * @property int|null $installation_id
 * @property int|null $product_id
 * @property CostCycle $cycle
 * @property string $amount
 * @property Currency $currency
 * @property Carbon|null $next_due_on
 * @property int|null $due_day
 * @property CostStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class InfrastructureCost extends Model
{
    /** Días antes del vencimiento en que se avisa. */
    public const NOTICE_DAYS = 7;

    protected $fillable = [
        'name', 'category', 'provider_id', 'server_id', 'installation_id', 'product_id',
        'cycle', 'amount', 'currency', 'next_due_on', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'category' => CostCategory::class,
            'cycle' => CostCycle::class,
            'currency' => Currency::class,
            'status' => CostStatus::class,
            'amount' => 'decimal:2',
            'next_due_on' => 'date',
            'due_day' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<InfrastructureProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(InfrastructureProvider::class, 'provider_id');
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * @return BelongsTo<Installation, $this>
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /**
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }

    /**
     * @return HasMany<InfrastructureCostPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(InfrastructureCostPayment::class);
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

    /** Equivalente por mes; null en un pago único. */
    public function monthlyAmount(): ?float
    {
        $months = $this->cycle->months();

        return $months === null ? null : (float) $this->amount / $months;
    }

    /** Vencimiento que sigue al actual, en su día de cobro. */
    public function dueAfter(CarbonInterface $due): ?CarbonInterface
    {
        $months = $this->cycle->months();

        if ($months === null) {
            return null;
        }

        $month = CarbonImmutable::parse($due->toDateString())->startOfMonth()->addMonths($months);

        return $month->day(min($this->due_day ?? $due->day, $month->daysInMonth));
    }

    /** "vencido", "por_vencer", "al_dia" o null si no se espera un pago. */
    public function dueState(): ?string
    {
        return match (true) {
            $this->status !== CostStatus::Active || $this->next_due_on === null => null,
            $this->next_due_on->lessThan(today()) => 'vencido',
            $this->next_due_on->lessThanOrEqualTo(today()->addDays(self::NOTICE_DAYS)) => 'por_vencer',
            default => 'al_dia',
        };
    }

    public function canBeDeleted(): bool
    {
        return ! $this->payments()->exists();
    }

    /**
     * Vencidos o que vencen en los próximos días.
     *
     * @param  Builder<self>  $query
     */
    public function scopeDueSoon(Builder $query): void
    {
        $query->where('status', CostStatus::Active->value)
            ->whereDate('next_due_on', '<=', today()->addDays(self::NOTICE_DAYS)->toDateString());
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
        $byName = fn (Builder $related) => $related->where('name', 'like', $like);

        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', $like)
            ->orWhereHas('provider', $byName)
            ->orWhereHas('server', $byName)
            ->orWhereHas('product', $byName)
            ->orWhereHas('installation', fn (Builder $installation) => $installation->where('code', 'like', $like)));
    }
}
