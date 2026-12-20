<?php

use App\Enums\ApiAbility;
use App\Http\Controllers\Api\InstallationStatusController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API de instalaciones
|--------------------------------------------------------------------------
|
| La usan los sistemas instalados para los clientes, no el navegador. Cada
| solicitud va firmada con la credencial de su instalación
| (App\Http\Middleware\AuthenticateInstallation). Ver docs/api-instalaciones.md.
|
*/

Route::prefix('v1')->name('api.')->middleware('throttle:installations')->group(function () {
    Route::post('instalacion/estado', InstallationStatusController::class)
        ->middleware('installation:'.ApiAbility::ReportStatus->value)
        ->name('installation.status');
});
