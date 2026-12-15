<?php

namespace App\Services;

use App\Enums\ProductStatus;
use App\Models\PlanFeature;
use App\Models\ProductFeature;
use App\Models\ProductModule;
use App\Models\SaasProduct;
use App\Services\Concerns\OrdersItems;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Módulos y funcionalidades de un producto SaaS.
 *
 * Cada operación bloquea el producto: así el orden, las claves y la regla
 * "un producto publicado conserva al menos un módulo activo" se mantienen
 * aunque dos personas lo editen a la vez.
 */
class ProductStructureService
{
    use OrdersItems;

    public function __construct(private AuditLogger $audit) {}

    // ── Módulos ──────────────────────────────────────────────────────

    /**
     * @param  array{name: string, description?: string|null}  $data
     */
    public function addModule(SaasProduct $product, array $data): ProductModule
    {
        return $this->locked($product, function () use ($product, $data) {
            $module = new ProductModule($data);
            $module->key = $this->uniqueKey($product->modules(), $data['name'], 'modulo', 90);
            $module->position = $this->nextPosition($product->modules());
            $product->modules()->save($module);

            $this->audit->record($product, 'module_added', "Módulo agregado: {$module->name}", new: $module->only(['name', 'description']));

            return $module;
        });
    }

    /**
     * @param  array{name: string, description?: string|null}  $data
     */
    public function updateModule(SaasProduct $product, ProductModule $module, array $data): void
    {
        $this->locked($product, fn () => $this->updateItem($product, $module, $data, 'module_updated', "Módulo modificado: {$module->name}"));
    }

    public function setModuleActive(SaasProduct $product, ProductModule $module, bool $active): void
    {
        $this->locked($product, function () use ($product, $module, $active) {
            $module->refresh();

            if ($module->is_active === $active) {
                return;
            }

            if (! $active && $product->status->isPublished()
                && $product->modules()->where('is_active', true)->whereKeyNot($module->id)->doesntExist()) {
                throw ValidationException::withMessages([
                    'record' => 'Un producto publicado necesita al menos un módulo activo. Activa otro antes de desactivar este.',
                ]);
            }

            $module->forceFill(['is_active' => $active])->save();

            $this->audit->record($product, $active ? 'module_enabled' : 'module_disabled', $module->name);
        });
    }

    public function moveModule(SaasProduct $product, ProductModule $module, string $direction): void
    {
        $this->locked($product, function () use ($product, $module, $direction) {
            if ($this->move($product->modules(), $module, $direction)) {
                $this->audit->record($product, 'module_moved', "Orden de módulos: {$module->name} ".($direction === 'subir' ? 'sube' : 'baja'));
            }
        });
    }

    public function removeModule(SaasProduct $product, ProductModule $module): void
    {
        $this->locked($product, function () use ($product, $module) {
            $this->ensureDraft($product);

            $featureIds = $module->features()->pluck('id')->all();
            $features = count($featureIds);
            $this->detachFromPlans($featureIds);
            $module->delete();

            $this->audit->record(
                $product,
                'module_removed',
                "Módulo eliminado: {$module->name}".($features > 0 ? " (con {$features} funcionalidades)" : ''),
                $module->only(['name', 'description']),
            );
        });
    }

    // ── Funcionalidades ──────────────────────────────────────────────

    /**
     * @param  array{name: string, description?: string|null}  $data
     */
    public function addFeature(SaasProduct $product, ProductModule $module, array $data): ProductFeature
    {
        return $this->locked($product, function () use ($product, $module, $data) {
            $feature = new ProductFeature($data);
            $feature->key = $this->uniqueKey($module->features(), $data['name'], 'funcionalidad', 130);
            $feature->position = $this->nextPosition($module->features());
            $module->features()->save($feature);

            $this->audit->record($product, 'feature_added', "{$module->name}: {$feature->name}", new: $feature->only(['name', 'description']));

            return $feature;
        });
    }

    /**
     * @param  array{name: string, description?: string|null}  $data
     */
    public function updateFeature(SaasProduct $product, ProductModule $module, ProductFeature $feature, array $data): void
    {
        $this->locked($product, fn () => $this->updateItem($product, $feature, $data, 'feature_updated', "{$module->name}: {$feature->name}"));
    }

    public function setFeatureActive(SaasProduct $product, ProductModule $module, ProductFeature $feature, bool $active): void
    {
        $this->locked($product, function () use ($product, $module, $feature, $active) {
            $feature->refresh();

            if ($feature->is_active === $active) {
                return;
            }

            $feature->forceFill(['is_active' => $active])->save();

            $this->audit->record($product, $active ? 'feature_enabled' : 'feature_disabled', "{$module->name}: {$feature->name}");
        });
    }

    public function moveFeature(SaasProduct $product, ProductModule $module, ProductFeature $feature, string $direction): void
    {
        $this->locked($product, function () use ($product, $module, $feature, $direction) {
            if ($this->move($module->features(), $feature, $direction)) {
                $this->audit->record($product, 'feature_moved', "{$module->name}: {$feature->name} ".($direction === 'subir' ? 'sube' : 'baja'));
            }
        });
    }

    public function removeFeature(SaasProduct $product, ProductModule $module, ProductFeature $feature): void
    {
        $this->locked($product, function () use ($product, $module, $feature) {
            $this->ensureDraft($product);

            $this->detachFromPlans([$feature->id]);
            $feature->delete();

            $this->audit->record($product, 'feature_removed', "{$module->name}: {$feature->name}", $feature->only(['name', 'description']));
        });
    }

    // ── Apoyo ────────────────────────────────────────────────────────

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function locked(SaasProduct $product, Closure $operation): mixed
    {
        return DB::transaction(function () use ($product, $operation) {
            SaasProduct::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
            $product->refresh();

            return $operation();
        });
    }

    private function ensureDraft(SaasProduct $product): void
    {
        if ($product->status !== ProductStatus::Draft) {
            throw ValidationException::withMessages([
                'record' => 'Solo se puede eliminar mientras el producto está en Borrador. Ahora puedes desactivarlo.',
            ]);
        }
    }

    /**
     * Una funcionalidad que usa un plan no se puede eliminar. Los planes ya
     * eliminados (que siempre fueron borradores) no la retienen.
     *
     * @param  list<int>  $featureIds
     */
    private function detachFromPlans(array $featureIds): void
    {
        $used = PlanFeature::query()->whereIn('feature_id', $featureIds);

        // whereHas ignora los planes eliminados.
        if ((clone $used)->whereHas('plan')->exists()) {
            throw ValidationException::withMessages([
                'record' => 'Forma parte de uno o más planes. Quita la funcionalidad de esos planes antes de eliminarla.',
            ]);
        }

        $used->get()->each->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateItem(SaasProduct $product, ProductModule|ProductFeature $item, array $data, string $event, string $description): void
    {
        $item->fill($data);

        if (! $item->isDirty()) {
            return;
        }

        $changes = array_keys($item->getDirty());
        $old = Arr::only($item->getOriginal(), $changes);
        $item->save();

        $this->audit->record($product, $event, $description, $old, Arr::only($item->getAttributes(), $changes));
    }
}
