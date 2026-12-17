<?php

namespace App\Support;

use App\Models\Client;

/**
 * Copia de los datos de un cliente para un documento: lo ya emitido no
 * cambia aunque después cambie el cliente.
 */
final class ClientSnapshot
{
    /**
     * @return array<string, string|null>
     */
    public static function take(int $clientId): array
    {
        $client = Client::query()->withTrashed()->with('primaryAddress')->findOrFail($clientId);
        $address = $client->primaryAddress;

        return [
            'code' => $client->code,
            'name' => $client->trade_name,
            'legal_name' => $client->legal_name,
            'tax_id' => $client->tax_id,
            'address' => $address === null ? null : collect([
                $address->line, $address->city, $address->department, Geography::countryName($address->country_code),
            ])->filter()->unique()->implode(', '),
        ];
    }
}
