<?php

use App\Http\Controllers\Infrastructure\ProviderController;
use App\Http\Controllers\Infrastructure\ServerController;
use App\Models\InfrastructureProvider;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Infraestructura
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Entra quien ve la infraestructura o sus costos;
| cada acción se autoriza además con su policy. Nada de lo que hay aquí
| se conecta con servidores ni proveedores reales.
|
*/

Route::middleware('can:viewAny,'.InfrastructureProvider::class)
    ->prefix('infraestructura')
    ->name('infrastructure.')
    ->group(function () {
        // El resumen llega con el panel de infraestructura (entrega 9).
        Route::redirect('/', '/infraestructura/proveedores')->name('index');

        Route::get('proveedores', [ProviderController::class, 'index'])->name('providers.index');
        Route::post('proveedores', [ProviderController::class, 'store'])->name('providers.store');
        Route::post('proveedores/habituales', [ProviderController::class, 'storeCommon'])->name('providers.common');
        Route::get('proveedores/{provider}', [ProviderController::class, 'show'])->name('providers.show');
        Route::put('proveedores/{provider}', [ProviderController::class, 'update'])->name('providers.update');
        Route::patch('proveedores/{provider}/estado', [ProviderController::class, 'status'])->name('providers.status');
        Route::delete('proveedores/{provider}', [ProviderController::class, 'destroy'])->name('providers.destroy');

        Route::get('servidores', [ServerController::class, 'index'])->name('servers.index');
        Route::post('servidores', [ServerController::class, 'store'])->name('servers.store');
        Route::get('servidores/{server}', [ServerController::class, 'show'])->name('servers.show');
        Route::put('servidores/{server}', [ServerController::class, 'update'])->name('servers.update');
        Route::post('servidores/{server}/estado', [ServerController::class, 'status'])->name('servers.status');
        Route::delete('servidores/{server}', [ServerController::class, 'destroy'])->name('servers.destroy');
        Route::post('servidores/{server}/incidencias', [ServerController::class, 'storeIncident'])->name('servers.incidents.store');
        Route::post('servidores/{server}/incidencias/{incident}/resolver', [ServerController::class, 'resolveIncident'])->scopeBindings()->name('servers.incidents.resolve');
    });
