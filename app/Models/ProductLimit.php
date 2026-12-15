<?php

namespace App\Models;

use App\Enums\LimitValueType;
use Database\Factories\ProductLimitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Límite de uso definido en un producto. "key" se genera al crearlo y no
 * cambia: es el código con el que el producto consultará el límite.
 *
 * @property int $id
 * @property int $product_id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property LimitValueType $value_type
 * @property string $unit
 * @property bool $allows_unlimited
 * @property int $position
 */
class ProductLimit extends Model
{
    /** @use HasFactory<ProductLimitFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description', 'value_type', 'unit', 'allows_unlimited'];

    protected function casts(): array
    {
        return [
            'value_type' => LimitValueType::class,
            'allows_unlimited' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }

    /**
     * @return HasMany<PlanLimit, $this>
     */
    public function planLimits(): HasMany
    {
        return $this->hasMany(PlanLimit::class, 'limit_id');
    }
}
