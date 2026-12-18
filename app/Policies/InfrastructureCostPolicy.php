<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\InfrastructureCost;
use App\Models\User;

/**
 * Administración y Facturación. El equipo de Soporte no ve costos.
 */
class InfrastructureCostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureCosts);
    }

    public function view(User $user, InfrastructureCost $cost): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, InfrastructureCost $cost): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, InfrastructureCost $cost): bool
    {
        return $this->viewAny($user) && $cost->canBeDeleted();
    }
}
