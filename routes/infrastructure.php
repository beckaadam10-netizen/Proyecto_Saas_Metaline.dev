<?php

use App\Http\Controllers\Infrastructure\DomainController;
use App\Http\Controllers\Infrastructure\InstallationController;
use App\Http\Controllers\Infrastructure\ProviderController;
use App\Http\Controllers\Infrastructure\ServerController;
use App\Models\InfrastructureProvider;
use App\Models\Installation;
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
        Route::get('/', fn () => redirect()->route(request()->user()->can('viewAny', Installation::class) ? 'infrastructure.installations.index' : 'infrastructure.providers.index'))->name('index');

        Route::get('instalaciones', [InstallationController::class, 'index'])->name('installations.index');
        Route::post('instalaciones', [InstallationController::class, 'store'])->name('installations.store');
        Route::get('instalaciones/{installation}', [InstallationController::class, 'show'])->name('installations.show');
        Route::put('instalaciones/{installation}', [InstallationController::class, 'update'])->name('installations.update');
        Route::post('instalaciones/{installation}/estado', [InstallationController::class, 'status'])->name('installations.status');
        Route::post('instalaciones/{installation}/despliegues', [InstallationController::class, 'deploy'])->name('installations.deploy');
        Route::delete('instalaciones/{installation}', [InstallationController::class, 'destroy'])->name('installations.destroy');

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

        Route::get('dominios', [DomainController::class, 'index'])->name('domains.index');
        Route::post('dominios', [DomainController::class, 'store'])->name('domains.store');
        Route::get('dominios/{domain}', [DomainController::class, 'show'])->name('domains.show');
        Route::put('dominios/{domain}', [DomainController::class, 'update'])->name('domains.update');
        Route::post('dominios/{domain}/estado', [DomainController::class, 'status'])->name('domains.status');
        Route::post('dominios/{domain}/renovar', [DomainController::class, 'renew'])->name('domains.renew');
        Route::delete('dominios/{domain}', [DomainController::class, 'destroy'])->name('domains.destroy');
        Route::scopeBindings()->prefix('dominios/{domain}/dns')->name('domains.dns.')->group(function () {
            Route::post('/', [DomainController::class, 'storeDns'])->name('store');
            Route::put('{dnsRecord}', [DomainController::class, 'updateDns'])->name('update');
            Route::delete('{dnsRecord}', [DomainController::class, 'destroyDns'])->name('destroy');
        });
    });
