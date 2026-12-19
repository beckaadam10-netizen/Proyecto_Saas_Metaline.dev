<?php

namespace App\Services;

use App\Enums\SecurityEventType;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Security\SecurityEventAssessor;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Escribe en la bitácora de seguridad.
 *
 * Reglas: nunca registrar contraseñas, códigos 2FA, códigos de
 * recuperación ni tokens. Un fallo al registrar no debe impedir el
 * acceso del usuario, pero sí queda en el log de la aplicación.
 */
class SecurityLogger
{
    /**
     * @param  object|null  $user  Usuario autenticable (los eventos de Laravel lo tipan con distintas interfaces).
     * @param  array<string, scalar|null>  $metadata
     */
    public function record(
        SecurityEventType $type,
        ?object $user = null,
        ?string $email = null,
        array $metadata = [],
    ): ?SecurityEvent {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        try {
            $event = [
                'user_id' => $user instanceof User ? $user->getKey() : null,
                'event' => $type,
                'email' => $this->normalizeEmail($email ?? ($user instanceof User ? $user->email : null)),
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
                'metadata' => $metadata === [] ? null : $metadata,
            ];

            return SecurityEvent::create([...$event, ...app(SecurityEventAssessor::class)->assess($event)]);
        } catch (Throwable $exception) {
            Log::error('No se pudo registrar el evento de seguridad.', [
                'event' => $type->value,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function normalizeEmail(?string $email): ?string
    {
        if ($email === null || $email === '') {
            return null;
        }

        return Str::limit(Str::lower(trim($email)), 255, '');
    }
}
