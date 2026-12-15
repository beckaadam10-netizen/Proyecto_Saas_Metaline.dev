<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Observación comercial sobre un cliente (solo se agrega, no se edita).
 *
 * @property int $id
 * @property int $client_id
 * @property int|null $user_id
 * @property string $body
 * @property Carbon $created_at
 */
class ClientNote extends Model
{
    protected $fillable = ['body'];

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
