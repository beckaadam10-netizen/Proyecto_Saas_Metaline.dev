<?php

namespace App\Models;

use App\Enums\LimitValueType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Límite que se aplica hoy a una suscripción. Una reducción espera en
 * pending_value hasta confirmar que el consumo del cliente cabe.
 *
 * @property int $id
 * @property int $subscription_id
 * @property string $key
 * @property string $name
 * @property LimitValueType $value_type
 * @property string $unit
 * @property bool $is_unlimited
 * @property string|null $value
 * @property string|null $pending_value
 * @property Carbon|null $pending_since
 * @property int $position
 */
class SubscriptionLimit extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'value_type' => LimitValueType::class,
            'is_unlimited' => 'boolean',
            'value' => 'decimal:2',
            'pending_value' => 'decimal:2',
            'pending_since' => 'date',
            'position' => 'integer',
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
     * El valor propuesto permite menos que el actual.
     */
    public function isReducedBy(bool $unlimited, ?string $value): bool
    {
        return ! $unlimited && ($this->is_unlimited || (float) $value < (float) $this->value);
    }

    public function describe(): string
    {
        return $this->is_unlimited ? 'Ilimitado' : self::format($this->value).' '.$this->unit;
    }

    /** Cantidad sin ceros decimales sobrantes. */
    public static function format(?string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}
