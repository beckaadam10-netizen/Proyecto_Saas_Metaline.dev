<?php

use App\Http\Controllers\Infrastructure\BackupController;
use App\Http\Controllers\Infrastructure\BackupScheduleController;
use App\Http\Controllers\Infrastructure\CostController;
use App\Http\Controllers\Infrastructure\DatabaseController;
use App\Http\Controllers\Infrastructure\DomainController;
use App\Http\Controllers\Infrastructure\InstallationController;
use App\Http\Controllers\Infrastructure\MonitoringController;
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
        Route::get('/', fn () => redirect()->route(request()->user()->can('viewAny', Installation::class) ? 'infrastructure.installations.index' : 'infrastructure.costs.index'))->name('index');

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

        Route::get('bases-de-datos', [DatabaseController::class, 'index'])->name('databases.index');
        Route::post('bases-de-datos', [DatabaseController::class, 'store'])->name('databases.store');
        Route::get('bases-de-datos/{database}', [DatabaseController::class, 'show'])->name('databases.show');
        Route::put('bases-de-datos/{database}', [DatabaseController::class, 'update'])->name('databases.update');
        Route::post('bases-de-datos/{database}/estado', [DatabaseController::class, 'status'])->name('databases.status');
        Route::post('bases-de-datos/{database}/configuracion', [DatabaseController::class, 'configuration'])->name('databases.configuration');
        Route::post('bases-de-datos/{database}/mediciones', [DatabaseController::class, 'storeSize'])->name('databases.sizes.store');
        Route::delete('bases-de-datos/{database}/mediciones/{size}', [DatabaseController::class, 'destroySize'])->scopeBindings()->name('databases.sizes.destroy');
        Route::delete('bases-de-datos/{database}', [DatabaseController::class, 'destroy'])->name('databases.destroy');

        Route::get('respaldos/politicas', [BackupScheduleController::class, 'index'])->name('schedules.index');
        Route::post('respaldos/politicas', [BackupScheduleController::class, 'store'])->name('schedules.store');
        Route::put('respaldos/politicas/{schedule}', [BackupScheduleController::class, 'update'])->name('schedules.update');
        Route::post('respaldos/politicas/{schedule}/estado', [BackupScheduleController::class, 'toggle'])->name('schedules.toggle');
        Route::delete('respaldos/politicas/{schedule}', [BackupScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('respaldos', [BackupController::class, 'index'])->name('backups.index');
        Route::post('respaldos', [BackupController::class, 'store'])->name('backups.store');
        Route::get('respaldos/{backup}', [BackupController::class, 'show'])->name('backups.show');
        Route::post('respaldos/{backup}/iniciar', [BackupController::class, 'start'])->name('backups.start');
        Route::post('respaldos/{backup}/completar', [BackupController::class, 'complete'])->name('backups.complete');
        Route::post('respaldos/{backup}/fallido', [BackupController::class, 'fail'])->name('backups.fail');
        Route::post('respaldos/{backup}/cancelar', [BackupController::class, 'cancel'])->name('backups.cancel');
        Route::post('respaldos/{backup}/restauraciones', [BackupController::class, 'restore'])->middleware('throttle:10,1')->name('backups.restore');
        Route::post('respaldos/{backup}/restauraciones/{restore}', [BackupController::class, 'restoreResult'])->scopeBindings()->name('backups.restores.result');
        Route::delete('respaldos/{backup}', [BackupController::class, 'destroy'])->name('backups.destroy');

        Route::get('costos', [CostController::class, 'index'])->name('costs.index');
        Route::post('costos', [CostController::class, 'store'])->name('costs.store');
        Route::get('costos/{cost}', [CostController::class, 'show'])->name('costs.show');
        Route::put('costos/{cost}', [CostController::class, 'update'])->name('costs.update');
        Route::post('costos/{cost}/estado', [CostController::class, 'status'])->name('costs.status');
        Route::post('costos/{cost}/pagos', [CostController::class, 'pay'])->name('costs.pay');
        Route::post('costos/{cost}/pagos/{payment}/anular', [CostController::class, 'voidPayment'])->scopeBindings()->middleware('throttle:10,1')->name('costs.payments.void');
        Route::delete('costos/{cost}', [CostController::class, 'destroy'])->name('costs.destroy');

        Route::get('monitoreo', [MonitoringController::class, 'index'])->name('monitoring.index');
        Route::get('monitoreo/alertas', [MonitoringController::class, 'alerts'])->name('monitoring.alerts');
        Route::post('monitoreo/alertas/{alert}/atender', [MonitoringController::class, 'acknowledge'])->name('monitoring.acknowledge');
        Route::post('monitoreo/umbrales', [MonitoringController::class, 'settings'])->name('monitoring.settings');
        Route::post('monitoreo/dominios/{domain}/vigilar', [MonitoringController::class, 'toggleDomain'])->name('monitoring.domains.toggle');
        // Cada revisión sale a internet: se limita por usuario.
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('monitoreo/revisar', [MonitoringController::class, 'run'])->name('monitoring.run');
            Route::post('monitoreo/dominios/{domain}/revisar', [MonitoringController::class, 'checkDomain'])->name('monitoring.domains.check');
        });
    });
