<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\PlanFeatureMode;
use App\Enums\PlanStatus;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Plan comercial de un producto SaaS.
 *
 * "status", "is_public", "code", "product_id" y los autores no son asignables
 * masivamente: solo los modifica App\Services\PlanService. El plan describe
 * lo que se ofrece hoy; lo contratado se guarda aparte (PlanSnapshot).
 *
 * @property int $id
 * @property string|null $code
 * @property int $product_id
 * @property string $name
 * @property string|null $description
 * @property Currency $currency
 * @property PlanStatus $status
 * @property bool $is_public
 * @property int $position
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory, SoftDeletes;

    public const CODE_PREFIX = 'PLN-';

    protected $fillable = ['name', 'description', 'currency'];

    protected function casts(): array
    {
        return [
            'currency' => Currency::class,
            'status' => PlanStatus::class,
            'is_public' => 'boolean',
            'position' => 'integer',
        ];
    }

    public static function codeFor(int $id): string
    {
        return self::CODE_PREFIX.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }

    /**
     * @return HasMany<PlanPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    /**
     * Precios vigentes: como máximo uno por período de facturación.
     *
     * @return HasMany<PlanPrice, $this>
     */
    public function currentPrices(): HasMany
    {
        return $this->hasMany(PlanPrice::class)->whereNull('valid_until');
    }

    /**
     * @return HasMany<PlanFeature, $this>
     */
    public function planFeatures(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    /**
     * @return HasMany<PlanLimit, $this>
     */
    public function planLimits(): HasMany
    {
        return $this->hasMany(PlanLimit::class);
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
     * Se puede contratar: plan activo y publicado, de un producto activo y
     * disponible. Se calcula siempre, para que retirar un producto deje de
     * ofrecer sus planes sin tener que modificarlos.
     */
    public function isOffered(): bool
    {
        return $this->status === PlanStatus::Active
            && $this->is_public
            && $this->product?->status === ProductStatus::Active
            && $this->product->availability === ProductAvailability::Available;
    }

    /**
     * Requisitos para pasar a Activo.
     *
     * @return list<array{key: string, label: string, met: bool}>
     */
    public function activationRequirements(): array
    {
        return [
            ['key' => 'product', 'label' => 'Producto activo', 'met' => $this->product?->status === ProductStatus::Active],
            ['key' => 'price', 'label' => 'Al menos un precio', 'met' => $this->currentPrices()->exists()],
            ['key' => 'feature', 'label' => 'Al menos una funcionalidad incluida', 'met' => $this->hasIncludedFeature()],
            ['key' => 'limits', 'label' => 'Límites del producto definidos', 'met' => $this->missingLimitsCount() === 0],
        ];
    }

    /**
     * Solo cuentan las funcionalidades que siguen activas en el producto.
     */
    public function hasIncludedFeature(): bool
    {
        return $this->planFeatures()
            ->where('mode', PlanFeatureMode::Included->value)
            ->whereHas('feature', fn (Builder $feature) => $feature
                ->where('is_active', true)
                ->whereHas('module', fn (Builder $module) => $module->where('is_active', true)))
            ->exists();
    }

    /**
     * Límites del producto sin cantidad en este plan.
     */
    public function missingLimitsCount(): int
    {
        return ProductLimit::query()
            ->where('product_id', $this->product_id)
            ->whereDoesntHave('planLimits', fn (Builder $limits) => $limits->where('plan_id', $this->id))
            ->count();
    }

    /**
     * Búsqueda por nombre, código o producto.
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
            ->where('plans.name', 'like', $like)
            ->orWhere('plans.code', 'like', $like)
            ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $like)));
    }
}
