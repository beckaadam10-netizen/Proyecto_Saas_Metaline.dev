<?php

use App\Models\ApiRequestNonce;
use App\Models\DomainCheck;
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

// Depura la bitácora de seguridad (SecurityEvent::RETENTION_MONTHS meses) y las
// revisiones de dominios (DomainCheck::RETENTION_DAYS días).
Schedule::command('model:prune', ['--model' => [SecurityEvent::class, DomainCheck::class]])
    ->daily()
    ->onOneServer();

// Solicitudes de la API ya atendidas: se recuerdan una hora.
Schedule::command('model:prune', ['--model' => [ApiRequestNonce::class]])
    ->hourlyAt(25)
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

// Visita los dominios vigilados y actualiza las alertas. Necesita la cola.
Schedule::command('metaline:monitorear')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->onOneServer();
