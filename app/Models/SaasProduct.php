<?php

namespace App\Models;

use App\Enums\ProductArchitecture;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use Database\Factories\SaasProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Producto SaaS del catálogo comercial de Metaline.dev.
 *
 * Describe lo que se vende, no dónde está desplegado. Los sistemas a la
 * medida no son productos SaaS y tendrán su propio módulo.
 *
 * "status", "code", "logo_path" y los autores no son asignables masivamente:
 * solo los modifica App\Services\ProductService, que registra el historial.
 *
 * @property int $id
 * @property string|null $code
 * @property string $name
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property int|null $category_id
 * @property string|null $logo_path
 * @property ProductStatus $status
 * @property ProductAvailability $availability
 * @property ProductArchitecture $architecture
 * @property string|null $access_url
 * @property string|null $technical_notes
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class SaasProduct extends Model
{
    /** @use HasFactory<SaasProductFactory> */
    use HasFactory, SoftDeletes;

    public const CODE_PREFIX = 'PRD-';

    protected $fillable = [
        'name',
        'slug',
        'short_description',
        'description',
        'category_id',
        'availability',
        'architecture',
        'access_url',
        'technical_notes',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'status' => ProductStatus::class,
            'availability' => ProductAvailability::class,
            'architecture' => ProductArchitecture::class,
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<ProductCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    /**
     * @return HasMany<ProductModule, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(ProductModule::class, 'product_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasManyThrough<ProductFeature, ProductModule, $this>
     */
    public function features(): HasManyThrough
    {
        return $this->hasManyThrough(ProductFeature::class, ProductModule::class, 'product_id', 'module_id');
    }

    /**
     * @return HasMany<ProductVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ProductVersion::class, 'product_id');
    }

    /**
     * @return HasOne<ProductVersion, $this>
     */
    public function currentVersion(): HasOne
    {
        return $this->hasOne(ProductVersion::class, 'product_id')->where('is_current', true);
    }

    /**
     * @return HasMany<ProductDomain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(ProductDomain::class, 'product_id');
    }

    /**
     * @return HasMany<ProductLimit, $this>
     */
    public function limits(): HasMany
    {
        return $this->hasMany(ProductLimit::class, 'product_id')->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Plan, $this>
     */
    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class, 'product_id')->orderBy('position')->orderBy('id');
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
     * Requisitos para pasar a Activo.
     *
     * @return list<array{key: string, label: string, met: bool}>
     */
    public function activationRequirements(): array
    {
        return [
            ['key' => 'category', 'label' => 'Categoría asignada', 'met' => $this->category_id !== null],
            ['key' => 'short_description', 'label' => 'Descripción corta', 'met' => filled($this->short_description)],
            ['key' => 'version', 'label' => 'Versión actual definida', 'met' => $this->currentVersion()->exists()],
            ['key' => 'module', 'label' => 'Al menos un módulo activo', 'met' => $this->modules()->where('is_active', true)->exists()],
        ];
    }

    /**
     * Búsqueda por nombre, código, slug, descripción corta o dominio.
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
            $query->where('name', 'like', $like)
                ->orWhere('code', 'like', $like)
                ->orWhere('slug', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhereHas('domains', fn (Builder $domains) => $domains->where('domain', 'like', $like));
        });
    }
}
