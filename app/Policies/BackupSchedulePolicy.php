<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\BackupSchedule;
use App\Models\User;

class BackupSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function update(User $user, BackupSchedule $schedule): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage);
    }

    public function delete(User $user, BackupSchedule $schedule): bool
    {
        return $user->hasPermission(Permission::InfrastructureManage) && $schedule->canBeDeleted();
    }
}
