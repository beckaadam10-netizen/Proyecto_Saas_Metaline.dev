<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Parte de un pago aplicada a una cuenta por cobrar.
 *
 * @property int $id
 * @property int $payment_id
 * @property int $obligation_id
 * @property string $amount
 * @property int|null $created_by
 */
class PaymentAllocation extends Model
{
    protected $fillable = ['obligation_id', 'amount', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<FinancialObligation, $this>
     */
    public function obligation(): BelongsTo
    {
        return $this->belongsTo(FinancialObligation::class, 'obligation_id');
    }

    /**
     * @return HasMany<Refund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class, 'allocation_id');
    }

    /** Lo aplicado menos lo que ya se devolvió de aquí. */
    public function netCents(): int
    {
        return Money::cents($this->amount) - $this->refunds->sum(fn (Refund $refund) => Money::cents($refund->amount));
    }
}
