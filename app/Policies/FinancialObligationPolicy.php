<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\FinancialObligation;
use App\Models\User;

/**
 * Autorización de las cuentas por cobrar. Cancelar una deuda equivale a
 * perdonarla: la reservan quienes pueden anular pagos.
 */
class FinancialObligationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::BillingView);
    }

    public function view(User $user, FinancialObligation $obligation): bool
    {
        return $user->hasPermission(Permission::BillingView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::BillingManage);
    }

    public function update(User $user, FinancialObligation $obligation): bool
    {
        return $user->hasPermission(Permission::BillingManage);
    }

    public function cancel(User $user, FinancialObligation $obligation): bool
    {
        return $user->hasPermission(Permission::PaymentsReverse);
    }
}
