<?php

use App\Http\Controllers\Products\ProductCategoryController;
use App\Http\Controllers\Products\ProductController;
use App\Http\Controllers\Products\ProductDomainController;
use App\Http\Controllers\Products\ProductFeatureController;
use App\Http\Controllers\Products\ProductLimitController;
use App\Http\Controllers\Products\ProductLogoController;
use App\Http\Controllers\Products\ProductModuleController;
use App\Http\Controllers\Products\ProductVersionController;
use App\Models\SaasProduct;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catálogo de productos SaaS
|--------------------------------------------------------------------------
|
| Se carga dentro del grupo del panel (auth, verified, can:panel.ver,
| two-factor.required). Cada acción se autoriza además con SaasProductPolicy
| o ProductCategoryPolicy.
|
*/

Route::middleware('can:viewAny,'.SaasProduct::class)
    ->prefix('productos')
    ->name('products.')
    ->group(function () {
        Route::get('categorias', [ProductCategoryController::class, 'index'])->name('categories.index');
        Route::post('categorias', [ProductCategoryController::class, 'store'])->name('categories.store');
        Route::put('categorias/{category}', [ProductCategoryController::class, 'update'])->name('categories.update');
        Route::delete('categorias/{category}', [ProductCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('nuevo', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('{product}', [ProductController::class, 'show'])->name('show');
        Route::get('{product}/logo', ProductLogoController::class)->name('logo');
        Route::get('{product}/editar', [ProductController::class, 'edit'])->name('edit');
        Route::put('{product}', [ProductController::class, 'update'])->name('update');
        Route::patch('{product}/estado', [ProductController::class, 'updateStatus'])->name('status');
        Route::delete('{product}', [ProductController::class, 'destroy'])
            ->middleware('throttle:6,1')
            ->name('destroy');

        // Scoped bindings: cada elemento debe pertenecer al producto (y la
        // funcionalidad, al módulo) de la URL; si no, 404.
        Route::scopeBindings()->group(function () {
            Route::post('{product}/modulos', [ProductModuleController::class, 'store'])->name('modules.store');
            Route::put('{product}/modulos/{module}', [ProductModuleController::class, 'update'])->name('modules.update');
            Route::patch('{product}/modulos/{module}/activo', [ProductModuleController::class, 'toggle'])->name('modules.toggle');
            Route::patch('{product}/modulos/{module}/mover', [ProductModuleController::class, 'move'])->name('modules.move');
            Route::delete('{product}/modulos/{module}', [ProductModuleController::class, 'destroy'])->name('modules.destroy');

            Route::post('{product}/modulos/{module}/funcionalidades', [ProductFeatureController::class, 'store'])->name('features.store');
            Route::put('{product}/modulos/{module}/funcionalidades/{feature}', [ProductFeatureController::class, 'update'])->name('features.update');
            Route::patch('{product}/modulos/{module}/funcionalidades/{feature}/activo', [ProductFeatureController::class, 'toggle'])->name('features.toggle');
            Route::patch('{product}/modulos/{module}/funcionalidades/{feature}/mover', [ProductFeatureController::class, 'move'])->name('features.move');
            Route::delete('{product}/modulos/{module}/funcionalidades/{feature}', [ProductFeatureController::class, 'destroy'])->name('features.destroy');

            Route::post('{product}/versiones', [ProductVersionController::class, 'store'])->name('versions.store');
            Route::put('{product}/versiones/{version}', [ProductVersionController::class, 'update'])->name('versions.update');
            Route::patch('{product}/versiones/{version}/actual', [ProductVersionController::class, 'makeCurrent'])->name('versions.current');
            Route::delete('{product}/versiones/{version}', [ProductVersionController::class, 'destroy'])->name('versions.destroy');

            Route::post('{product}/dominios', [ProductDomainController::class, 'store'])->name('domains.store');
            Route::put('{product}/dominios/{domain}', [ProductDomainController::class, 'update'])->name('domains.update');
            Route::patch('{product}/dominios/{domain}/principal', [ProductDomainController::class, 'makePrimary'])->name('domains.primary');
            Route::delete('{product}/dominios/{domain}', [ProductDomainController::class, 'destroy'])->name('domains.destroy');

            Route::post('{product}/limites', [ProductLimitController::class, 'store'])->name('limits.store');
            Route::put('{product}/limites/{limit}', [ProductLimitController::class, 'update'])->name('limits.update');
            Route::patch('{product}/limites/{limit}/mover', [ProductLimitController::class, 'move'])->name('limits.move');
            Route::delete('{product}/limites/{limit}', [ProductLimitController::class, 'destroy'])->name('limits.destroy');
        });
    });
