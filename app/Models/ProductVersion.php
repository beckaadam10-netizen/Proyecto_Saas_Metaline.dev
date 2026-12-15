<?php

namespace App\Models;

use Database\Factories\ProductVersionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Versión de un producto. Sin fecha de publicación está en preparación.
 *
 * @property int $id
 * @property int $product_id
 * @property string $number
 * @property Carbon|null $released_at
 * @property string|null $notes
 * @property bool $is_current
 * @property int|null $created_by
 */
class ProductVersion extends Model
{
    /** @use HasFactory<ProductVersionFactory> */
    use HasFactory;

    protected $fillable = ['number', 'released_at', 'notes'];

    protected function casts(): array
    {
        return ['released_at' => 'date', 'is_current' => 'boolean'];
    }

    /**
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }

    public function isReleased(): bool
    {
        return $this->released_at !== null && ! $this->released_at->isFuture();
    }
}
