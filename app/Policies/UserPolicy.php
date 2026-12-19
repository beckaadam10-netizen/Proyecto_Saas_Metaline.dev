<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

/**
 * Autorización sobre las cuentas administrativas. Que el panel no se quede
 * sin superadministradores lo asegura UserAccountService.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::SecurityUsersView) || $actor->hasPermission(Permission::UsersManage);
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->is($target) || $this->viewAny($actor);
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

    /**
     * Desactivar, reactivar o restablecer el acceso: nunca a uno mismo.
     */
    public function control(User $actor, User $target): bool
    {
        return ! $actor->is($target) && $this->update($actor, $target);
    }

    public function revokeSessions(User $actor, User $target): bool
    {
        return $actor->hasPermission(Permission::SecuritySessionsRevoke) && (! $target->isSuperAdmin() || $actor->isSuperAdmin());
    }

    public function delete(User $actor, User $target): bool
    {
        // Nadie elimina su propia cuenta desde la gestión de usuarios.
        return $this->control($actor, $target);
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
