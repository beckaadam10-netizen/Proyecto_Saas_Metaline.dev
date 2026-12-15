<?php

namespace App\Models;

use Database\Factories\ClientContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persona de contacto de un cliente.
 *
 * @property int $id
 * @property int $client_id
 * @property string $full_name
 * @property string|null $position
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property bool $is_primary
 */
class ClientContact extends Model
{
    /** @use HasFactory<ClientContactFactory> */
    use HasFactory;

    protected $fillable = ['full_name', 'position', 'email', 'phone', 'whatsapp'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
