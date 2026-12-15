<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Detalle configurable de una funcionalidad dentro de un plan.
 *
 * @property int $id
 * @property int $plan_feature_id
 * @property string $name
 * @property string $value
 * @property int $position
 */
class PlanFeatureValue extends Model
{
    protected $fillable = ['name', 'value', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    /**
     * @return BelongsTo<PlanFeature, $this>
     */
    public function planFeature(): BelongsTo
    {
        return $this->belongsTo(PlanFeature::class);
    }
}
