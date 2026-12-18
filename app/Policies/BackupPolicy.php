<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\RestoreKind;
use App\Models\Backup;
use App\Models\User;

class BackupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView);
    }

    public function view(User $user, Backup $backup): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function update(User $user, Backup $backup): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    /** Una prueba la hace el equipo técnico; una real la autoriza un administrador. */
    public function restore(User $user, Backup $backup, RestoreKind $kind): bool
    {
        return $user->hasPermission($kind === RestoreKind::Real ? Permission::InfrastructureRestore : Permission::InfrastructureManage);
    }

    public function delete(User $user, Backup $backup): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage) && $backup->canBeDeleted();
    }
}
