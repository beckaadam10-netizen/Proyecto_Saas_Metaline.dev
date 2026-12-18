<?php

namespace App\Http\Controllers\Infrastructure;

use App\Http\Controllers\Controller;
use App\Models\InfrastructureCost;
use App\Models\Installation;
use App\Models\MonitorAlert;
use App\Services\Infrastructure\CostReport;
use App\Services\Infrastructure\InfrastructureOverview;
use App\Support\MonitoringPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Resumen de Infraestructura Cloud.
 */
class OverviewController extends Controller
{
    public function __invoke(Request $request, InfrastructureOverview $overview, CostReport $costs): Response|RedirectResponse
    {
        // Facturación entra solo por los costos.
        if ($request->user()->cannot('viewAny', Installation::class)) {
            return to_route('infrastructure.costs.index');
        }

        return Inertia::render('infrastructure/overview', [
            'totals' => $overview->totals(),
            'charts' => $overview->charts(),
            'alerts' => MonitorAlert::query()->open()->mostSevere()->with(['subject', 'acknowledger:id,name'])->limit(5)->get()
                ->map(fn (MonitorAlert $alert) => MonitoringPresenter::alert($alert)),
            'canManage' => $request->user()->can('manage', MonitorAlert::class),
            'estimatedMonthly' => $request->user()->can('viewAny', InfrastructureCost::class) ? $costs->for(today()->year)['estimatedMonthly'] : null,
        ]);
    }
}
