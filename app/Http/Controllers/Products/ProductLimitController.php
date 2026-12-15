<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\MoveItemRequest;
use App\Http\Requests\Products\ProductLimitRequest;
use App\Models\ProductLimit;
use App\Models\SaasProduct;
use App\Services\ProductLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Límites de uso que existen en un producto. La cantidad de cada uno se
 * define en los planes.
 */
class ProductLimitController extends Controller
{
    public function __construct(private ProductLimitService $limits) {}

    public function store(ProductLimitRequest $request, SaasProduct $product): RedirectResponse
    {
        $this->limits->add($product, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Límite agregado.']);

        return back();
    }

    public function update(ProductLimitRequest $request, SaasProduct $product, ProductLimit $limit): RedirectResponse
    {
        $this->limits->update($product, $limit, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Límite actualizado.']);

        return back();
    }

    public function move(MoveItemRequest $request, SaasProduct $product, ProductLimit $limit): RedirectResponse
    {
        $this->limits->reorder($product, $limit, $request->validated('direction'));

        return back();
    }

    public function destroy(SaasProduct $product, ProductLimit $limit): RedirectResponse
    {
        Gate::authorize('manageDetails', $product);

        $this->limits->remove($product, $limit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Límite eliminado.']);

        return back();
    }
}
