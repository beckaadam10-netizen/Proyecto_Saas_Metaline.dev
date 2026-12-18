<?php

use App\Services\Infrastructure\Integrations\ManualIntegration;

return [

    /*
    |--------------------------------------------------------------------------
    | Integraciones con proveedores
    |--------------------------------------------------------------------------
    |
    | Un adaptador por proveedor (App\Services\Infrastructure\Integrations\
    | ProviderIntegration). Por ahora solo el registro manual: no se conecta
    | con ningún proveedor ni se crean recursos sin autorización expresa.
    | Las credenciales de una integración futura irán en un gestor de
    | secretos, nunca en la base de datos ni en este archivo.
    |
    */

    'integrations' => [
        ManualIntegration::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Monitoreo
    |--------------------------------------------------------------------------
    |
    | Dominio que siempre existe: si tampoco se encuentra, es este equipo el
    | que no tiene internet y no se anota ninguna caída.
    |
    */

    'monitoring' => [
        'reference_host' => 'example.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | Proveedores habituales
    |--------------------------------------------------------------------------
    |
    | Se ofrecen para cargar el catálogo de una vez; solo se crean los que
    | falten. Son empresas reales, sin ningún dato de cuentas.
    |
    */

    'common_providers' => [
        ['name' => 'Amazon Web Services', 'type' => 'nube', 'website' => 'https://aws.amazon.com'],
        ['name' => 'DigitalOcean', 'type' => 'nube', 'website' => 'https://www.digitalocean.com'],
        ['name' => 'Hostinger', 'type' => 'hosting', 'website' => 'https://www.hostinger.com'],
        ['name' => 'Vultr', 'type' => 'nube', 'website' => 'https://www.vultr.com'],
        ['name' => 'Hetzner', 'type' => 'vps', 'website' => 'https://www.hetzner.com'],
    ],

];
