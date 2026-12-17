<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\SupportTicket;
use App\Models\User;

/**
 * Autorización de los tickets de soporte.
 */
class SupportTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ProjectsView);
    }

    public function view(User $user, SupportTicket $ticket): bool
    {
        return $user->hasPermission(Permission::ProjectsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::TicketsManage);
    }

    public function update(User $user, SupportTicket $ticket): bool
    {
        return $user->hasPermission(Permission::TicketsManage);
    }
}
