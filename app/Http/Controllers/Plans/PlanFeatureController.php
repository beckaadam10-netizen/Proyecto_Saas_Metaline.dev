<?php

namespace App\Http\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanFeaturesRequest;
use App\Models\Plan;
use App\Services\PlanContentService;
use App\Support\PlanPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Editor de las funcionalidades de un plan, a partir del catálogo del
 * producto.
 */
class PlanFeatureController extends Controller
{
    public function edit(Plan $plan): Response
    {
        Gate::authorize('update', $plan);

        $plan->load(['product.modules.features', 'planFeatures.values']);

        return Inertia::render('plans/features', [
            'plan' => [...$plan->only(['id', 'code', 'name']), 'product' => $plan->product->only(['id', 'name'])],
            'catalog' => PlanPresenter::catalog($plan->product),
            'planFeatures' => PlanPresenter::planFeatures($plan),
        ]);
    }

    public function update(PlanFeaturesRequest $request, Plan $plan, PlanContentService $content): RedirectResponse
    {
        $content->syncFeatures($plan, $request->validated('features'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Funcionalidades del plan actualizadas.']);

        return to_route('plans.show', $plan);
    }
}
