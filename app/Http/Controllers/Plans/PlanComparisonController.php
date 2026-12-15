<?php

namespace App\Http\Controllers\Plans;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\ProductLimit;
use App\Models\SaasProduct;
use App\Support\PlanPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Compara los planes de un mismo producto: precios, límites y
 * funcionalidades. La ruta ya exige can:viewAny,App\Models\Plan.
 */
class PlanComparisonController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $product = SaasProduct::query()
            ->with([
                'modules.features', 'limits',
                'plans' => fn ($query) => $query->with(['currentPrices', 'planFeatures.values', 'planLimits']),
            ])
            ->find($request->integer('producto'));

        return Inertia::render('plans/compare', [
            'products' => PlanPresenter::productOptions(includeRetired: true),
            'comparison' => $product ? [
                'product' => $product->only(['id', 'name']),
                'catalog' => PlanPresenter::catalog($product),
                'limits' => $product->limits->map(fn (ProductLimit $limit) => PlanPresenter::limit($limit))->values(),
                'plans' => $product->plans->map(fn (Plan $plan) => [
                    ...PlanPresenter::listItem($plan->setRelation('product', $product)),
                    'features' => PlanPresenter::planFeatures($plan),
                    'limits' => PlanPresenter::planLimits($plan),
                ])->values(),
            ] : null,
            'can' => ['manage' => $request->user()->can('create', Plan::class)],
        ]);
    }
}
