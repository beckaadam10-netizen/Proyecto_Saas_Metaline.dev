<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Enums\Permission;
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
                'severity' => $event->tone(),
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
     * Eventos altos o críticos del período que nadie revisó.
     *
     * @return array<string, mixed>
     */
    private function securityAlert(DashboardPeriod $period): array
    {
        $events = SecurityEvent::query()
            ->where('review', SecurityEvent::REVIEW_PENDING)
            ->whereBetween('created_at', [$period->start, $period->end])
            ->selectRaw('event, level, COUNT(*) as total')
            ->groupBy('event', 'level')
            ->get();
        $total = (int) $events->sum('total');

        return [
            'count' => $total,
            'severity' => $events->contains(fn (SecurityEvent $event) => $event->level->needsReview()) ? 'danger' : 'warning',
            'title' => trans_choice('{1} :count evento de seguridad por revisar|[2,*] :count eventos de seguridad por revisar', $total, ['count' => $total]),
            'description' => $events->map(fn (SecurityEvent $event) => "{$event->event->label()}: {$event->getAttribute('total')}")->unique()->take(3)->implode(' · '),
            'href' => route('security.events.index', ['revision' => SecurityEvent::REVIEW_PENDING], false),
        ];
    }
}
