<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\ProductVersionRequest;
use App\Models\ProductVersion;
use App\Models\SaasProduct;
use App\Services\ProductReleaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Versiones de un producto (registro del catálogo, no despliegues).
 */
class ProductVersionController extends Controller
{
    public function __construct(private ProductReleaseService $releases) {}

    public function store(ProductVersionRequest $request, SaasProduct $product): RedirectResponse
    {
        $this->releases->addVersion(
            $product,
            Arr::except($request->validated(), 'is_current'),
            $request->boolean('is_current'),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Versión registrada.']);

        return back();
    }

    public function update(ProductVersionRequest $request, SaasProduct $product, ProductVersion $version): RedirectResponse
    {
        $this->releases->updateVersion($product, $version, Arr::except($request->validated(), 'is_current'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Versión actualizada.']);

        return back();
    }

    public function makeCurrent(SaasProduct $product, ProductVersion $version): RedirectResponse
    {
        Gate::authorize('manageDetails', $product);

        $this->releases->setCurrentVersion($product, $version);

        Inertia::flash('toast', ['type' => 'success', 'message' => "La versión {$version->number} es ahora la actual."]);

        return back();
    }

    public function destroy(SaasProduct $product, ProductVersion $version): RedirectResponse
    {
        Gate::authorize('manageDetails', $product);

        $this->releases->removeVersion($product, $version);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Versión eliminada.']);

        return back();
    }
}
