<?php

namespace App\Services\Infrastructure\Integrations;

/**
 * Conexión con la API de un proveedor (AWS, DigitalOcean, Hetzner...).
 *
 * Cada proveedor tendrá su propio adaptador: no todos ofrecen las mismas
 * funciones. Un adaptador solo declara lo que sabe hacer; el resto del
 * sistema pregunta antes de usarlo. Las credenciales nunca se guardan en
 * la base de datos: el adaptador las leerá de un gestor de secretos.
 *
 * Capacidades previstas: servidores, dns, respaldos, monitoreo, costos.
 */
interface ProviderIntegration
{
    /** Clave guardada en infrastructure_providers.integration. */
    public function key(): string;

    public function label(): string;

    /**
     * @return list<string>
     */
    public function capabilities(): array;

    public function supports(string $capability): bool;
}
