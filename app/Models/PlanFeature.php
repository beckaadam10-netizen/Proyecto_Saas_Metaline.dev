<?php

namespace App\Models;

use App\Enums\PlanFeatureMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Funcionalidad del producto ofrecida en un plan.
 *
 * @property int $id
 * @property int $plan_id
 * @property int $feature_id
 * @property PlanFeatureMode $mode
 */
class PlanFeature extends Model
{
    protected $fillable = ['feature_id', 'mode'];

    protected function casts(): array
    {
        return ['feature_id' => 'integer', 'mode' => PlanFeatureMode::class];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<ProductFeature, $this>
     */
    public function feature(): BelongsTo
    {
        return $this->belongsTo(ProductFeature::class, 'feature_id');
    }

    /**
     * @return HasMany<PlanFeatureValue, $this>
     */
    public function values(): HasMany
    {
        return $this->hasMany(PlanFeatureValue::class)->orderBy('position');
    }
}
