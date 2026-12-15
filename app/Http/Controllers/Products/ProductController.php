<?php

namespace App\Http\Controllers\Products;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Products\ChangeProductStatusRequest;
use App\Http\Requests\Products\DestroyProductRequest;
use App\Http\Requests\Products\ProductIndexRequest;
use App\Http\Requests\Products\ProductRequest;
use App\Models\ProductCategory;
use App\Models\SaasProduct;
use App\Services\ProductService;
use App\Support\PlanPresenter;
use App\Support\ProductPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catálogo de productos SaaS: listado, alta, edición, detalle, estado y
 * eliminación. Autoriza SaasProductPolicy; las reglas están en ProductService.
 */
class ProductController extends Controller
{
    public const PER_PAGE = 15;

    public function __construct(private ProductService $products) {}

    public function index(ProductIndexRequest $request): Response
    {
        $filters = $request->filters();

        $products = SaasProduct::query()
            // Eager loading: sin consultas N+1 en el listado.
            ->with(['category:id,name', 'currentVersion:id,product_id,number'])
            ->withCount('modules')
            ->search($filters['q'])
            ->when($filters['categoria'], fn ($query, $category) => $query->where('category_id', $category))
            ->when($filters['estado'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['disponibilidad'], fn ($query, $availability) => $query->where('availability', $availability))
            ->when($filters['orden'] === 'nombre', fn ($query) => $query->orderBy('name'))
            ->when($filters['orden'] === 'codigo', fn ($query) => $query->orderBy('id'))
            ->when($filters['orden'] === 'recientes', fn ($query) => $query->latest('id'))
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (SaasProduct $product) => ProductPresenter::listItem($product));

        $statusCounts = SaasProduct::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('products/index', [
            'products' => $products,
            'filters' => $filters,
            'statusCounts' => collect(ProductStatus::cases())
                ->mapWithKeys(fn (ProductStatus $status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
            'options' => [
                ...ProductPresenter::options(),
                // Para filtrar sirven todas, también las desactivadas.
                'categories' => ProductPresenter::categoryOptions(ProductCategory::query()->orderBy('name')->get(['id', 'name'])),
            ],
            'can' => ['create' => $request->user()->can('create', SaasProduct::class)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', SaasProduct::class);

        return Inertia::render('products/create', ['options' => ProductPresenter::options()]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated(), $request->file('logo'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Producto {$product->code} registrado."]);

        return to_route('products.show', $product);
    }

    public function show(Request $request, SaasProduct $product): Response
    {
        Gate::authorize('view', $product);

        $user = $request->user();

        $product->load([
            'category:id,name', 'creator:id,name', 'currentVersion', 'modules.features', 'limits',
            'versions' => fn ($query) => $query
                ->orderByDesc('is_current')
                // Primero las que están en preparación, luego por fecha.
                ->orderByRaw('CASE WHEN released_at IS NULL THEN 0 ELSE 1 END')
                ->latest('released_at')
                ->latest('id'),
            'domains' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('domain'),
        ])->loadCount('modules');

        $history = $product->auditLogs()
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id')
            ->limit(100)
            ->get();

        return Inertia::render('products/show', [
            'product' => ProductPresenter::detail($product),
            'modules' => $product->modules->map(fn ($module) => ProductPresenter::module($module))->values(),
            'versions' => $product->versions->map(fn ($version) => ProductPresenter::version($version))->values(),
            'domains' => $product->domains->map(fn ($domain) => ProductPresenter::domain($domain))->values(),
            'limits' => $product->limits->map(fn ($limit) => PlanPresenter::limit($limit))->values(),
            'plansCount' => $product->plans()->count(),
            'history' => ProductPresenter::history($history),
            'options' => ProductPresenter::options($product),
            'can' => [
                'update' => $user->can('update', $product),
                'changeStatus' => $user->can('changeStatus', $product),
                'manageDetails' => $user->can('manageDetails', $product),
                'deleteStructure' => $user->can('deleteStructure', $product),
                'delete' => $user->can('delete', $product),
            ],
        ]);
    }

    public function edit(SaasProduct $product): Response
    {
        Gate::authorize('update', $product);

        return Inertia::render('products/edit', [
            'product' => ProductPresenter::form($product),
            'options' => ProductPresenter::options($product),
        ]);
    }

    public function update(ProductRequest $request, SaasProduct $product): RedirectResponse
    {
        $this->products->update(
            $product,
            $request->validated(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Datos del producto actualizados.']);

        return to_route('products.show', $product);
    }

    public function updateStatus(ChangeProductStatusRequest $request, SaasProduct $product): RedirectResponse
    {
        $status = ProductStatus::from($request->validated('status'));

        $this->products->changeStatus($product, $status, $request->validated('reason'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Estado actualizado a {$status->label()}."]);

        return back();
    }

    public function destroy(DestroyProductRequest $request, SaasProduct $product): RedirectResponse
    {
        $this->products->delete($product, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Producto {$product->code} eliminado."]);

        return to_route('products.index');
    }
}
