<?php

namespace App\Models;

use App\Enums\CostStatus;
use App\Enums\Currency;
use App\Enums\ServerMode;
use App\Enums\ServerStatus;
use App\Enums\ServerType;
use App\Enums\StorageType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Servidor del inventario. Es un registro: el panel no se conecta con él.
 *
 * @property int $id
 * @property string|null $code
 * @property string $name
 * @property int|null $provider_id
 * @property ServerType $type
 * @property ServerMode $mode
 * @property int|null $client_id
 * @property string|null $operating_system
 * @property string|null $public_ip
 * @property string|null $region
 * @property string|null $location
 * @property int|null $cpu_cores
 * @property string|null $ram_gb
 * @property int|null $storage_gb
 * @property StorageType|null $storage_type
 * @property Carbon|null $contracted_on
 * @property Carbon|null $renews_on
 * @property ServerStatus $status
 * @property string|null $secret_reference
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property int|null $open_incidents_count Solo con withCount.
 * @property int|null $installations_count Solo con withCount.
 */
class Server extends Model
{
    public const CODE_PREFIX = 'SRV-';

    /** Días antes de la renovación en que se avisa. */
    public const RENEWAL_NOTICE_DAYS = 30;

    protected $fillable = [
        'name', 'provider_id', 'type', 'mode', 'client_id', 'operating_system', 'public_ip', 'region', 'location',
        'cpu_cores', 'ram_gb', 'storage_gb', 'storage_type', 'contracted_on', 'renews_on',
        'secret_reference', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => ServerType::class,
            'mode' => ServerMode::class,
            'status' => ServerStatus::class,
            'storage_type' => StorageType::class,
            'cpu_cores' => 'integer',
            'ram_gb' => 'decimal:2',
            'storage_gb' => 'integer',
            'contracted_on' => 'date',
            'renews_on' => 'date',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<InfrastructureProvider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(InfrastructureProvider::class, 'provider_id');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<ServerIncident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(ServerIncident::class);
    }

    /**
     * @return HasMany<Installation, $this>
     */
    public function installations(): HasMany
    {
        return $this->hasMany(Installation::class);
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
     * @return HasMany<DatabaseInstance, $this>
     */
    public function databases(): HasMany
    {
        return $this->hasMany(DatabaseInstance::class);
    }

    /**
     * @return HasMany<Backup, $this>
     */
    public function backups(): HasMany
    {
        return $this->hasMany(Backup::class);
    }

    /**
     * @return HasMany<BackupSchedule, $this>
     */
    public function backupSchedules(): HasMany
    {
        return $this->hasMany(BackupSchedule::class);
    }

    /**
     * @return HasMany<InfrastructureCost, $this>
     */
    public function costs(): HasMany
    {
        return $this->hasMany(InfrastructureCost::class);
    }

    /**
     * Estimado por mes de sus costos activos, por moneda. Usa la relación
     * costs, que debe venir cargada.
     *
     * @return list<array{currency: string, amount: float}>
     */
    public function monthlyCosts(): array
    {
        $active = $this->costs->filter(fn (InfrastructureCost $cost) => $cost->status === CostStatus::Active && $cost->monthlyAmount() !== null);

        return $active->groupBy(fn (InfrastructureCost $cost) => $cost->currency->value)
            ->map(fn ($costs, string $currency) => ['currency' => $currency, 'amount' => round($costs->sum(fn (InfrastructureCost $cost) => $cost->monthlyAmount()), 2)])
            ->sortKeys()->values()->all();
    }

    /** Solo un registro sin nada asociado: un error de carga. */
    public function canBeDeleted(): bool
    {
        return ! $this->incidents()->exists() && ! $this->installations()->exists() && ! $this->databases()->exists()
            && ! $this->backups()->exists() && ! $this->backupSchedules()->exists() && ! $this->costs()->exists();
    }

    /** La renovación es dentro de poco, o ya pasó y nadie la actualizó. */
    public function renewsSoon(): bool
    {
        return $this->renews_on !== null
            && $this->status !== ServerStatus::Retired
            && $this->renews_on->lessThanOrEqualTo(today()->addDays(self::RENEWAL_NOTICE_DAYS));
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
            ->orWhere('public_ip', 'like', $like)
            ->orWhere('region', 'like', $like)
            ->orWhere('location', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client->where('trade_name', 'like', $like)));
    }
}
