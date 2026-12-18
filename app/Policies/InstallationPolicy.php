<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Installation;
use App\Models\User;

class InstallationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView);
    }

    public function view(User $user, Installation $installation): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function update(User $user, Installation $installation): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function delete(User $user, Installation $installation): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage) && $installation->canBeDeleted();
    }
}
