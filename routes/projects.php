<?php

use App\Http\Controllers\Projects\ProjectController;
use App\Models\CustomProject;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sistemas a la medida
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con
| CustomProjectPolicy.
|
*/

Route::middleware('can:viewAny,'.CustomProject::class)
    ->prefix('sistemas')
    ->name('projects.')
    ->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::get('nuevo', [ProjectController::class, 'create'])->name('create');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::get('{project}', [ProjectController::class, 'show'])->name('show');
        Route::get('{project}/editar', [ProjectController::class, 'edit'])->name('edit');
        Route::put('{project}', [ProjectController::class, 'update'])->name('update');
        Route::post('{project}/estado', [ProjectController::class, 'updateStatus'])->name('status');
        Route::post('{project}/archivar', [ProjectController::class, 'archive'])->name('archive');
        Route::post('{project}/desarchivar', [ProjectController::class, 'restore'])->name('restore');
        Route::delete('{project}', [ProjectController::class, 'destroy'])->middleware('throttle:6,1')->name('destroy');
    });
