<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cantidad de un límite en un plan. Si es ilimitado, value es nulo.
 *
 * @property int $id
 * @property int $plan_id
 * @property int $limit_id
 * @property bool $is_unlimited
 * @property string|null $value
 */
class PlanLimit extends Model
{
    protected $fillable = ['limit_id', 'is_unlimited', 'value'];

    protected function casts(): array
    {
        return ['limit_id' => 'integer', 'is_unlimited' => 'boolean', 'value' => 'decimal:2'];
    }

    /**
     * Cantidad sin ceros decimales sobrantes: "10", "2.5".
     */
    public function formattedValue(): ?string
    {
        return $this->value === null ? null : rtrim(rtrim($this->value, '0'), '.');
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<ProductLimit, $this>
     */
    public function limit(): BelongsTo
    {
        return $this->belongsTo(ProductLimit::class, 'limit_id');
    }
}
