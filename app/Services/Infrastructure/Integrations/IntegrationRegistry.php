<?php

namespace App\Services\Infrastructure\Integrations;

use InvalidArgumentException;

/**
 * Adaptadores disponibles (config/infrastructure.php). Uno desconocido
 * nunca se usa: se trata como registro manual.
 */
class IntegrationRegistry
{
    /**
     * @return array<string, ProviderIntegration>
     */
    public function all(): array
    {
        $integrations = [];

        foreach (config('infrastructure.integrations', []) as $class) {
            $integration = app($class);

            if (! $integration instanceof ProviderIntegration) {
                throw new InvalidArgumentException("{$class} no es una integración de proveedor.");
            }

            $integrations[$integration->key()] = $integration;
        }

        return $integrations;
    }

    public function for(string $key): ProviderIntegration
    {
        return $this->all()[$key] ?? app(ManualIntegration::class);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function options(): array
    {
        return array_values(array_map(
            fn (ProviderIntegration $integration) => ['value' => $integration->key(), 'label' => $integration->label()],
            $this->all(),
        ));
    }
}
