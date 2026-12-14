<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Validación de tokens de Cloudflare Turnstile en el servidor.
 *
 * Documentación: https://developers.cloudflare.com/turnstile/get-started/server-side-validation/
 * - Los tokens son de un solo uso, válidos 300 s y de hasta 2048 caracteres.
 * - Falla de forma cerrada: si Cloudflare no responde, el token se rechaza.
 */
class TurnstileVerifier
{
    private const MAX_TOKEN_LENGTH = 2048;

    /**
     * Turnstile está activo. En producción siempre lo está, aunque la
     * variable TURNSTILE_ENABLED diga lo contrario.
     */
    public function enabled(): bool
    {
        return app()->isProduction() || (bool) config('services.turnstile.enabled');
    }

    public function siteKey(): ?string
    {
        return config('services.turnstile.site_key');
    }

    public function verify(mixed $token, ?string $ip = null): bool
    {
        if (! is_string($token) || $token === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return false;
        }

        $secret = config('services.turnstile.secret_key');

        if (! is_string($secret) || $secret === '') {
            Log::error('Turnstile: falta TURNSTILE_SECRET_KEY; se rechazan los accesos protegidos.');

            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout((int) config('services.turnstile.timeout', 5))
                ->post(config('services.turnstile.verify_url'), array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (Throwable $exception) {
            Log::warning('Turnstile: no se pudo contactar a Cloudflare.', ['error' => $exception->getMessage()]);

            return false;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            Log::notice('Turnstile: token rechazado.', ['error-codes' => $response->json('error-codes', [])]);

            return false;
        }

        return true;
    }
}
