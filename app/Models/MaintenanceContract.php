<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\MaintenancePeriod;
use App\Enums\MaintenanceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Contrato de mantenimiento de un proyecto entregado.
 *
 * @property int $id
 * @property string|null $code
 * @property int $project_id
 * @property int $client_id
 * @property string $name
 * @property string|null $scope
 * @property string|null $conditions
 * @property Carbon $term_starts_on
 * @property Carbon $ends_on
 * @property MaintenancePeriod $billing_period
 * @property Currency $currency
 * @property string $price
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property int|null $terms_count Solo con withCount.
 */
class MaintenanceContract extends Model
{
    public const CODE_PREFIX = 'MNT-';

    protected $fillable = ['name', 'scope', 'conditions'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Los contratos no se eliminan: se cancelan.'));
    }

    protected function casts(): array
    {
        return [
            'term_starts_on' => 'date',
            'ends_on' => 'date',
            'billing_period' => MaintenancePeriod::class,
            'currency' => Currency::class,
            'price' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<CustomProject, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(CustomProject::class, 'project_id');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<MaintenanceTerm, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(MaintenanceTerm::class, 'contract_id')->orderBy('number');
    }

    /**
     * Cuentas por cobrar de sus cuotas.
     *
     * @return MorphMany<FinancialObligation, $this>
     */
    public function charges(): MorphMany
    {
        return $this->morphMany(FinancialObligation::class, 'source');
    }

    /**
     * @return MorphMany<AuditLog, $this>
     */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }

    public function status(): MaintenanceStatus
    {
        return match (true) {
            $this->cancelled_at !== null => MaintenanceStatus::Cancelled,
            $this->ends_on->lessThan(today()) => MaintenanceStatus::Expired,
            // Recién contratado; una renovación anticipada sigue vigente.
            $this->term_starts_on->greaterThan(today()) && ($this->terms_count ?? $this->terms()->count()) === 1 => MaintenanceStatus::Upcoming,
            default => MaintenanceStatus::Active,
        };
    }

    /** Se puede acordar otro período: está por terminar o ya terminó. */
    public function canRenew(): bool
    {
        return $this->cancelled_at === null
            && $this->ends_on->lessThanOrEqualTo(today()->addDays(config('projects.maintenance_renewal_days')));
    }

    /**
     * Equivale a status(), pero en SQL.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInStatus(Builder $query, MaintenanceStatus $status): void
    {
        $upcoming = fn (Builder $query) => $query->whereDate('term_starts_on', '>', today())->has('terms', '=', 1);

        match ($status) {
            MaintenanceStatus::Cancelled => $query->whereNotNull('cancelled_at'),
            MaintenanceStatus::Expired => $query->whereNull('cancelled_at')->whereDate('ends_on', '<', today()),
            MaintenanceStatus::Upcoming => $query->whereNull('cancelled_at')->whereDate('ends_on', '>=', today())->where($upcoming),
            MaintenanceStatus::Active => $query->whereNull('cancelled_at')->whereDate('ends_on', '>=', today())->whereNot($upcoming),
        };
    }

    /**
     * Vigentes que terminan pronto.
     *
     * @param  Builder<self>  $query
     */
    public function scopeEndingSoon(Builder $query): void
    {
        $query->inStatus(MaintenanceStatus::Active)
            ->whereDate('ends_on', '<=', today()->addDays(config('projects.maintenance_notice_days')));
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
            ->orWhere('name', 'like', $like)
            ->orWhereHas('project', fn (Builder $project) => $project->where('name', 'like', $like)->orWhere('code', 'like', $like))
            ->orWhereHas('client', fn (Builder $client) => $client->where('trade_name', 'like', $like)->orWhere('tax_id', 'like', $like)));
    }
}
