<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Payment;
use App\Models\User;

/**
 * Autorización de los pagos (se valida siempre en Laravel).
 *
 * Quien registra no es necesariamente quien confirma: Facturación registra;
 * Administrador y Superadministrador confirman, anulan y reembolsan.
 * Soporte no ve información financiera.
 */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::BillingView);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->hasPermission(Permission::BillingView);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::BillingManage);
    }

    /** Corregir un pago pendiente o aplicar su saldo a favor. */
    public function update(User $user, Payment $payment): bool
    {
        return $user->hasPermission(Permission::BillingManage);
    }

    /** Confirmar o rechazar. */
    public function confirm(User $user, Payment $payment): bool
    {
        return $user->hasPermission(Permission::PaymentsConfirm);
    }

    /** Anular o reembolsar. */
    public function reverse(User $user, Payment $payment): bool
    {
        return $user->hasPermission(Permission::PaymentsReverse);
    }
}
