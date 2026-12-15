<?php

namespace App\Services;

use App\Models\ProductCategory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Categorías del catálogo de productos SaaS.
 */
class ProductCategoryService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ProductCategory
    {
        return DB::transaction(function () use ($data) {
            $category = new ProductCategory($data);
            $category->position = (int) ProductCategory::query()->max('position') + 1;
            $category->is_active ??= true;
            $category->save();

            $this->audit->record($category, 'created', "Categoría creada: {$category->name}", new: $category->only(['name', 'slug', 'description', 'is_active']));

            return $category;
        });
    }

    /**
     * Desactivarla solo evita asignarla a más productos: los que ya la
     * tienen la conservan.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ProductCategory $category, array $data): void
    {
        DB::transaction(function () use ($category, $data) {
            $category->fill($data);

            if (! $category->isDirty()) {
                return;
            }

            $changes = array_keys($category->getDirty());
            $old = Arr::only($category->getOriginal(), $changes);
            $category->save();

            $this->audit->record($category, 'updated', "Categoría modificada: {$category->name}", $old, $category->only($changes));
        });
    }

    public function delete(ProductCategory $category): void
    {
        DB::transaction(function () use ($category) {
            ProductCategory::query()->whereKey($category->id)->lockForUpdate()->firstOrFail();

            // Incluye los productos eliminados, porque son recuperables.
            if ($category->products()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'record' => 'Esta categoría tiene productos (incluidos los eliminados). Puedes desactivarla.',
                ]);
            }

            $category->delete();

            $this->audit->record($category, 'deleted', "Categoría eliminada: {$category->name}", $category->only(['name', 'slug']));
        });
    }
}
