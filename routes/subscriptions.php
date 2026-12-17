<?php

use App\Http\Controllers\Subscriptions\SubscriptionController;
use App\Http\Controllers\Subscriptions\SubscriptionStateController;
use App\Http\Controllers\Subscriptions\SubscriptionTermsController;
use App\Models\Subscription;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Suscripciones SaaS
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con
| SubscriptionPolicy. No hay ruta para eliminar.
|
*/

Route::middleware('can:viewAny,'.Subscription::class)
    ->prefix('suscripciones')
    ->name('subscriptions.')
    ->group(function () {
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::get('nueva', [SubscriptionController::class, 'create'])->name('create');
        Route::post('/', [SubscriptionController::class, 'store'])->name('store');
        Route::get('{subscription}', [SubscriptionController::class, 'show'])->name('show');
        Route::put('{subscription}', [SubscriptionController::class, 'update'])->name('update');

        Route::post('{subscription}/activar', [SubscriptionStateController::class, 'activate'])->name('activate');
        Route::post('{subscription}/renovar', [SubscriptionStateController::class, 'renew'])->name('renew');
        Route::post('{subscription}/cobro', [SubscriptionStateController::class, 'charge'])->name('charge');
        Route::post('{subscription}/suspender', [SubscriptionStateController::class, 'suspend'])->name('suspend');
        Route::post('{subscription}/reactivar', [SubscriptionStateController::class, 'reactivate'])->name('reactivate');
        Route::post('{subscription}/cancelar', [SubscriptionStateController::class, 'cancel'])
            ->middleware('throttle:6,1')
            ->name('cancel');

        Route::get('{subscription}/plan', [SubscriptionTermsController::class, 'editPlan'])->name('plan.edit');
        Route::post('{subscription}/plan', [SubscriptionTermsController::class, 'changePlan'])->name('plan.update');
        Route::post('{subscription}/precio', [SubscriptionTermsController::class, 'changePrice'])->name('price');
        Route::post('{subscription}/limites', [SubscriptionTermsController::class, 'adjustLimits'])->name('limits');
        Route::post('{subscription}/limites/{limit}/confirmar', [SubscriptionTermsController::class, 'confirmReduction'])
            ->scopeBindings()
            ->name('limits.confirm');
        Route::post('{subscription}/cambio-programado/anular', [SubscriptionTermsController::class, 'discard'])->name('scheduled.discard');
    });
