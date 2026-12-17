<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Models\CustomProject;
use App\Models\MaintenanceContract;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Aporta al dashboard el total de sistemas a la medida, sin los cancelados,
 * y lo que requiere atención en ellos.
 */
class ProjectMetricsProvider implements DashboardMetricsProvider
{
    public function slots(): array
    {
        return [DashboardSlot::StandaloneSystems, DashboardSlot::ProjectsAlert];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        return match ($slot) {
            DashboardSlot::StandaloneSystems => ['value' => CustomProject::query()->where('status', '!=', ProjectStatus::Cancelled->value)->count()],
            DashboardSlot::ProjectsAlert => $this->alert(),
            default => [],
        };
    }

    /**
     * Proyectos atrasados, tickets urgentes y contratos por terminar.
     *
     * @return array<string, mixed>
     */
    private function alert(): array
    {
        $urgent = SupportTicket::query()->open()->where('priority', Priority::Urgent->value)->count();
        $late = CustomProject::query()->whereNull('archived_at')->late()->count();
        $ending = MaintenanceContract::query()->endingSoon()->count();
        $total = $urgent + $late + $ending;

        return [
            'count' => $total,
            'severity' => $urgent + $late > 0 ? 'danger' : 'warning',
            'title' => trans_choice('{1} :count asunto de sistemas a la medida|[2,*] :count asuntos de sistemas a la medida', $total, ['count' => $total]),
            'description' => collect([
                "Tickets urgentes: {$urgent}" => $urgent,
                "Proyectos atrasados: {$late}" => $late,
                "Mantenimientos por terminar: {$ending}" => $ending,
            ])->filter()->keys()->implode(' · '),
            'href' => match (true) {
                $urgent > 0 => route('projects.tickets.index', ['prioridad' => Priority::Urgent->value], false),
                $late > 0 => route('projects.index', ['ver' => 'atrasados'], false),
                default => route('projects.maintenance.index', ['vencen' => 'pronto'], false),
            },
        ];
    }
}
