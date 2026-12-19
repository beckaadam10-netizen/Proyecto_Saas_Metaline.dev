<?php

namespace App\Services\Security;

use App\Enums\SecurityEventType;
use App\Enums\SecurityLevel;
use App\Models\SecurityEvent;
use Illuminate\Database\Eloquent\Builder;

/**
 * Decide la gravedad de un evento según lo que ocurrió antes. Solo mira
 * hechos registrados: nunca eleva la gravedad por suposición.
 */
class SecurityEventAssessor
{
    /** Ventana en la que se cuentan los intentos fallidos. */
    private const WINDOW_MINUTES = 60;

    private const FAILURES_HIGH = 5;

    private const FAILURES_CRITICAL = 10;

    /** Cuentas distintas probadas desde una misma IP. */
    private const ACCOUNTS_PER_IP = 5;

    private const FAILURES = [SecurityEventType::LoginFailed, SecurityEventType::TwoFactorFailed];

    /**
     * @param  array{user_id: int|null, event: SecurityEventType, email: string|null, ip_address: string|null, user_agent: string|null}  $event
     * @return array{level: SecurityLevel, reason: string|null}
     */
    public function assess(array $event): array
    {
        return match ($event['event']) {
            SecurityEventType::Login => $this->login($event),
            SecurityEventType::LoginFailed => $this->failure($event),
            default => null,
        } ?? ['level' => $event['event']->level(), 'reason' => null];
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{level: SecurityLevel, reason: string}|null
     */
    private function login(array $event): ?array
    {
        if ($event['user_id'] === null) {
            return null;
        }

        $failures = $this->recent(self::FAILURES)->where('user_id', $event['user_id'])->count();

        if ($failures >= self::FAILURES_HIGH) {
            return [
                'level' => $failures >= self::FAILURES_CRITICAL ? SecurityLevel::Critical : SecurityLevel::High,
                'reason' => "Entró después de {$failures} intentos fallidos en la última hora.",
            ];
        }

        $previous = SecurityEvent::query()->where('user_id', $event['user_id'])->where('event', SecurityEventType::Login->value);

        // El primer acceso de una cuenta siempre es desde un lugar nuevo.
        if ($event['ip_address'] !== null && (clone $previous)->exists() && ! (clone $previous)->where('ip_address', $event['ip_address'])->exists()) {
            return ['level' => SecurityLevel::Medium, 'reason' => 'Primera vez que esta cuenta entra desde esa IP.'];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $event
     * @return array{level: SecurityLevel, reason: string}|null
     */
    private function failure(array $event): ?array
    {
        if ($event['ip_address'] !== null) {
            $accounts = $this->recent([SecurityEventType::LoginFailed])->where('ip_address', $event['ip_address'])->whereNotNull('email')
                ->distinct()->pluck('email')->push($event['email'])->filter()->unique()->count();

            if ($accounts >= self::ACCOUNTS_PER_IP) {
                return ['level' => SecurityLevel::High, 'reason' => "Desde esa IP se probaron {$accounts} cuentas distintas en la última hora."];
            }
        }

        if ($event['email'] !== null) {
            // Este todavía no está guardado.
            $failures = $this->recent([SecurityEventType::LoginFailed])->where('email', $event['email'])->count() + 1;

            if ($failures >= self::FAILURES_CRITICAL) {
                return ['level' => SecurityLevel::High, 'reason' => "Van {$failures} intentos fallidos contra esa cuenta en la última hora."];
            }
        }

        return null;
    }

    /**
     * @param  list<SecurityEventType>  $types
     * @return Builder<SecurityEvent>
     */
    private function recent(array $types)
    {
        return SecurityEvent::query()
            ->whereIn('event', array_map(fn (SecurityEventType $type) => $type->value, $types))
            ->where('created_at', '>=', now()->subMinutes(self::WINDOW_MINUTES));
    }
}
