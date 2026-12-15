<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Http\Requests\Products\MoveItemRequest;
use App\Http\Requests\Products\ProductModuleRequest;
use App\Http\Requests\Products\ToggleActiveRequest;
use App\Models\ProductModule;
use App\Models\SaasProduct;
use App\Services\ProductStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Módulos de un producto. Las rutas usan scoped bindings: un módulo solo se
 * resuelve dentro de su propio producto.
 */
class ProductModuleController extends Controller
{
    public function __construct(private ProductStructureService $structure) {}

    public function store(ProductModuleRequest $request, SaasProduct $product): RedirectResponse
    {
        $this->structure->addModule($product, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Módulo agregado.']);

        return back();
    }

    public function update(ProductModuleRequest $request, SaasProduct $product, ProductModule $module): RedirectResponse
    {
        $this->structure->updateModule($product, $module, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Módulo actualizado.']);

        return back();
    }

    public function toggle(ToggleActiveRequest $request, SaasProduct $product, ProductModule $module): RedirectResponse
    {
        $active = $request->boolean('is_active');
        $this->structure->setModuleActive($product, $module, $active);

        Inertia::flash('toast', ['type' => 'success', 'message' => $active ? 'Módulo activado.' : 'Módulo desactivado.']);

        return back();
    }

    public function move(MoveItemRequest $request, SaasProduct $product, ProductModule $module): RedirectResponse
    {
        $this->structure->moveModule($product, $module, $request->validated('direction'));

        return back();
    }

    public function destroy(SaasProduct $product, ProductModule $module): RedirectResponse
    {
        Gate::authorize('deleteStructure', $product);

        $this->structure->removeModule($product, $module);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Módulo eliminado.']);

        return back();
    }
}
