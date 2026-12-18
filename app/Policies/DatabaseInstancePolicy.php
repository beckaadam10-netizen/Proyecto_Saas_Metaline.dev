<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\DatabaseInstance;
use App\Models\User;

class DatabaseInstancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView);
    }

    public function view(User $user, DatabaseInstance $database): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function update(User $user, DatabaseInstance $database): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function delete(User $user, DatabaseInstance $database): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage) && $database->canBeDeleted();
    }
}
