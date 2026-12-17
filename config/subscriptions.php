<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Período de gracia
    |--------------------------------------------------------------------------
    |
    | Días que una suscripción sigue en uso después de vencer. Es el valor
    | inicial: cada suscripción puede tener el suyo, hasta el máximo. El
    | máximo debe ser menor que el período de facturación más corto.
    |
    */

    'grace_days' => (int) env('SUBSCRIPTIONS_GRACE_DAYS', 7),
    'max_grace_days' => 27,

    /*
    |--------------------------------------------------------------------------
    | Renovaciones
    |--------------------------------------------------------------------------
    |
    | Con cuántos días de anticipación se puede renovar, y desde cuándo se
    | avisa de un vencimiento próximo.
    |
    */

    'renewal_window_days' => 30,
    'notice_days' => 7,

    /*
    |--------------------------------------------------------------------------
    | Cobros
    |--------------------------------------------------------------------------
    |
    | Con cuántos días de anticipación se genera solo el cobro del próximo
    | período, y cuántos días hay para pagar el primero o uno atrasado.
    |
    */

    'charge_days_before' => 10,
    'charge_payment_days' => 7,

    /*
    |--------------------------------------------------------------------------
    | Avisos a las aplicaciones SaaS
    |--------------------------------------------------------------------------
    |
    | Espera, en minutos, antes de cada reintento. Al agotarlos, el aviso
    | queda como fallido para revisión manual; la suscripción no cambia.
    |
    */

    'event_retry_minutes' => [1, 5, 30, 120, 720],

];
