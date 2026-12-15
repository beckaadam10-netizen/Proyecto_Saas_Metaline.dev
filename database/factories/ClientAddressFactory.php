<?php

namespace Database\Factories;

use App\Enums\AddressType;
use App\Models\Client;
use App\Models\ClientAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas automatizadas.
 *
 * @extends Factory<ClientAddress>
 */
class ClientAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'type' => AddressType::Office,
            'country_code' => 'BO',
            'department' => 'La Paz',
            'city' => 'La Paz',
            'line' => fake()->streetAddress(),
            'reference' => null,
            'is_primary' => false,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn () => ['is_primary' => true]);
    }
}
