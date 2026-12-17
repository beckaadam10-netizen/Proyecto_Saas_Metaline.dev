<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Entrada o salida de dinero. El libro solo crece: nada se edita ni se
 * borra; un error se corrige con otro movimiento.
 *
 * @property int $id
 * @property string $movement_key
 * @property MovementType $type
 * @property int $client_id
 * @property int $payment_id
 * @property int|null $refund_id
 * @property Currency $currency
 * @property string $amount
 * @property Carbon $occurred_on
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class FinancialMovement extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El libro de movimientos no se modifica.'));
        static::deleting(fn () => throw new LogicException('El libro de movimientos no se elimina.'));
    }

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'currency' => Currency::class,
            'amount' => 'decimal:2',
            'occurred_on' => 'date',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
