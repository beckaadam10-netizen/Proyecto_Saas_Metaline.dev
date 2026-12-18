<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Enums\IncidentSeverity;
use App\Models\MonitorAlert;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Alertas abiertas del monitoreo. Son las de hoy, sea cual sea el período.
 */
class InfrastructureMetricsProvider implements DashboardMetricsProvider
{
    public function slots(): array
    {
        return [DashboardSlot::InfrastructureAlert];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        $alerts = MonitorAlert::query()->open()->mostSevere()->get(['id', 'title', 'severity', 'opened_at']);
        $total = $alerts->count();

        return [
            'count' => $total,
            'severity' => in_array($alerts->first()?->severity, [IncidentSeverity::Critical, IncidentSeverity::High], true) ? 'danger' : 'warning',
            'title' => trans_choice('{1} :count alerta de infraestructura|[2,*] :count alertas de infraestructura', $total, ['count' => $total]),
            'description' => $alerts->take(2)->pluck('title')->implode(' · '),
            'href' => route('infrastructure.monitoring.alerts', absolute: false),
        ];
    }
}
