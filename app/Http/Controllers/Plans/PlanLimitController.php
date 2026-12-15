<?php

namespace App\Http\Controllers\Plans;

use App\Enums\PlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanLimitsRequest;
use App\Models\Plan;
use App\Models\ProductLimit;
use App\Services\PlanContentService;
use App\Support\PlanPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Editor de las cantidades de cada límite en un plan. Los límites en sí se
 * definen en el producto (ProductLimitController).
 */
class PlanLimitController extends Controller
{
    public function edit(Plan $plan): Response
    {
        Gate::authorize('update', $plan);

        $plan->load(['product.limits', 'planLimits']);

        return Inertia::render('plans/limits', [
            'plan' => [
                ...$plan->only(['id', 'code', 'name']),
                'product' => $plan->product->only(['id', 'name']),
                'isDraft' => $plan->status === PlanStatus::Draft,
            ],
            'limits' => $plan->product->limits->map(fn (ProductLimit $limit) => PlanPresenter::limit($limit))->values(),
            'planLimits' => PlanPresenter::planLimits($plan),
        ]);
    }

    public function update(PlanLimitsRequest $request, Plan $plan, PlanContentService $content): RedirectResponse
    {
        $content->syncLimits($plan, $request->validated('limits') ?? []);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Límites del plan actualizados.']);

        return to_route('plans.show', $plan);
    }
}
