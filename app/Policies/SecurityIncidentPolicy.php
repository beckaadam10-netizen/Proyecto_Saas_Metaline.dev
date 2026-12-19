<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\SecurityIncidentStatus;
use App\Models\SecurityIncident;
use App\Models\User;

class SecurityIncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::SecurityIncidentsView);
    }

    public function view(User $user, SecurityIncident $incident): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::SecurityIncidentsManage);
    }

    /** Un incidente cerrado queda como está. */
    public function update(User $user, SecurityIncident $incident): bool
    {
        return $user->hasPermission(Permission::SecurityIncidentsManage) && $incident->status !== SecurityIncidentStatus::Closed;
    }
}
