<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

/**
 * Pantalla de configuración obligatoria del 2FA.
 *
 * El alta, la confirmación y los códigos de recuperación los gestionan
 * las rutas de Fortify; aquí solo se presenta el proceso. Al terminar,
 * la misma pantalla muestra los códigos de recuperación antes de
 * continuar al panel.
 */
class TwoFactorSetupController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('auth/two-factor-setup', [
            'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            'requiresConfirmation' => Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm'),
            // Hay un secreto generado pero sin confirmar (proceso a medias).
            'hasPendingSetup' => ! is_null($user->two_factor_secret) && is_null($user->two_factor_confirmed_at),
        ]);
    }
}
