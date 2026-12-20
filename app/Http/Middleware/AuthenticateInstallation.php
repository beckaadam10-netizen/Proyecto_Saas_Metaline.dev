<?php

namespace App\Http\Middleware;

use App\Enums\ApiAbility;
use App\Enums\InstallationStatus;
use App\Enums\SecurityEventType;
use App\Models\ApiCredential;
use App\Models\ApiRequestNonce;
use App\Services\SecurityLogger;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Identifica a la instalación que llama por la firma de su solicitud.
 *
 * El secreto nunca viaja: la instalación firma método, ruta, fecha, un
 * identificador único y el contenido. Así nadie puede cambiarla ni
 * repetirla. Uso: `installation:estado.informar`.
 *
 * Quien falla siempre recibe la misma respuesta; el motivo queda en Eventos.
 */
class AuthenticateInstallation
{
    /** Diferencia de reloj que se tolera. */
    public const WINDOW_SECONDS = 300;

    private const MAX_BYTES = 16384;

    public function __construct(private SecurityLogger $security) {}

    public function handle(Request $request, Closure $next, string $ability): Response
    {
        if (app()->isProduction() && ! $request->secure()) {
            return $this->reject('La API solo atiende por HTTPS.', 403);
        }

        if (strlen($request->getContent()) > self::MAX_BYTES) {
            return $this->reject('La solicitud es demasiado grande.', 413);
        }

        $keyId = (string) $request->header('X-Metaline-Key');
        $credential = preg_match('/^mtl_[a-z0-9]{24}$/', $keyId) === 1
            ? ApiCredential::query()->with('installation')->where('key_id', $keyId)->first()
            : null;

        if ($credential === null) {
            return $this->fail($request, $keyId, 'La credencial no existe');
        }

        $timestamp = (string) $request->header('X-Metaline-Timestamp');
        $nonce = (string) $request->header('X-Metaline-Nonce');
        $expected = self::sign($credential->secret, $request->method(), $request->getPathInfo(), $timestamp, $nonce, $request->getContent());

        if (! hash_equals($expected, (string) $request->header('X-Metaline-Signature'))) {
            return $this->fail($request, $keyId, 'La firma no coincide', $credential);
        }

        // Desde aquí se sabe que quien llama tiene el secreto.
        $problem = match (true) {
            $credential->revoked_at !== null => 'La credencial está revocada',
            $credential->expires_at->isPast() => 'La credencial está vencida',
            $credential->installation->status === InstallationStatus::Retired => 'La instalación está retirada',
            ! $this->fromAllowedIp($credential, $request) => 'La IP no está autorizada',
            ! ctype_digit($timestamp) || abs(now()->timestamp - (int) $timestamp) > self::WINDOW_SECONDS => 'La fecha de la solicitud está fuera de rango',
            preg_match('/^[A-Za-z0-9_-]{16,64}$/', $nonce) !== 1 => 'El identificador de la solicitud no es válido',
            default => null,
        };

        if ($problem !== null) {
            return $this->fail($request, $keyId, $problem, $credential);
        }

        try {
            ApiRequestNonce::query()->create(['api_credential_id' => $credential->id, 'nonce' => $nonce]);
        } catch (UniqueConstraintViolationException) {
            return $this->fail($request, $keyId, 'Es la misma solicitud otra vez', $credential, SecurityEventType::ApiReplay);
        }

        if (! $credential->allows(ApiAbility::from($ability))) {
            $this->record($request, $keyId, "No tiene permiso para {$ability}", $credential);

            return $this->reject('La credencial no tiene permiso para esto.', 403);
        }

        $credential->forceFill(['last_used_at' => now(), 'last_used_ip' => $request->ip(), 'requests_count' => $credential->requests_count + 1])->save();
        $request->attributes->set('credential', $credential);

        return $next($request);
    }

    public static function sign(string $secret, string $method, string $path, string $timestamp, string $nonce, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [strtoupper($method), $path, $timestamp, $nonce, hash('sha256', $body)]), $secret);
    }

    private function fromAllowedIp(ApiCredential $credential, Request $request): bool
    {
        return empty($credential->allowed_ips) || in_array($request->ip(), $credential->allowed_ips, true);
    }

    private function fail(Request $request, string $keyId, string $reason, ?ApiCredential $credential = null, SecurityEventType $type = SecurityEventType::ApiAuthFailed): JsonResponse
    {
        $this->record($request, $keyId, $reason, $credential, $type);

        return $this->reject('No autorizado.', 401);
    }

    /** Una instalación mal configurada insiste: se anota una vez por minuto. */
    private function record(Request $request, string $keyId, string $reason, ?ApiCredential $credential, SecurityEventType $type = SecurityEventType::ApiAuthFailed): void
    {
        $keyId = Str::limit(preg_replace('/[^A-Za-z0-9_-]/', '', $keyId) ?: 'sin clave', 40, '');

        if (! Cache::add('api-rechazo:'.sha1("{$keyId}|{$request->ip()}|{$reason}"), true, 60)) {
            return;
        }

        $this->security->record($type, metadata: array_filter([
            'credencial' => $keyId,
            'instalacion' => $credential?->installation->code,
            'motivo' => $reason,
        ]));
    }

    private function reject(string $message, int $status): JsonResponse
    {
        return response()->json(['ok' => false, 'mensaje' => $message], $status);
    }
}
