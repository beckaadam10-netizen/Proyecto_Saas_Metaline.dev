<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Models\SaasProduct;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Aporta al dashboard el total de productos SaaS del catálogo.
 */
class ProductMetricsProvider implements DashboardMetricsProvider
{
    public function slots(): array
    {
        return [DashboardSlot::Products];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        return match ($slot) {
            DashboardSlot::Products => ['value' => SaasProduct::query()->count()],
            default => [],
        };
    }
}
