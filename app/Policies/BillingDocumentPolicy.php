<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\BillingDocument;
use App\Models\User;

/**
 * Autorización de los documentos comerciales. Facturación los genera y
 * registra; anularlos y cambiar los datos de la empresa lo reservan
 * Administrador y Superadministrador.
 */
class BillingDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::BillingView);
    }

    public function view(User $user, BillingDocument $document): bool
    {
        return $user->hasPermission(Permission::BillingView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::DocumentsManage);
    }

    /** Adjuntar el archivo de una factura. */
    public function update(User $user, BillingDocument $document): bool
    {
        return $user->hasPermission(Permission::DocumentsManage);
    }

    public function void(User $user, BillingDocument $document): bool
    {
        return $user->hasPermission(Permission::DocumentsVoid);
    }

    public function updateIssuer(User $user): bool
    {
        return $user->hasPermission(Permission::DocumentsIssuer);
    }
}
