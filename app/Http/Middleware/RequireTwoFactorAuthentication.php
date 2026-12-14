<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA obligatorio para todos los usuarios del panel.
 *
 * Mientras la cuenta no tenga la autenticación en dos pasos confirmada,
 * cualquier ruta del panel redirige a la pantalla de configuración.
 */
class RequireTwoFactorAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasEnabledTwoFactorAuthentication()) {
            if ($request->expectsJson()) {
                abort(403, 'Debes configurar la autenticación en dos pasos.');
            }

            return redirect()->route('two-factor.setup');
        }

        return $next($request);
    }
}
