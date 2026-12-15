<?php

use App\Http\Controllers\Plans\PlanComparisonController;
use App\Http\Controllers\Plans\PlanController;
use App\Http\Controllers\Plans\PlanFeatureController;
use App\Http\Controllers\Plans\PlanLimitController;
use App\Http\Controllers\Plans\PlanPriceController;
use App\Models\Plan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Planes comerciales
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con PlanPolicy.
|
*/

Route::middleware('can:viewAny,'.Plan::class)
    ->prefix('planes')
    ->name('plans.')
    ->group(function () {
        Route::get('/', [PlanController::class, 'index'])->name('index');
        Route::get('comparar', PlanComparisonController::class)->name('compare');
        Route::get('nuevo', [PlanController::class, 'create'])->name('create');
        Route::post('/', [PlanController::class, 'store'])->name('store');
        Route::get('{plan}', [PlanController::class, 'show'])->name('show');
        Route::get('{plan}/editar', [PlanController::class, 'edit'])->name('edit');
        Route::put('{plan}', [PlanController::class, 'update'])->name('update');
        Route::patch('{plan}/estado', [PlanController::class, 'updateStatus'])->name('status');
        Route::patch('{plan}/publicacion', [PlanController::class, 'updateVisibility'])->name('visibility');
        Route::patch('{plan}/mover', [PlanController::class, 'move'])->name('move');
        Route::delete('{plan}', [PlanController::class, 'destroy'])
            ->middleware('throttle:6,1')
            ->name('destroy');

        Route::get('{plan}/funcionalidades', [PlanFeatureController::class, 'edit'])->name('features.edit');
        Route::put('{plan}/funcionalidades', [PlanFeatureController::class, 'update'])->name('features.update');

        Route::get('{plan}/limites', [PlanLimitController::class, 'edit'])->name('limits.edit');
        Route::put('{plan}/limites', [PlanLimitController::class, 'update'])->name('limits.update');

        Route::post('{plan}/precios', [PlanPriceController::class, 'store'])->name('prices.store');
        // Scoped binding: el precio debe pertenecer al plan de la URL.
        Route::patch('{plan}/precios/{price}/retirar', [PlanPriceController::class, 'retire'])
            ->scopeBindings()
            ->name('prices.retire');
    });
