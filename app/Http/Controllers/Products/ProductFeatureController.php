<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\MoveItemRequest;
use App\Http\Requests\Products\ProductFeatureRequest;
use App\Http\Requests\Products\ToggleActiveRequest;
use App\Models\ProductFeature;
use App\Models\ProductModule;
use App\Models\SaasProduct;
use App\Services\ProductStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Funcionalidades de un módulo. No las asigna a planes: eso corresponde al
 * módulo de planes.
 */
class ProductFeatureController extends Controller
{
    public function __construct(private ProductStructureService $structure) {}

    public function store(ProductFeatureRequest $request, SaasProduct $product, ProductModule $module): RedirectResponse
    {
        $this->structure->addFeature($product, $module, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Funcionalidad agregada.']);

        return back();
    }

    public function update(ProductFeatureRequest $request, SaasProduct $product, ProductModule $module, ProductFeature $feature): RedirectResponse
    {
        $this->structure->updateFeature($product, $module, $feature, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Funcionalidad actualizada.']);

        return back();
    }

    public function toggle(ToggleActiveRequest $request, SaasProduct $product, ProductModule $module, ProductFeature $feature): RedirectResponse
    {
        $active = $request->boolean('is_active');
        $this->structure->setFeatureActive($product, $module, $feature, $active);

        Inertia::flash('toast', ['type' => 'success', 'message' => $active ? 'Funcionalidad activada.' : 'Funcionalidad desactivada.']);

        return back();
    }

    public function move(MoveItemRequest $request, SaasProduct $product, ProductModule $module, ProductFeature $feature): RedirectResponse
    {
        $this->structure->moveFeature($product, $module, $feature, $request->validated('direction'));

        return back();
    }

    public function destroy(SaasProduct $product, ProductModule $module, ProductFeature $feature): RedirectResponse
    {
        Gate::authorize('deleteStructure', $product);

        $this->structure->removeFeature($product, $module, $feature);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Funcionalidad eliminada.']);

        return back();
    }
}
