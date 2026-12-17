<?php

namespace App\Models;

use App\Enums\PaymentMethodType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Método de pago configurable. No se elimina: se desactiva.
 *
 * @property int $id
 * @property string $name
 * @property PaymentMethodType $type
 * @property bool $requires_reference
 * @property string|null $bank_name
 * @property string|null $account_alias
 * @property string|null $account_last4
 * @property string|null $notes
 * @property bool $is_active
 */
class PaymentMethod extends Model
{
    protected $fillable = [
        'name', 'type', 'requires_reference', 'bank_name', 'account_alias',
        'account_last4', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PaymentMethodType::class,
            'requires_reference' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
