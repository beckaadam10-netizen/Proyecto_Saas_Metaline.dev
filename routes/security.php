<?php

use App\Enums\Permission;
use App\Http\Controllers\Security\ActivityController;
use App\Http\Controllers\Security\ApiCredentialController;
use App\Http\Controllers\Security\EventController;
use App\Http\Controllers\Security\IncidentController;
use App\Http\Controllers\Security\OverviewController;
use App\Http\Controllers\Security\PolicyController;
use App\Http\Controllers\Security\SessionController;
use App\Http\Controllers\Security\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Seguridad
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con su policy, y las
| que cambian accesos piden la contraseña de quien las hace.
|
*/

Route::middleware('can:'.Permission::SecurityView->value)
    ->prefix('seguridad')
    ->name('security.')
    ->group(function () {
        Route::get('/', OverviewController::class)->name('index');

        Route::get('usuarios', [UserController::class, 'index'])->name('users.index');
        Route::get('usuarios/{user}', [UserController::class, 'show'])->name('users.show');

        // Solo lectura: el registro no tiene rutas para cambiarlo.
        Route::get('actividades', ActivityController::class)->name('activity');

        Route::get('sesiones', [SessionController::class, 'index'])->name('sessions.index');

        Route::get('eventos', [EventController::class, 'index'])->name('events.index');
        Route::post('eventos/{securityEvent}/revision', [EventController::class, 'review'])->name('events.review');

        // Sin ruta para eliminar: un incidente se cierra y conserva su historial.
        Route::get('incidentes', [IncidentController::class, 'index'])->name('incidents.index');
        Route::post('incidentes', [IncidentController::class, 'store'])->name('incidents.store');
        Route::get('incidentes/{securityIncident}', [IncidentController::class, 'show'])->name('incidents.show');
        Route::put('incidentes/{securityIncident}', [IncidentController::class, 'update'])->name('incidents.update');
        Route::post('incidentes/{securityIncident}/estado', [IncidentController::class, 'status'])->name('incidents.status');
        Route::post('incidentes/{securityIncident}/seguimiento', [IncidentController::class, 'follow'])->name('incidents.follow');

        Route::get('api', [ApiCredentialController::class, 'index'])->name('api.index');
        Route::get('api/{credential}', [ApiCredentialController::class, 'show'])->name('api.show');

        Route::get('politicas', [PolicyController::class, 'index'])->name('policies');
        Route::get('configuracion', [PolicyController::class, 'edit'])->name('settings');

        // Límite por la contraseña que se comprueba en cada una.
        Route::middleware('throttle:20,1')->group(function () {
            Route::post('usuarios', [UserController::class, 'store'])->name('users.store');
            Route::put('usuarios/{user}', [UserController::class, 'update'])->name('users.update');
            Route::post('usuarios/{user}/desactivar', [UserController::class, 'deactivate'])->name('users.deactivate');
            Route::post('usuarios/{user}/activar', [UserController::class, 'reactivate'])->name('users.reactivate');
            Route::post('usuarios/{user}/enlace', [UserController::class, 'accessLink'])->name('users.access-link');
            Route::post('usuarios/{user}/restablecer-2fa', [UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
            Route::post('usuarios/{user}/cerrar-sesiones', [UserController::class, 'closeSessions'])->name('users.close-sessions');
            Route::post('api', [ApiCredentialController::class, 'store'])->name('api.store');
            Route::post('api/{credential}/rotar', [ApiCredentialController::class, 'rotate'])->name('api.rotate');
            Route::post('api/{credential}/revocar', [ApiCredentialController::class, 'revoke'])->name('api.revoke');
            Route::put('configuracion', [PolicyController::class, 'update'])->name('settings.update');
            Route::delete('sesiones/{user}/{key}', [SessionController::class, 'destroy'])->where('key', '[a-f0-9]{64}')->name('sessions.destroy');
        });
    });
