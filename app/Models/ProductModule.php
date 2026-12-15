<?php

namespace App\Models;

use Database\Factories\ProductModuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Módulo de un producto SaaS. "key" se genera al crearlo y no cambia.
 *
 * @property int $id
 * @property int $product_id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property int $position
 * @property bool $is_active
 */
class ProductModule extends Model
{
    /** @use HasFactory<ProductModuleFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }

    /**
     * @return HasMany<ProductFeature, $this>
     */
    public function features(): HasMany
    {
        return $this->hasMany(ProductFeature::class, 'module_id')->orderBy('position')->orderBy('id');
    }
}
