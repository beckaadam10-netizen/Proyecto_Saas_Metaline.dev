<?php

namespace App\Models;

use Database\Factories\ProductFeatureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Funcionalidad de un módulo. "key" se genera al crearla y no cambia: los
 * planes podrán identificarla como "<módulo>.<funcionalidad>".
 *
 * @property int $id
 * @property int $module_id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property int $position
 * @property bool $is_active
 */
class ProductFeature extends Model
{
    /** @use HasFactory<ProductFeatureFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<ProductModule, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(ProductModule::class, 'module_id');
    }
}
