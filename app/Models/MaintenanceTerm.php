<?php

namespace App\Models;

use App\Enums\MaintenancePeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Período acordado de un contrato de mantenimiento. El número 1 es el
 * original; los demás, renovaciones. No se modifica ni se elimina.
 *
 * @property int $id
 * @property int $contract_id
 * @property int $number
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property MaintenancePeriod $billing_period
 * @property string $price
 * @property string|null $notes
 * @property Carbon $created_at
 */
class MaintenanceTerm extends Model
{
    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Un período acordado no se modifica.'));
        static::deleting(fn () => throw new LogicException('El historial de un contrato no se elimina.'));
    }

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'billing_period' => MaintenancePeriod::class,
            'price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
