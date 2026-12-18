<?php

namespace App\Models;

use App\Enums\ClientSource;
use App\Enums\ClientStatus;
use App\Enums\ClientType;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Cliente comercial de Metaline.dev (empresa o persona).
 *
 * No es un tenant SaaS: suscripciones, pagos, tenants y sistemas
 * independientes tendrán sus propias tablas con client_id.
 *
 * "status", "code" y los autores no son asignables masivamente: solo los
 * modifica App\Services\ClientService, que además registra el historial.
 *
 * @property int $id
 * @property string|null $code
 * @property ClientType $type
 * @property string $trade_name
 * @property string|null $legal_name
 * @property string $tax_country
 * @property string|null $tax_id
 * @property string|null $website
 * @property ClientStatus $status
 * @property ClientSource|null $source
 * @property Carbon $registered_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, SoftDeletes;

    public const CODE_PREFIX = 'CLI-';

    protected $fillable = [
        'type',
        'trade_name',
        'legal_name',
        'tax_country',
        'tax_id',
        'website',
        'source',
        'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ClientType::class,
            'status' => ClientStatus::class,
            'source' => ClientSource::class,
            'registered_at' => 'date',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return HasMany<ClientContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class);
    }

    /**
     * @return HasOne<ClientContact, $this>
     */
    public function primaryContact(): HasOne
    {
        return $this->hasOne(ClientContact::class)->where('is_primary', true);
    }

    /**
     * @return HasMany<ClientAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(ClientAddress::class);
    }

    /**
     * @return HasOne<ClientAddress, $this>
     */
    public function primaryAddress(): HasOne
    {
        return $this->hasOne(ClientAddress::class)->where('is_primary', true);
    }

    /**
     * @return HasMany<ClientNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(ClientNote::class);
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
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Sistemas a la medida.
     *
     * @return HasMany<CustomProject, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(CustomProject::class);
    }

    /**
     * Cotizaciones de sistemas a la medida.
     *
     * @return HasMany<ProjectQuotation, $this>
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(ProjectQuotation::class);
    }

    /**
     * @return HasMany<FinancialObligation, $this>
     */
    public function obligations(): HasMany
    {
        return $this->hasMany(FinancialObligation::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<Installation, $this>
     */
    public function installations(): HasMany
    {
        return $this->hasMany(Installation::class);
    }

    /**
     * Servidores exclusivos.
     *
     * @return HasMany<Server, $this>
     */
    public function servers(): HasMany
    {
        return $this->hasMany(Server::class);
    }

    /**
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
     * Servicios contratados, infraestructura o movimientos de dinero. Cuentan también los
     * cancelados, porque su historial se conserva. De este método depende la
     * política de eliminación.
     */
    public function hasContractedServices(): bool
    {
        return $this->subscriptions()->exists()
            || $this->projects()->exists()
            || $this->quotations()->exists()
            || $this->obligations()->exists()
            || $this->payments()->exists()
            || $this->installations()->exists()
            || $this->servers()->exists()
            || $this->domains()->exists()
            || $this->databases()->exists();
    }

    /**
     * Búsqueda por nombre comercial, razón social, NIT, código o correo
     * de cualquiera de sus contactos.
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

        $query->where(function (Builder $query) use ($like) {
            $query->where('trade_name', 'like', $like)
                ->orWhere('legal_name', 'like', $like)
                ->orWhere('tax_id', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhereHas('contacts', fn (Builder $contacts) => $contacts->where('email', 'like', $like));
        });
    }
}
