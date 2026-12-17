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

    public function manageRequirements(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsRequirements);
    }

    /** Etapas y tareas. */
    public function manageTasks(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsTasks);
    }

    public function manageDeliverables(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsDeliverables);
    }

    public function manageDeployments(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsDeployments);
    }

    /** Ver el plan de cobros: exige ver importes y también los pagos. */
    public function viewCharges(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsBudget) && $user->hasPermission(Permission::BillingView);
    }

    public function manageCharges(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsCharge) && $this->viewCharges($user, $project);
    }

    /** Archivar, desarchivar o eliminar. */
    public function archive(User $user, CustomProject $project): bool
    {
        return $user->hasPermission(Permission::ProjectsArchive);
    }
}
