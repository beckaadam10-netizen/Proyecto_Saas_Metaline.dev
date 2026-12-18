<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Server;
use App\Models\User;

/**
 * El inventario técnico es del equipo de infraestructura. El costo de un
 * servidor solo lo ve quien tiene acceso a los costos.
 */
class ServerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView);
    }

    public function view(User $user, Server $server): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function update(User $user, Server $server): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function delete(User $user, Server $server): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage) && $server->canBeDeleted();
    }

    public function viewCosts(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureCosts);
    }
}
