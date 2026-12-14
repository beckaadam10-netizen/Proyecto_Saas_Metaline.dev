<?php

namespace App\Http\Middleware;

use App\Events\TurnstileFailed;
use App\Services\TurnstileVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige un token válido de Cloudflare Turnstile en los formularios públicos
 * de autenticación. La validación ocurre siempre en el servidor.
 */
class VerifyTurnstile
{
    /**
     * Rutas protegidas (POST).
     */
    private const PROTECTED_ROUTES = ['login.store', 'password.email'];

    public const TOKEN_FIELD = 'cf-turnstile-response';

    public function __construct(private TurnstileVerifier $turnstile) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post')
            || ! $request->routeIs(...self::PROTECTED_ROUTES)
            || ! $this->turnstile->enabled()) {
            return $next($request);
        }

        if ($this->turnstile->verify($request->input(self::TOKEN_FIELD), $request->ip())) {
            return $next($request);
        }

        TurnstileFailed::dispatch($request);

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['captcha' => __('No pudimos confirmar que eres una persona. Completa la verificación de seguridad e inténtalo de nuevo.')]);
    }
}
