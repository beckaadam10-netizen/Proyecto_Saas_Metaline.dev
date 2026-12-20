<?php

namespace App\Http\Middleware;

use App\Models\SecuritySettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Once;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica la duración de las sesiones antes de que Laravel abra la sesión.
 * Los demás parámetros se leen en el lugar donde se usan.
 */
class ApplySecuritySettings
{
    public function handle(Request $request, Closure $next): Response
    {
        // Cada petición lee los valores vigentes, aunque el proceso siga vivo.
        Once::flush();
        config(['session.lifetime' => SecuritySettings::current()->session_minutes]);

        return $next($request);
    }
}
