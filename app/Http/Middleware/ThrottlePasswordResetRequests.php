<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limita los intentos en "recuperar contraseña" y "restablecer contraseña".
 *
 * Fortify registra esas rutas sin límite de intentos; este middleware les
 * aplica el limitador "password-reset" (definido en FortifyServiceProvider)
 * sin modificar el código de Fortify.
 */
class ThrottlePasswordResetRequests
{
    public function __construct(private ThrottleRequests $throttle) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && $request->routeIs('password.email', 'password.update')) {
            return $this->throttle->handle($request, $next, 'password-reset');
        }

        return $next($request);
    }
}
