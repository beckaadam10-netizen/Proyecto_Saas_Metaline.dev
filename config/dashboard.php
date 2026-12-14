<?php

use App\Services\Dashboard\Providers\SecurityMetricsProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | Proveedores de métricas del dashboard
    |--------------------------------------------------------------------------
    |
    | Cada módulo registra aquí su proveedor (App\Services\Dashboard\
    | Contracts\DashboardMetricsProvider). Las piezas sin proveedor se
    | muestran en cero o vacías hasta que su módulo exista.
    |
    */

    'providers' => [
        SecurityMetricsProvider::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Moneda de los importes (ISO 4217)
    |--------------------------------------------------------------------------
    */

    'currency' => env('DASHBOARD_CURRENCY', 'MXN'),

];
