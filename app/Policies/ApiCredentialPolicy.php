<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ApiCredential;
use App\Models\User;

class ApiCredentialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::SecurityApiView);
    }

    public function view(User $user, ApiCredential $credential): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::SecurityApiManage);
    }

    /** Rotar o revocar una que todavía sirve. */
    public function control(User $user, ApiCredential $credential): bool
    {
        return $user->hasPermission(Permission::SecurityApiManage) && $credential->isUsable();
    }
}
