<?php

namespace Database\Factories;

use App\Enums\ClientSource;
use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas automatizadas. No se usa para sembrar datos reales.
 *
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => ClientType::Company,
            'trade_name' => fake()->unique()->company(),
            'legal_name' => fake()->company().' S.R.L.',
            'tax_country' => 'BO',
            'tax_id' => (string) fake()->unique()->numberBetween(1000000, 999999999),
            'website' => null,
            'status' => ClientStatus::Active,
            'source' => ClientSource::Referral,
            'registered_at' => now()->toDateString(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Client $client) {
            if ($client->code === null) {
                $client->forceFill(['code' => Client::codeFor($client->id)])->saveQuietly();
            }
        });
    }

    public function status(ClientStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function prospect(): static
    {
        return $this->status(ClientStatus::Prospect);
    }

    public function person(): static
    {
        return $this->state(fn () => [
            'type' => ClientType::Person,
            'trade_name' => fake()->name(),
            'legal_name' => null,
        ]);
    }
}
