<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\ProductStatus;
use App\Models\SaasProduct;
use App\Models\User;

/**
 * Autorización del catálogo de productos SaaS (se valida siempre en Laravel).
 *
 * - Ver: productos.ver (Superadmin, Administrador, Soporte, Facturación).
 * - Crear / editar / estado / módulos / versiones / dominios: productos.gestionar.
 * - Eliminar el producto, sus módulos o funcionalidades: solo en Borrador.
 *   Después se retira o se desactiva, para no romper planes ni suscripciones.
 */
class SaasProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ProductsView);
    }

    public function view(User $user, SaasProduct $product): bool
    {
        return $user->hasPermission(Permission::ProductsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    public function update(User $user, SaasProduct $product): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    public function changeStatus(User $user, SaasProduct $product): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    /**
     * Módulos, funcionalidades, versiones y dominios.
     */
    public function manageDetails(User $user, SaasProduct $product): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    /**
     * Eliminar módulos y funcionalidades.
     */
    public function deleteStructure(User $user, SaasProduct $product): bool
    {
        return $this->delete($user, $product);
    }

    public function delete(User $user, SaasProduct $product): bool
    {
        return $user->hasPermission(Permission::ProductsManage)
            && $product->status === ProductStatus::Draft;
    }
}
