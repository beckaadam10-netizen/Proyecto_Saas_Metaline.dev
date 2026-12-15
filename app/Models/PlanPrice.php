<?php

namespace App\Models;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Precio de un plan. Es inmutable: un cambio de precio crea otro registro
 * (ver App\Services\PlanPriceService). Solo se puede cerrar su vigencia.
 *
 * @property int $id
 * @property int $plan_id
 * @property BillingPeriod $billing_period
 * @property Currency $currency
 * @property string $amount
 * @property Carbon $valid_from
 * @property Carbon|null $valid_until
 * @property string|null $reason
 * @property int|null $created_by
 */
class PlanPrice extends Model
{
    protected $fillable = ['billing_period', 'currency', 'amount', 'valid_from', 'valid_until', 'reason'];

    protected static function booted(): void
    {
        static::updating(function (self $price) {
            $changed = array_diff(array_keys($price->getDirty()), ['valid_until', 'updated_at']);

            if ($changed !== [] || $price->getOriginal('valid_until') !== null) {
                throw new LogicException('Los precios de un plan no se modifican: registra uno nuevo.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'billing_period' => BillingPeriod::class,
            'currency' => Currency::class,
            'amount' => 'decimal:2',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
