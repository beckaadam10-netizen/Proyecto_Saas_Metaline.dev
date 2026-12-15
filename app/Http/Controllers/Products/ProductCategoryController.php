<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\ProductCategoryRequest;
use App\Models\ProductCategory;
use App\Services\ProductCategoryService;
use App\Support\ProductPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Categorías del catálogo de productos SaaS.
 */
class ProductCategoryController extends Controller
{
    public function __construct(private ProductCategoryService $categories) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ProductCategory::class);

        return Inertia::render('products/categories', [
            'categories' => ProductCategory::query()
                ->withCount('products')
                ->orderBy('name')
                ->get()
                ->map(fn (ProductCategory $category) => ProductPresenter::category($category)),
            'can' => ['manage' => $request->user()->can('create', ProductCategory::class)],
        ]);
    }

    public function store(ProductCategoryRequest $request): RedirectResponse
    {
        $this->categories->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría creada.']);

        return back();
    }

    public function update(ProductCategoryRequest $request, ProductCategory $category): RedirectResponse
    {
        $this->categories->update($category, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría actualizada.']);

        return back();
    }

    public function destroy(ProductCategory $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $this->categories->delete($category);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría eliminada.']);

        return back();
    }
}
