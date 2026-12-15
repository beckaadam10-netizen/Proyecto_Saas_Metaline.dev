<?php

namespace App\Models;

use App\Enums\AddressType;
use Database\Factories\ClientAddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dirección de un cliente.
 *
 * @property int $id
 * @property int $client_id
 * @property AddressType $type
 * @property string $country_code
 * @property string|null $department
 * @property string|null $city
 * @property string $line
 * @property string|null $reference
 * @property bool $is_primary
 */
class ClientAddress extends Model
{
    /** @use HasFactory<ClientAddressFactory> */
    use HasFactory;

    protected $fillable = ['type', 'country_code', 'department', 'city', 'line', 'reference'];

    protected function casts(): array
    {
        return [
            'type' => AddressType::class,
            'is_primary' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
