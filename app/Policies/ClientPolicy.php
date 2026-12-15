<?php

namespace App\Policies;

use App\Enums\ClientStatus;
use App\Enums\Permission;
use App\Models\Client;
use App\Models\ClientNote;
use App\Models\User;

/**
 * Autorización del módulo de clientes (se valida siempre en Laravel).
 *
 * - Ver: clientes.ver (Superadmin, Administrador, Soporte, Facturación).
 * - Crear / editar / estado / contactos / direcciones / notas: clientes.gestionar.
 * - Eliminar: además, solo prospectos sin servicios contratados.
 */
class ClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ClientsView);
    }

    public function view(User $user, Client $client): bool
    {
        return $user->hasPermission(Permission::ClientsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ClientsManage);
    }

    public function update(User $user, Client $client): bool
    {
        return $user->hasPermission(Permission::ClientsManage);
    }

    public function changeStatus(User $user, Client $client): bool
    {
        return $user->hasPermission(Permission::ClientsManage);
    }

    /**
     * Contactos, direcciones y observaciones.
     */
    public function manageDetails(User $user, Client $client): bool
    {
        return $user->hasPermission(Permission::ClientsManage);
    }

    public function delete(User $user, Client $client): bool
    {
        return $user->hasPermission(Permission::ClientsManage)
            && $client->status === ClientStatus::Prospect
            && ! $client->hasContractedServices();
    }

    /**
     * Una observación la elimina su autor o un superadministrador.
     */
    public function deleteNote(User $user, Client $client, ClientNote $note): bool
    {
        return $user->hasPermission(Permission::ClientsManage)
            && ($note->user_id === $user->id || $user->isSuperAdmin());
    }
}
