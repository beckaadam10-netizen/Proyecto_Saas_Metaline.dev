<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Devolución de dinero al cliente. No se modifica ni se elimina.
 *
 * @property int $id
 * @property int $payment_id
 * @property int|null $allocation_id
 * @property int $payment_method_id
 * @property string $amount
 * @property Carbon $refunded_on
 * @property string|null $reference
 * @property string $reason
 * @property string $submission_id
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class Refund extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Un reembolso registrado no se modifica.'));
        static::deleting(fn () => throw new LogicException('Un reembolso registrado no se elimina.'));
    }

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'refunded_on' => 'date'];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<PaymentAllocation, $this>
     */
    public function allocation(): BelongsTo
    {
        return $this->belongsTo(PaymentAllocation::class, 'allocation_id');
    }

    /**
     * @return BelongsTo<PaymentMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
