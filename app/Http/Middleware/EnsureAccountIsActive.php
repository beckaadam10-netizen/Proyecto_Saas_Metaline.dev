<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Expulsa a una cuenta desactivada aunque conserve una sesión abierta.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isDeactivated()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson() && ! $request->header('X-Inertia')
                ? abort(403, 'La cuenta está desactivada.')
                : redirect()->route('login')->withErrors(['email' => 'Tu cuenta está desactivada. Habla con un superadministrador.']);
        }

        return $next($request);
    }
}
