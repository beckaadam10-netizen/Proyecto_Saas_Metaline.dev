<?php

namespace App\Services\Billing\Concerns;

use App\Models\Client;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Las operaciones financieras de un mismo cliente se hacen de una en una.
 *
 * El bloqueo debe ser la primera consulta de la transacción: MySQL fija lo
 * que ve en la primera lectura normal, y leer antes de bloquear permitiría
 * calcular un saldo desactualizado y cobrar de más.
 */
trait LocksClientAccount
{
    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function forClient(int $clientId, Closure $operation): mixed
    {
        return DB::transaction(function () use ($clientId, $operation) {
            Client::query()->withTrashed()->whereKey($clientId)->lockForUpdate()->firstOrFail(['id']);

            return $operation();
        });
    }
}
