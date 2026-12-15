<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\ProductDomainRequest;
use App\Models\ProductDomain;
use App\Models\SaasProduct;
use App\Services\ProductReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Dominios asociados a un producto (solo registro, sin DNS ni certificados).
 */
class ProductDomainController extends Controller
{
    public function __construct(private ProductReleaseService $releases) {}

    public function store(ProductDomainRequest $request, SaasProduct $product): RedirectResponse
    {
        $this->releases->addDomain($product, Arr::except($request->validated(), 'is_primary'), $request->boolean('is_primary'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dominio agregado.']);

        return back();
    }

    public function update(ProductDomainRequest $request, SaasProduct $product, ProductDomain $domain): RedirectResponse
    {
        $this->releases->updateDomain($product, $domain, Arr::except($request->validated(), 'is_primary'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dominio actualizado.']);

        return back();
    }

    public function makePrimary(SaasProduct $product, ProductDomain $domain): RedirectResponse
    {
        Gate::authorize('manageDetails', $product);

        $this->releases->setPrimaryDomain($product, $domain);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$domain->domain} es ahora el dominio principal."]);

        return back();
    }

    public function destroy(SaasProduct $product, ProductDomain $domain): RedirectResponse
    {
        Gate::authorize('manageDetails', $product);

        $this->releases->removeDomain($product, $domain);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dominio eliminado del producto.']);

        return back();
    }
}
