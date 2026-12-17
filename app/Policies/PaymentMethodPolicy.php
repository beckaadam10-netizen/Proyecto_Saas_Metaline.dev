<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\PaymentMethod;
use App\Models\User;

class PaymentMethodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::BillingView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::PaymentMethodsManage);
    }

    public function update(User $user, PaymentMethod $method): bool
    {
        return $user->hasPermission(Permission::PaymentMethodsManage);
    }
}
