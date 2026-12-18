<?php

namespace App\Models;

use App\Enums\Currency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pago real a un proveedor. No se edita ni se elimina: se anula.
 *
 * @property int $id
 * @property int $infrastructure_cost_id
 * @property string $amount
 * @property Currency $currency
 * @property Carbon $paid_on
 * @property Carbon|null $due_on
 * @property Carbon|null $next_due_on
 * @property string|null $reference
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $voided_at
 * @property int|null $voided_by
 * @property string|null $void_reason
 */
class InfrastructureCostPayment extends Model
{
    protected $fillable = ['amount', 'currency', 'paid_on', 'reference', 'notes'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'currency' => Currency::class,
            'paid_on' => 'date',
            'due_on' => 'date',
            'next_due_on' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<InfrastructureCost, $this>
     */
    public function cost(): BelongsTo
    {
        return $this->belongsTo(InfrastructureCost::class, 'infrastructure_cost_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->whereNull('voided_at');
    }
}
