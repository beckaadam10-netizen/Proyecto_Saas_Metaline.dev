<?php

namespace App\Models;

use App\Enums\DeploymentEnvironment;
use App\Enums\InstallationKind;
use App\Enums\InstallationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Instancia independiente de un producto SaaS o de un sistema a la medida
 * para un cliente: su servidor, su dominio y su base de datos. Es un
 * recurso técnico, no una relación comercial (eso es la suscripción).
 *
 * @property int $id
 * @property string|null $code
 * @property int $client_id
 * @property InstallationKind $kind
 * @property int|null $product_id
 * @property int|null $subscription_id
 * @property int|null $project_id
 * @property int|null $server_id
 * @property DeploymentEnvironment $environment
 * @property string|null $domain
 * @property string|null $database_name
 * @property string|null $version
 * @property InstallationStatus $status
 * @property Carbon|null $installed_on
 * @property Carbon|null $last_deployed_on
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class Installation extends Model
{
    public const CODE_PREFIX = 'INS-';

    protected $fillable = [
        'client_id', 'kind', 'product_id', 'subscription_id', 'project_id', 'server_id',
        'environment', 'domain', 'database_name', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'kind' => InstallationKind::class,
            'environment' => DeploymentEnvironment::class,
            'status' => InstallationStatus::class,
            'installed_on' => 'date',
            'last_deployed_on' => 'date',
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
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return BelongsTo<CustomProject, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(CustomProject::class, 'project_id');
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * Dominios registrados que llevan a esta instalación.
     *
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    /**
     * @return HasMany<DatabaseInstance, $this>
     */
    public function databases(): HasMany
    {
        return $this->hasMany(DatabaseInstance::class);
    }

    /**
     * @return HasMany<InstallationDeployment, $this>
     */
    public function deployments(): HasMany
    {
        return $this->hasMany(InstallationDeployment::class);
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
     * @return HasMany<ApiCredential, $this>
     */
    public function apiCredentials(): HasMany
    {
        return $this->hasMany(ApiCredential::class);
    }

    /** Solo un registro sin despliegues, avances, respaldos ni costos: un error de carga. */
    public function canBeDeleted(): bool
    {
        return $this->status === InstallationStatus::Pending && ! $this->deployments()->exists()
            && ! $this->backups()->exists() && ! $this->backupSchedules()->exists() && ! $this->costs()->exists() && ! $this->apiCredentials()->exists();
    }

    /** Nombre de lo instalado: el producto o el proyecto. */
    public function targetName(): string
    {
        return $this->kind === InstallationKind::Saas
            ? (string) $this->product?->name
            : (string) $this->project?->name;
    }

    /**
     * Las que siguen ocupando dominio, base de datos y servidor.
     *
     * @param  Builder<self>  $query
     */
    public function scopeHoldingResources(Builder $query): void
    {
        $query->whereNot('installations.status', InstallationStatus::Retired->value);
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
            ->orWhere('domain', 'like', $like)
            ->orWhere('database_name', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client->where('trade_name', 'like', $like)->orWhere('tax_id', 'like', $like))
            ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $like))
            ->orWhereHas('project', fn (Builder $project) => $project->where('name', 'like', $like)->orWhere('code', 'like', $like)));
    }
}
