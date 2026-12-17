<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\MaintenanceContract;
use App\Models\User;

/**
 * Autorización de los contratos de mantenimiento. Soporte necesita saber si
 * un cliente tiene contrato; los precios dependen de proyectos.importes.
 */
class MaintenanceContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ProjectsView);
    }

    public function view(User $user, MaintenanceContract $contract): bool
    {
        return $user->hasPermission(Permission::ProjectsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::MaintenanceManage);
    }

    public function update(User $user, MaintenanceContract $contract): bool
    {
        return $user->hasPermission(Permission::MaintenanceManage);
    }
}
