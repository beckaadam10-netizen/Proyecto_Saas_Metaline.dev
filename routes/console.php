<?php

use App\Models\SecurityEvent;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Tareas programadas
|--------------------------------------------------------------------------
|
| En producción requieren el cron de Laravel ("php artisan schedule:run"
| cada minuto). En local se pueden ejecutar con "php artisan schedule:work".
|
*/

// Depura la bitácora de seguridad (conserva SecurityEvent::RETENTION_MONTHS meses).
Schedule::command('model:prune', ['--model' => [SecurityEvent::class]])
    ->daily()
    ->onOneServer();

// Cuotas de mantenimiento próximas.
Schedule::command('metaline:cobrar-mantenimientos')
    ->hourlyAt(10)
    ->withoutOverlapping()
    ->onOneServer();

// Vencimientos de suscripciones. Cada hora: si el servidor estuvo apagado a
// medianoche, se pone al día solo.
Schedule::command('metaline:vencer-suscripciones')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();
