<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\ProviderStatus;
use App\Enums\ProviderType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Proveedor de infraestructura: nube, VPS, dominios, almacenamiento...
 *
 * @property int $id
 * @property string|null $code
 * @property string $name
 * @property ProviderType $type
 * @property string $integration
 * @property string|null $website
 * @property string|null $contact_name
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property string|null $account_reference
 * @property string|null $services
 * @property Currency $currency
 * @property ProviderStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class InfrastructureProvider extends Model
{
    public const CODE_PREFIX = 'PRV-';

    protected $fillable = [
        'name', 'type', 'website', 'contact_name', 'contact_email', 'contact_phone',
        'account_reference', 'services', 'currency', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProviderType::class,
            'currency' => Currency::class,
            'status' => ProviderStatus::class,
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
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
     * @return HasMany<Server, $this>
     */
    public function servers(): HasMany
    {
        return $this->hasMany(Server::class, 'provider_id');
    }

    /**
     * Dominios registrados con este proveedor.
     *
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class, 'registrar_id');
    }

    /**
     * Sin servidores ni dominios: se puede eliminar un error de carga. La
     * entrega de costos agrega aquí los suyos.
     */
    /**
     * @return HasMany<InfrastructureCost, $this>
     */
    public function costs(): HasMany
    {
        return $this->hasMany(InfrastructureCost::class, 'provider_id');
    }

    /** Solo si no tiene servidores, dominios ni costos. */
    public function canBeDeleted(): bool
    {
        return ! $this->servers()->exists() && ! $this->domains()->exists() && ! $this->costs()->exists();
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
            ->orWhere('services', 'like', $like)
            ->orWhere('account_reference', 'like', $like));
    }
}
