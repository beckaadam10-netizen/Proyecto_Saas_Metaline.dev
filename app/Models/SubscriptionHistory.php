<?php

namespace App\Models;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\SubscriptionChangeType;
use App\Enums\SubscriptionTermsStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Versión de las condiciones contratadas. Lo acordado es inmutable: solo
 * cambia su situación (programada, vigente, anterior, anulada) y sus fechas.
 *
 * @property int $id
 * @property int $subscription_id
 * @property int $version
 * @property SubscriptionChangeType $change_type
 * @property SubscriptionTermsStatus $status
 * @property int $plan_id
 * @property int|null $plan_price_id
 * @property BillingPeriod $billing_period
 * @property Currency $currency
 * @property string $price
 * @property string|null $price_reason
 * @property array<string, mixed> $terms
 * @property string|null $reason
 * @property Carbon|null $effective_on
 * @property Carbon|null $ended_on
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class SubscriptionHistory extends Model
{
    private const MUTABLE = ['status', 'effective_on', 'ended_on', 'updated_at'];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(function (self $history) {
            if (array_diff(array_keys($history->getDirty()), self::MUTABLE) !== []) {
                throw new LogicException('Las condiciones contratadas no se modifican: registra una versión nueva.');
            }
        });
        static::deleting(fn () => throw new LogicException('El historial de una suscripción no se elimina.'));
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'change_type' => SubscriptionChangeType::class,
            'status' => SubscriptionTermsStatus::class,
            'billing_period' => BillingPeriod::class,
            'currency' => Currency::class,
            'price' => 'decimal:2',
            'terms' => 'array',
            'effective_on' => 'date',
            'ended_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function planName(): string
    {
        return $this->terms['plan']['name'];
    }
}
