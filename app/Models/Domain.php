<?php

namespace App\Models;

use App\Enums\DomainKind;
use App\Enums\DomainStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Dominio o subdominio usado por Metaline.dev o sus clientes. Es un
 * registro: el panel no cambia nada en el registrador ni en el DNS.
 *
 * @property int $id
 * @property string $name
 * @property DomainKind $kind
 * @property int|null $parent_id
 * @property int|null $client_id
 * @property int|null $installation_id
 * @property int|null $server_id
 * @property int|null $registrar_id
 * @property Carbon|null $registered_on
 * @property Carbon|null $expires_on
 * @property bool $auto_renew
 * @property string|null $ssl_issuer
 * @property Carbon|null $ssl_expires_on
 * @property DomainStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class Domain extends Model
{
    /** Días antes del vencimiento en que se avisa. */
    public const NOTICE_DAYS = 30;

    protected $fillable = [
        'name', 'kind', 'parent_id', 'client_id', 'installation_id', 'server_id', 'registrar_id',
        'registered_on', 'expires_on', 'auto_renew', 'ssl_issuer', 'ssl_expires_on', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'kind' => DomainKind::class,
            'status' => DomainStatus::class,
            'registered_on' => 'date',
            'expires_on' => 'date',
            'ssl_expires_on' => 'date',
            'auto_renew' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function subdomains(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Installation, $this>
     */
    public function installation(): BelongsTo
    {
        return $this->belongsTo(Installation::class);
    }

    /**
     * @return BelongsTo<Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    /**
     * @return BelongsTo<InfrastructureProvider, $this>
     */
    public function registrar(): BelongsTo
    {
        return $this->belongsTo(InfrastructureProvider::class, 'registrar_id');
    }

    /**
     * @return HasMany<DomainRenewal, $this>
     */
    public function renewals(): HasMany
    {
        return $this->hasMany(DomainRenewal::class);
    }

    /**
     * @return HasMany<DnsRecord, $this>
     */
    public function dnsRecords(): HasMany
    {
        return $this->hasMany(DnsRecord::class);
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

    /** Vencimiento que rige: el propio o, en un subdominio, el de su dominio. */
    public function effectiveExpiry(): ?CarbonInterface
    {
        return $this->kind === DomainKind::Subdomain ? $this->parent?->expires_on : $this->expires_on;
    }

    /**
     * "vencido", "por_vencer", "vigente" o null si no hay fecha.
     */
    public static function dateState(?CarbonInterface $date): ?string
    {
        return match (true) {
            $date === null => null,
            $date->lessThan(today()) => 'vencido',
            $date->lessThanOrEqualTo(today()->addDays(self::NOTICE_DAYS)) => 'por_vencer',
            default => 'vigente',
        };
    }

    /** Un error de carga: sin subdominios ni renovaciones. */
    public function canBeDeleted(): bool
    {
        return ! $this->subdomains()->exists() && ! $this->renewals()->exists();
    }

    /**
     * Dominios o certificados vencidos o por vencer, de los que siguen en uso.
     *
     * @param  Builder<self>  $query
     */
    public function scopeNeedsAttention(Builder $query): void
    {
        $limit = today()->addDays(self::NOTICE_DAYS)->toDateString();

        $query->whereNotIn('domains.status', [DomainStatus::Transferred->value, DomainStatus::Cancelled->value])
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('kind', DomainKind::Domain->value)->whereDate('expires_on', '<=', $limit))
                ->orWhereDate('ssl_expires_on', '<=', $limit));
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

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';

        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', $like)
            ->orWhereHas('client', fn (Builder $client) => $client->where('trade_name', 'like', $like))
            ->orWhereHas('installation', fn (Builder $installation) => $installation->where('code', 'like', $like)));
    }
}
