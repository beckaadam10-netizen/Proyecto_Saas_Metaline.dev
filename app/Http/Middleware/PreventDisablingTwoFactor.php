<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Impide desactivar la autenticación en dos pasos.
 *
 * Fortify expone la ruta "two-factor.disable"; como el 2FA es obligatorio
 * en el panel, se bloquea en el servidor (no basta con ocultar el botón).
 */
class PreventDisablingTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('two-factor.disable')) {
            abort(403, 'La autenticación en dos pasos es obligatoria y no se puede desactivar.');
        }

        return $next($request);
    }
}
