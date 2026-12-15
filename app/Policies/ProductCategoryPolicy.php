<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ProductCategory;
use App\Models\User;

/**
 * Categorías del catálogo: las ve quien ve productos y las gestiona quien
 * los gestiona. Que no se elimine una categoría en uso lo garantiza
 * ProductCategoryService (y la clave foránea).
 */
class ProductCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ProductsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    public function update(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    public function delete(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }
}
