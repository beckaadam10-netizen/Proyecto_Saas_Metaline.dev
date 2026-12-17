<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\ProjectQuotation;
use App\Models\User;

/**
 * Autorización de las cotizaciones. Son importes: solo las ve quien puede
 * ver los presupuestos. Facturación las prepara y envía; Administrador y
 * Superadministrador registran la respuesta y las convierten en proyecto.
 */
class ProjectQuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ProjectsBudget);
    }

    public function view(User $user, ProjectQuotation $quotation): bool
    {
        return $user->hasPermission(Permission::ProjectsBudget);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::QuotationsManage);
    }

    /** Editar, enviar, revisar y descartar. */
    public function update(User $user, ProjectQuotation $quotation): bool
    {
        return $user->hasPermission(Permission::QuotationsManage);
    }

    /** Aprobar, rechazar y convertir en proyecto. */
    public function decide(User $user, ProjectQuotation $quotation): bool
    {
        return $user->hasPermission(Permission::QuotationsApprove);
    }
}
