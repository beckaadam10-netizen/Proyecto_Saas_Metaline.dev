<?php

use App\Http\Controllers\Auth\TwoFactorSetupController;
use App\Http\Controllers\DashboardController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Configuración obligatoria del 2FA (única pantalla del panel accesible sin 2FA).
Route::get('seguridad/configurar-2fa', TwoFactorSetupController::class)
    ->middleware(['auth', 'verified', 'can:panel.ver', RequirePassword::class])
    ->name('two-factor.setup');

// Panel: sesión, correo verificado, rol con acceso y 2FA confirmado.
Route::middleware(['auth', 'verified', 'can:panel.ver', 'two-factor.required'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    require __DIR__.'/clients.php';
    require __DIR__.'/products.php';
    require __DIR__.'/projects.php';
    require __DIR__.'/plans.php';
    require __DIR__.'/subscriptions.php';
    require __DIR__.'/billing.php';
    require __DIR__.'/reports.php';
    require __DIR__.'/infrastructure.php';
    require __DIR__.'/security.php';
});

require __DIR__.'/settings.php';
