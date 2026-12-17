<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cotizaciones
    |--------------------------------------------------------------------------
    |
    | Días de validez que se proponen al crear una cotización o una revisión.
    |
    */

    'quotation_days' => 15,

    /*
    |--------------------------------------------------------------------------
    | Mantenimiento
    |--------------------------------------------------------------------------
    |
    | Días de anticipación con que se genera el cobro de cada cuota, se avisa
    | que un contrato está por terminar y se permite renovarlo.
    |
    */

    'maintenance_charge_days_before' => 10,
    'maintenance_notice_days' => 30,
    'maintenance_renewal_days' => 60,

];
