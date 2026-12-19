<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Datos del módulo de Seguridad que recibe React. Nunca incluye
 * contraseñas, secretos del 2FA ni identificadores de sesión.
 */
final class SecurityPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function user(User $user): array
    {
        $lastLogin = $user->getAttribute('last_login_at');
        $status = match (true) {
            $user->isDeactivated() => ['desactivada', 'Desactivada'],
            $user->two_factor_confirmed_at === null => ['pendiente', 'Sin completar'],
            default => ['activa', 'Activa'],
        };

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role?->value,
            'roleLabel' => $user->role?->label() ?? 'Sin rol',
            'status' => $status[0],
            'statusLabel' => $status[1],
            'lastLoginAt' => $lastLogin ? CarbonImmutable::parse($lastLogin)->toIso8601String() : null,
            'createdAt' => $user->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function event(SecurityEvent $event): array
    {
        return [
            'id' => $event->id,
            'label' => $event->event->label(),
            'severity' => $event->event->severity(),
            'ip' => $event->ip_address,
            'device' => $event->user_agent ? UserAgentSummary::from($event->user_agent)['label'] : null,
            'at' => $event->created_at->toIso8601String(),
            'ago' => $event->created_at->diffForHumans(),
        ];
    }

    /**
     * Cambios hechos sobre una cuenta.
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function userHistory(Collection $logs): array
    {
        $labels = ['name' => 'Nombre', 'email' => 'Correo', 'role' => 'Rol'];
        $display = fn (string $field, mixed $value) => $field === 'role' ? (Role::tryFrom((string) $value)?->label() ?? $value) : $value;

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, $labels, $display))->values()->all();
    }
}
