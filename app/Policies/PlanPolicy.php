<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\User;

/**
 * Autorización de los planes (se valida siempre en Laravel).
 *
 * - Ver: productos.ver (Superadmin, Administrador, Soporte, Facturación).
 * - Crear, editar, precios, funcionalidades, límites y estado:
 *   productos.gestionar (Superadmin y Administrador).
 * - Eliminar: además, solo en Borrador.
 */
class PlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ProductsView);
    }

    public function view(User $user, Plan $plan): bool
    {
        return $user->hasPermission(Permission::ProductsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    public function update(User $user, Plan $plan): bool
    {
        return $user->hasPermission(Permission::ProductsManage);
    }

    public function delete(User $user, Plan $plan): bool
    {
        return $user->hasPermission(Permission::ProductsManage)
            && $plan->status === PlanStatus::Draft;
    }
}
