<?php

use App\Services\Dashboard\Providers\BillingMetricsProvider;
use App\Services\Dashboard\Providers\ClientMetricsProvider;
use App\Services\Dashboard\Providers\InfrastructureMetricsProvider;
use App\Services\Dashboard\Providers\ProductMetricsProvider;
use App\Services\Dashboard\Providers\ProjectMetricsProvider;
use App\Services\Dashboard\Providers\SecurityMetricsProvider;
use App\Services\Dashboard\Providers\SubscriptionMetricsProvider;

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
        InfrastructureMetricsProvider::class,
        SecurityMetricsProvider::class,
        ClientMetricsProvider::class,
        ProductMetricsProvider::class,
        ProjectMetricsProvider::class,
        SubscriptionMetricsProvider::class,
        BillingMetricsProvider::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Moneda de los importes (ISO 4217)
    |--------------------------------------------------------------------------
    */

    // Bolivianos (Bs). Metaline.dev opera en Bolivia.
    'currency' => env('DASHBOARD_CURRENCY', 'BOB'),

];
