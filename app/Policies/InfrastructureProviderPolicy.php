<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\InfrastructureProvider;
use App\Models\User;

/**
 * El catálogo lo ve quien trabaja con la infraestructura o con sus
 * costos; solo el equipo técnico lo modifica.
 */
class InfrastructureProviderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView)
            || $user->hasPermission(Permission::InfrastructureCosts);
    }

    public function view(User $user, InfrastructureProvider $provider): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function update(User $user, InfrastructureProvider $provider): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function delete(User $user, InfrastructureProvider $provider): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage) && $provider->canBeDeleted();
    }
}
