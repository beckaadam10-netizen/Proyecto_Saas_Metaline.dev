<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\CustomProject;
use App\Models\User;

/**
 * Autorización de los sistemas a la medida. Los importes tienen su propio
 * permiso: Soporte ve los proyectos, pero no sus precios.
 */
class CustomProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ProjectsView);
    }

    public function view(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsView);
    }

    public function viewBudget(User $user): bool
    {
        return $user->hasPermission(Permission::ProjectsBudget);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ProjectsCreate);
    }

    /** Editar los datos y cambiar el estado. */
    public function update(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsEdit);
    }

    /** Archivar, desarchivar o eliminar. */
    public function archive(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsArchive);
    }
}
