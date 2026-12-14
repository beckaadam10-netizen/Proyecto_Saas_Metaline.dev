<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Enums\Permission;
use App\Enums\SecurityEventType;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;
use App\Support\UserAgentSummary;

/**
 * Aporta al dashboard los datos de la bitácora de seguridad (Paso 2):
 * actividad reciente y alertas de seguridad.
 */
class SecurityMetricsProvider implements DashboardMetricsProvider
{
    private const ACTIVITY_LIMIT = 8;

    /**
     * Eventos que generan una alerta en el dashboard.
     */
    private const ALERT_EVENTS = [
        SecurityEventType::Lockout,
        SecurityEventType::TwoFactorFailed,
        SecurityEventType::RecoveryCodeUsed,
        SecurityEventType::TwoFactorDisabled,
        SecurityEventType::RoleChanged,
    ];

    public function slots(): array
    {
        return [DashboardSlot::RecentActivity, DashboardSlot::SecurityAlert];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        return match ($slot) {
            DashboardSlot::RecentActivity => ['rows' => $this->recentActivity($period, $user)],
            DashboardSlot::SecurityAlert => $this->securityAlert($period),
            default => [],
        };
    }

    /**
     * Quien puede ver la seguridad global ve la actividad de todas las
     * cuentas; el resto, solo la de su propia cuenta.
     *
     * @return list<array<string, mixed>>
     */
    private function recentActivity(DashboardPeriod $period, User $user): array
    {
        $global = $user->hasPermission(Permission::SecurityView);

        return SecurityEvent::query()
            ->with('user:id,name')
            ->when(! $global, fn ($query) => $query->where('user_id', $user->id))
            ->whereBetween('created_at', [$period->start, $period->end])
            ->latest('created_at')
            ->latest('id')
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->map(fn (SecurityEvent $event) => [
                'id' => $event->id,
                'label' => $event->event->label(),
                'severity' => $event->event->severity(),
                'actor' => $event->user?->name ?? $event->email ?? 'Desconocido',
                'ip' => $event->ip_address,
                'device' => $event->user_agent ? UserAgentSummary::from($event->user_agent)['label'] : null,
                'at' => $event->created_at->toIso8601String(),
                'ago' => $event->created_at->diffForHumans(),
            ])
            ->values()
            ->all();
    }

    /**
     * Una sola consulta agrupada por tipo de evento.
     *
     * @return array<string, mixed>
     */
    private function securityAlert(DashboardPeriod $period): array
    {
        $counts = SecurityEvent::query()
            ->selectRaw('event, COUNT(*) as total')
            ->whereIn('event', array_map(fn (SecurityEventType $type) => $type->value, self::ALERT_EVENTS))
            ->whereBetween('created_at', [$period->start, $period->end])
            ->groupBy('event')
            ->pluck('total', 'event');

        $total = (int) $counts->sum();

        $details = $counts
            ->map(fn ($count, $event) => SecurityEventType::from($event)->label().": {$count}")
            ->values()
            ->implode(' · ');

        $hasDanger = $counts->keys()->contains(
            fn ($event) => SecurityEventType::from($event)->severity() === 'danger',
        );

        return [
            'count' => $total,
            'severity' => $hasDanger ? 'danger' : 'warning',
            'title' => trans_choice('{1} :count evento de seguridad importante|[2,*] :count eventos de seguridad importantes', $total, ['count' => $total]),
            'description' => $details,
            'href' => null,
        ];
    }
}
