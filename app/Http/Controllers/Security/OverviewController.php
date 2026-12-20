<?php

namespace App\Http\Controllers\Security;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Services\Dashboard\DashboardPeriod;
use App\Services\Security\SecurityOverview;
use App\Support\SecurityPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard de seguridad.
 */
class OverviewController extends Controller
{
    public function __invoke(Request $request, SecurityOverview $overview): Response
    {
        Gate::authorize(Permission::SecurityView->value);

        // Un filtro inválido se ignora: se vuelve a los últimos 7 días.
        $valid = Validator::make($request->query(), [
            'periodo' => ['nullable', Rule::in(['hoy', '7d', '30d', 'personalizado'])],
            'desde' => ['nullable', 'required_if:periodo,personalizado', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.today()->subYears(2)->toDateString()],
            'hasta' => ['nullable', 'required_if:periodo,personalizado', 'date_format:Y-m-d', 'after_or_equal:desde', 'before_or_equal:today'],
        ])->passes();
        $preset = $valid ? ($request->query('periodo') ?? '7d') : '7d';

        $period = match ($preset) {
            'hoy' => DashboardPeriod::custom(CarbonImmutable::today(), CarbonImmutable::today()),
            'personalizado' => DashboardPeriod::custom(CarbonImmutable::parse($request->query('desde')), CarbonImmutable::parse($request->query('hasta'))),
            default => DashboardPeriod::preset($preset),
        };

        return Inertia::render('security/overview', [
            'status' => $overview->status(),
            'totals' => $overview->totals($period),
            'charts' => $overview->charts($period),
            'recent' => SecurityEvent::query()->with(['user:id,name', 'reviewer:id,name', 'incident:id,code'])->latest('created_at')->latest('id')->limit(8)->get()
                ->map(fn (SecurityEvent $event) => SecurityPresenter::eventDetail($event)),
            'period' => ['preset' => $preset, 'from' => $period->start->toDateString(), 'to' => $period->end->toDateString(), 'label' => $preset === 'hoy' ? 'Hoy' : $period->label()],
        ]);
    }
}
