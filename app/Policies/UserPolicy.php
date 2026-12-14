<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

/**
 * Autorización sobre las cuentas administrativas.
 *
 * Se usará en el módulo de gestión de usuarios; las reglas se definen
 * desde ahora para que nunca dependan de lo que muestre el frontend.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::UsersManage);
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->is($target) || $actor->hasPermission(Permission::UsersManage);
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission(Permission::UsersManage);
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->hasPermission(Permission::UsersManage)) {
            return false;
        }

        // Solo un superadministrador puede modificar a otro superadministrador.
        return ! $target->isSuperAdmin() || $actor->isSuperAdmin();
    }

    public function delete(User $actor, User $target): bool
    {
        // Nadie elimina su propia cuenta desde la gestión de usuarios.
        return ! $actor->is($target) && $this->update($actor, $target);
    }

    /**
     * Asignar un rol concreto a una cuenta.
     */
    public function assignRole(User $actor, User $target, Role $role): bool
    {
        // Evita que alguien se quite (o cambie) su propio rol por error.
        if ($actor->is($target) || ! $this->update($actor, $target)) {
            return false;
        }

        // El rol de superadministrador solo lo otorga otro superadministrador.
        return $role !== Role::SuperAdmin || $actor->isSuperAdmin();
    }
}
