<?php

namespace App\Models;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\PaymentBacking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Período cubierto de una suscripción, con el respaldo de su pago. El
 * número 1 es la activación. No se modifica ni se elimina.
 *
 * @property int $id
 * @property int $subscription_id
 * @property int $history_id
 * @property int|null $obligation_id
 * @property int $number
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property BillingPeriod $billing_period
 * @property Currency $currency
 * @property string $amount
 * @property PaymentBacking $backing
 * @property Carbon|null $paid_on
 * @property string|null $payment_reference
 * @property string|null $authorization_reason
 * @property int|null $confirmed_by
 * @property Carbon|null $created_at
 */
class SubscriptionRenewal extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Un período registrado no se modifica.'));
        static::deleting(fn () => throw new LogicException('El historial de una suscripción no se elimina.'));
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'billing_period' => BillingPeriod::class,
            'currency' => Currency::class,
            'amount' => 'decimal:2',
            'backing' => PaymentBacking::class,
            'paid_on' => 'date',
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
     * @return BelongsTo<SubscriptionHistory, $this>
     */
    public function history(): BelongsTo
    {
        return $this->belongsTo(SubscriptionHistory::class, 'history_id');
    }

    /**
     * Cuenta por cobrar del período.
     *
     * @return BelongsTo<FinancialObligation, $this>
     */
    public function obligation(): BelongsTo
    {
        return $this->belongsTo(FinancialObligation::class, 'obligation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
