<?php

namespace App\Http\Controllers\Plans;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\PlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\ChangePlanStatusRequest;
use App\Http\Requests\Plans\DestroyPlanRequest;
use App\Http\Requests\Plans\MovePlanRequest;
use App\Http\Requests\Plans\PlanIndexRequest;
use App\Http\Requests\Plans\PlanRequest;
use App\Http\Requests\Plans\PlanVisibilityRequest;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\ProductLimit;
use App\Models\SaasProduct;
use App\Services\PlanService;
use App\Support\PlanPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Planes comerciales: listado, ficha, estado, publicación, orden y
 * eliminación. Autoriza PlanPolicy; las reglas están en PlanService.
 */
class PlanController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private PlanService $plans) {}

    public function index(PlanIndexRequest $request): Response
    {
        $filters = $request->filters();

        $plans = Plan::query()
            ->with(['product:id,name,status,availability', 'currentPrices'])
            ->search($filters['q'])
            ->when($filters['producto'], fn ($query, $product) => $query->where('product_id', $product))
            ->when($filters['estado'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['publicacion'], fn ($query, $visibility) => $query->where('is_public', $visibility === 'publicado'))
            // Agrupados por producto y, dentro de él, en su orden comercial.
            ->orderBy(SaasProduct::query()->withTrashed()->select('name')->whereColumn('saas_products.id', 'plans.product_id'))
            ->orderBy('product_id')
            ->orderBy('position')
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Plan $plan) => PlanPresenter::listItem($plan));

        $statusCounts = Plan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('plans/index', [
            'plans' => $plans,
            'filters' => $filters,
            'statusCounts' => collect(PlanStatus::cases())
                ->mapWithKeys(fn (PlanStatus $status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
            'options' => [
                'statuses' => PlanStatus::options(),
                'products' => PlanPresenter::productOptions(includeRetired: true),
            ],
            'can' => ['create' => $request->user()->can('create', Plan::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Plan::class);

        $products = PlanPresenter::productOptions(includeRetired: false);
        $selected = (string) $request->integer('producto');

        return Inertia::render('plans/create', [
            'options' => [
                'products' => $products,
                'currencies' => Currency::options(),
            ],
            // Producto preseleccionado al llegar desde su ficha o su filtro.
            'selectedProduct' => in_array($selected, array_column($products, 'value'), true) ? $selected : null,
        ]);
    }

    public function store(PlanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $plan = $this->plans->create(
            SaasProduct::findOrFail($data['product_id']),
            $data,
            $data['prices'] ?? [],
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Plan {$plan->code} registrado."]);

        return to_route('plans.show', $plan);
    }

    public function show(Request $request, Plan $plan): Response
    {
        Gate::authorize('view', $plan);

        $plan->load([
            'product.modules.features', 'product.limits', 'currentPrices', 'creator:id,name',
            'planFeatures.values', 'planLimits',
            'prices' => fn ($query) => $query->with('author:id,name')->latest('valid_from')->latest('id'),
        ]);

        $history = $plan->auditLogs()
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id')
            ->limit(100)
            ->get();

        $user = $request->user();

        return Inertia::render('plans/show', [
            'plan' => PlanPresenter::detail($plan),
            'prices' => $plan->prices->map(fn (PlanPrice $price) => PlanPresenter::price($price))->values(),
            'catalog' => PlanPresenter::catalog($plan->product),
            'planFeatures' => PlanPresenter::planFeatures($plan),
            'limits' => $plan->product->limits->map(fn (ProductLimit $limit) => PlanPresenter::limit($limit))->values(),
            'planLimits' => PlanPresenter::planLimits($plan),
            'history' => PlanPresenter::history($history),
            'options' => ['periods' => BillingPeriod::options()],
            'can' => [
                'update' => $user->can('update', $plan),
                'delete' => $user->can('delete', $plan),
            ],
        ]);
    }

    public function edit(Plan $plan): Response
    {
        Gate::authorize('update', $plan);

        return Inertia::render('plans/edit', [
            'plan' => PlanPresenter::form($plan),
            'options' => ['currencies' => Currency::options()],
        ]);
    }

    public function update(PlanRequest $request, Plan $plan): RedirectResponse
    {
        $this->plans->update($plan, $request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Datos del plan actualizados.']);

        return to_route('plans.show', $plan);
    }

    public function updateStatus(ChangePlanStatusRequest $request, Plan $plan): RedirectResponse
    {
        $status = PlanStatus::from($request->validated('status'));

        $this->plans->changeStatus($plan, $status, $request->validated('reason'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Estado actualizado a {$status->label()}."]);

        return back();
    }

    public function updateVisibility(PlanVisibilityRequest $request, Plan $plan): RedirectResponse
    {
        $public = $request->boolean('is_public');

        $this->plans->setPublic($plan, $public, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => $public ? 'Plan publicado.' : 'Plan oculto.']);

        return back();
    }

    public function move(MovePlanRequest $request, Plan $plan): RedirectResponse
    {
        $this->plans->reorder($plan, $request->validated('direction'));

        return back();
    }

    public function destroy(DestroyPlanRequest $request, Plan $plan): RedirectResponse
    {
        $this->plans->delete($plan, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Plan {$plan->code} eliminado."]);

        return to_route('plans.index');
    }
}
