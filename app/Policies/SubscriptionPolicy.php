<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Subscription;
use App\Models\User;

/**
 * Autorización de las suscripciones (se valida siempre en Laravel).
 *
 * - Ver: suscripciones.ver (todos los roles del panel).
 * - Contratar, activar, renovar, cambiar, suspender y cancelar:
 *   suscripciones.gestionar (Superadmin, Administrador y Facturación).
 * - Activar o renovar sin pago: suscripciones.autorizar (Superadmin y
 *   Administrador).
 *
 * No existe "eliminar". Qué operación admite cada estado lo deciden los
 * servicios App\Services\Subscriptions\*.
 */
class SubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::SubscriptionsView);
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $user->hasPermission(Permission::SubscriptionsView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::SubscriptionsManage);
    }

    public function manage(User $user, Subscription $subscription): bool
    {
        return $user->hasPermission(Permission::SubscriptionsManage);
    }

    /** Registrar un período que todavía no se pagó. */
    public function authorizeUnpaid(User $user, Subscription $subscription): bool
    {
        return $user->hasPermission(Permission::SubscriptionsAuthorize);
    }
}
