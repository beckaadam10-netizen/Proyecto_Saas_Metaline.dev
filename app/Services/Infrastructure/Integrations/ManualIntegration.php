<?php

namespace App\Services\Infrastructure\Integrations;

/**
 * Sin conexión: todo se registra a mano en el panel. Es el único adaptador
 * activo mientras no se apruebe una integración real.
 */
class ManualIntegration implements ProviderIntegration
{
    public function key(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return 'Registro manual';
    }

    public function capabilities(): array
    {
        return [];
    }

    public function supports(string $capability): bool
    {
        return false;
    }
}
