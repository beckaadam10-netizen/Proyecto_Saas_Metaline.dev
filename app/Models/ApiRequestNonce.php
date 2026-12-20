<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * Identificador de una solicitud ya atendida, contra repeticiones.
 */
class ApiRequestNonce extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = ['api_credential_id', 'nonce'];

    /**
     * Pasada la ventana de tiempo la solicitud se rechaza por su fecha: ya
     * no hace falta recordarla.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subHour());
    }
}
