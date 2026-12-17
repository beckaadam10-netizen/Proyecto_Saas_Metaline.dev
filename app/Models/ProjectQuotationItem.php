<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Renglón de una cotización.
 *
 * @property int $id
 * @property int $quotation_id
 * @property int $position
 * @property string|null $module
 * @property string $description
 * @property string $quantity
 * @property string $unit_price
 * @property string $amount
 */
class ProjectQuotationItem extends Model
{
    protected $fillable = ['position', 'module', 'description', 'quantity', 'unit_price', 'amount'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'amount' => 'decimal:2'];
    }
}
