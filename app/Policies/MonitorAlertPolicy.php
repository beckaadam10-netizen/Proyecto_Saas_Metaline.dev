<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Monitoreo: ver alertas, atenderlas, revisar ahora y cambiar umbrales.
 */
class MonitorAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView);
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }
}
