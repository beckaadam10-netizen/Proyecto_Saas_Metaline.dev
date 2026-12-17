<?php

use App\Http\Controllers\Projects\MilestoneController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\QuotationController;
use App\Models\CustomProject;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sistemas a la medida
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con
| CustomProjectPolicy o ProjectQuotationPolicy.
|
*/

Route::middleware('can:viewAny,'.CustomProject::class)
    ->prefix('sistemas')
    ->name('projects.')
    ->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('nuevo', [ProjectController::class, 'create'])->name('create');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::prefix('cotizaciones')->name('quotations.')->group(function () {
            Route::get('/', [QuotationController::class, 'index'])->name('index');
            Route::get('nueva', [QuotationController::class, 'create'])->name('create');
            Route::post('/', [QuotationController::class, 'store'])->name('store');
            Route::get('{quotation}', [QuotationController::class, 'show'])->name('show');
            Route::get('{quotation}/editar', [QuotationController::class, 'edit'])->name('edit');
            Route::put('{quotation}', [QuotationController::class, 'update'])->name('update');
            Route::delete('{quotation}', [QuotationController::class, 'destroy'])->name('destroy');
            Route::get('{quotation}/pdf', [QuotationController::class, 'file'])->middleware('throttle:60,1')->name('file');
            Route::post('{quotation}/enviar', [QuotationController::class, 'send'])->name('send');
            Route::post('{quotation}/revisar', [QuotationController::class, 'revise'])->name('revise');
            Route::post('{quotation}/aprobar', [QuotationController::class, 'approve'])->name('approve');
            Route::post('{quotation}/rechazar', [QuotationController::class, 'reject'])->name('reject');
            Route::post('{quotation}/convertir', [QuotationController::class, 'convert'])->name('convert');
        });

        Route::get('{project}', [ProjectController::class, 'show'])->name('show');
        Route::get('{project}/editar', [ProjectController::class, 'edit'])->name('edit');
        Route::put('{project}', [ProjectController::class, 'update'])->name('update');
        Route::post('{project}/estado', [ProjectController::class, 'updateStatus'])->name('status');
        Route::scopeBindings()->prefix('{project}/cobros')->name('milestones.')->group(function () {
            Route::post('/', [MilestoneController::class, 'store'])->name('store');
            Route::post('plan', [MilestoneController::class, 'preset'])->name('preset');
            Route::post('vincular', [MilestoneController::class, 'link'])->name('link');
            Route::put('{milestone}', [MilestoneController::class, 'update'])->name('update');
            Route::delete('{milestone}', [MilestoneController::class, 'destroy'])->name('destroy');
            Route::post('{milestone}/generar', [MilestoneController::class, 'charge'])->name('charge');
        });
        Route::post('{project}/archivar', [ProjectController::class, 'archive'])->name('archive');
        Route::post('{project}/desarchivar', [ProjectController::class, 'restore'])->name('restore');
        Route::delete('{project}', [ProjectController::class, 'destroy'])->middleware('throttle:6,1')->name('destroy');
    });
