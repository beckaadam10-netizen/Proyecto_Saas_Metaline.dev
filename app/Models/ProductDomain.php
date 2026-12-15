<?php

namespace App\Models;

use App\Enums\DomainEnvironment;
use Database\Factories\ProductDomainFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dominio asociado a un producto (solo registro, sin DNS ni certificados).
 *
 * @property int $id
 * @property int $product_id
 * @property string $domain
 * @property DomainEnvironment $environment
 * @property string|null $notes
 * @property bool $is_primary
 */
class ProductDomain extends Model
{
    /** @use HasFactory<ProductDomainFactory> */
    use HasFactory;

    protected $fillable = ['domain', 'environment', 'notes'];

    protected function casts(): array
    {
        return ['environment' => DomainEnvironment::class, 'is_primary' => 'boolean'];
    }

    /**
     * @return BelongsTo<SaasProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(SaasProduct::class, 'product_id');
    }
}
