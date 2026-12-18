<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Domain;
use App\Models\User;

class DomainPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView);
    }

    public function view(User $user, Domain $domain): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function update(User $user, Domain $domain): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function delete(User $user, Domain $domain): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage) && $domain->canBeDeleted();
    }
}
