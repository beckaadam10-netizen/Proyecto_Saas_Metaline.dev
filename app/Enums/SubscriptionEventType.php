<?php

namespace App\Enums;

/**
 * Avisos para las aplicaciones SaaS. Los valores forman parte del contrato
 * de integración (docs/integracion-saas.md): no renombrarlos.
 */
enum SubscriptionEventType: string
{
    case Activated = 'subscription.activated';
    case Renewed = 'subscription.renewed';
    case GraceStarted = 'subscription.grace_started';
    case Expired = 'subscription.expired';
    case Suspended = 'subscription.suspended';
    case Reactivated = 'subscription.reactivated';
    case Cancelled = 'subscription.cancelled';
    case TermsChanged = 'subscription.terms_changed';

    public function label(): string
    {
        return match ($this) {
            self::Activated => 'Activación',
            self::Renewed => 'Renovación',
            self::GraceStarted => 'Inicio de gracia',
            self::Expired => 'Vencimiento',
            self::Suspended => 'Suspensión',
            self::Reactivated => 'Reactivación',
            self::Cancelled => 'Cancelación',
            self::TermsChanged => 'Cambio de condiciones',
        };
    }
}
