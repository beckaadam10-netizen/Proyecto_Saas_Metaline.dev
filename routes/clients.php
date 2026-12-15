<?php

use App\Http\Controllers\Clients\ClientAddressController;
use App\Http\Controllers\Clients\ClientContactController;
use App\Http\Controllers\Clients\ClientController;
use App\Http\Controllers\Clients\ClientNoteController;
use App\Models\Client;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Módulo de clientes
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con ClientPolicy.
|
*/

Route::middleware('can:viewAny,'.Client::class)
    ->prefix('clientes')
    ->name('clients.')
    ->group(function () {
        Route::get('/', [ClientController::class, 'index'])->name('index');
        Route::get('nuevo', [ClientController::class, 'create'])->name('create');
        Route::post('/', [ClientController::class, 'store'])->name('store');
        Route::get('{client}', [ClientController::class, 'show'])->name('show');
        Route::get('{client}/editar', [ClientController::class, 'edit'])->name('edit');
        Route::put('{client}', [ClientController::class, 'update'])->name('update');
        Route::patch('{client}/estado', [ClientController::class, 'updateStatus'])->name('status');
        Route::delete('{client}', [ClientController::class, 'destroy'])
            ->middleware('throttle:6,1')
            ->name('destroy');

        // Scoped bindings: el contacto, la dirección o la nota deben
        // pertenecer al cliente de la URL (si no, 404).
        Route::scopeBindings()->group(function () {
            Route::post('{client}/contactos', [ClientContactController::class, 'store'])->name('contacts.store');
            Route::put('{client}/contactos/{contact}', [ClientContactController::class, 'update'])->name('contacts.update');
            Route::patch('{client}/contactos/{contact}/principal', [ClientContactController::class, 'makePrimary'])->name('contacts.primary');
            Route::delete('{client}/contactos/{contact}', [ClientContactController::class, 'destroy'])->name('contacts.destroy');

            Route::post('{client}/direcciones', [ClientAddressController::class, 'store'])->name('addresses.store');
            Route::put('{client}/direcciones/{address}', [ClientAddressController::class, 'update'])->name('addresses.update');
            Route::patch('{client}/direcciones/{address}/principal', [ClientAddressController::class, 'makePrimary'])->name('addresses.primary');
            Route::delete('{client}/direcciones/{address}', [ClientAddressController::class, 'destroy'])->name('addresses.destroy');

            Route::post('{client}/observaciones', [ClientNoteController::class, 'store'])->name('notes.store');
            Route::delete('{client}/observaciones/{note}', [ClientNoteController::class, 'destroy'])->name('notes.destroy');
        });
    });
