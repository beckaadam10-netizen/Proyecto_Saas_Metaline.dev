<?php

namespace App\Actions\Fortify;

use Closure;
use Illuminate\Http\Request;

/**
 * Paso del flujo de inicio de sesión que desactiva "Recordarme".
 *
 * El panel de superadministración no emite tokens de sesión de larga
 * duración: aunque la petición incluya "remember", se ignora en el
 * servidor (no basta con ocultar la casilla en la interfaz).
 */
class DisableRememberMe
{
    public function handle(Request $request, Closure $next): mixed
    {
        $request->merge(['remember' => false]);

        return $next($request);
    }
}
