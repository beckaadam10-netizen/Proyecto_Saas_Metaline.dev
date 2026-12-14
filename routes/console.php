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
