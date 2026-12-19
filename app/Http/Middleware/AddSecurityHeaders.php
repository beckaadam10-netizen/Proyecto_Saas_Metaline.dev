<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras que el navegador usa para proteger el panel: nadie puede
 * incrustarlo en otra página y solo se ejecutan los scripts propios.
 */
class AddSecurityHeaders
{
    private const TURNSTILE = 'https://challenges.cloudflare.com';

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];

        // Solo en las páginas: los archivos descargados tienen sus propias cabeceras.
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $headers['Content-Security-Policy'] = $this->policy($nonce);
        }

        if (app()->isProduction() && $request->secure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // La agrega PHP, no Laravel: revela la versión exacta que se usa.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $directives = [
            "base-uri 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "form-action 'self'",
        ];

        // Con Vite en desarrollo los scripts vienen de otro puerto que cambia.
        if (! Vite::isRunningHot()) {
            $directives = [
                "default-src 'self'",
                ...$directives,
                "script-src 'self' 'nonce-{$nonce}' ".self::TURNSTILE,
                'frame-src '.self::TURNSTILE,
                // Los gráficos y diálogos escriben estilos en línea.
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "connect-src 'self' ".self::TURNSTILE,
            ];
        }

        return implode('; ', $directives);
    }
}
