<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Enums\ProjectStatus;
use App\Models\CustomProject;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Aporta al dashboard el total de sistemas a la medida, sin los cancelados.
 */
class ProjectMetricsProvider implements DashboardMetricsProvider
{
    public function slots(): array
    {
        return [DashboardSlot::StandaloneSystems];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        return ['value' => CustomProject::query()->where('status', '!=', ProjectStatus::Cancelled->value)->count()];
    }
}
