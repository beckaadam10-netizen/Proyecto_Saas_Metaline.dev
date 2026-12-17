<?php

use App\Http\Controllers\Reports\ReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Reportes
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Exige reportes.ver: Soporte no ve información
| financiera.
|
*/

Route::middleware('can:reportes.ver')
    ->prefix('reportes')
    ->name('reports.')
    ->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('exportar/{format}', [ReportController::class, 'export'])
            ->whereIn('format', ['pdf', 'xlsx'])
            ->middleware('throttle:20,1')
            ->name('export');
    });
