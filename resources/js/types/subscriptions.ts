/**
 * Tipos de las suscripciones (App\Support\SubscriptionPresenter).
 */
import type { ObligationStatus } from './billing';

export type SubscriptionStatus =
    | 'pendiente'
    | 'activa'
    | 'gracia'
    | 'vencida'
    | 'suspendida'
    | 'cancelada';

/** Cuenta por cobrar de un período. */
export type SubscriptionCharge = {
    id: number;
    code: string;
    amount: number;
    balance: number;
    currency: string;
    dueOn: string;
    status: ObligationStatus;
    statusLabel: string;
};

export type SubscriptionListItem = {
    id: number;
    code: string;
    client: { id: number; name: string };
    product: { id: number; name: string };
    /** Nombre contratado: no cambia aunque el plan se renombre. */
    plan: { id: number; name: string };
    tenantName: string;
    status: SubscriptionStatus;
    statusLabel: string;
    price: number;
    currency: string;
    billingPeriod: string;
    billingPeriodLabel: string;
    /** Último día cubierto, incluido. */
    periodEndsOn: string | null;
    daysLeft: number | null;
    graceEndsOn: string | null;
};

/** Versión de las condiciones contratadas. */
export type SubscriptionVersion = {
    id: number;
    version: number;
    type: string;
    typeLabel: string;
    status: 'programada' | 'vigente' | 'reemplazada' | 'anulada';
    statusLabel: string;
    planName: string;
    price: number;
    currency: string;
    billingPeriodLabel: string;
    priceReason: string | null;
    reason: string | null;
    effectiveOn: string | null;
    endedOn: string | null;
    limits: { name: string; value: string }[];
    featuresCount: number;
    author: string | null;
    createdAt: string | null;
};

export type SubscriptionDetail = SubscriptionListItem & {
    uuid: string;
    tenantUuid: string;
    contractedOn: string;
    startsOn: string | null;
    periodStartsOn: string | null;
    graceDays: number;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    terms: {
        planName: string;
        listPrice: number;
        priceReason: string | null;
        features: {
            key: string;
            name: string;
            mode: 'incluida' | 'opcional';
            values: { name: string; value: string }[];
        }[];
    };
    scheduled: SubscriptionVersion | null;
    actions: {
        activate: boolean;
        renew: boolean;
        resumes: boolean;
        suspend: boolean;
        reactivate: boolean;
        cancel: boolean;
        change: boolean;
        edit: boolean;
    };
    nextPeriodStartsOn: string | null;
    renewableFrom: string | null;
};

export type SubscriptionLimit = {
    id: number;
    key: string;
    name: string;
    valueType: 'entero' | 'decimal';
    unit: string;
    isUnlimited: boolean;
    value: number | null;
    /** Reducción acordada que espera la comprobación del consumo. */
    pendingValue: number | null;
    pendingSince: string | null;
};

export type SubscriptionRenewal = {
    id: number;
    number: number;
    startsOn: string;
    endsOn: string;
    amount: number;
    currency: string;
    billingPeriodLabel: string;
    backing: 'pagado' | 'autorizado';
    backingLabel: string;
    paidOn: string | null;
    paymentReference: string | null;
    authorizationReason: string | null;
    obligation: SubscriptionCharge | null;
    confirmedBy: string | null;
    createdAt: string | null;
};

export type SubscriptionSyncEvent = {
    id: number;
    uuid: string;
    sequence: number;
    typeLabel: string;
    status: 'pendiente' | 'entregado' | 'fallido';
    statusLabel: string;
    attempts: number;
    lastError: string | null;
    createdAt: string | null;
};

export type SubscriptionFilters = {
    q: string | null;
    cliente: number | null;
    producto: number | null;
    plan: number | null;
    estado: SubscriptionStatus | null;
    vencimiento: 'proximas' | 'atencion' | 'pagadas' | null;
};

/** Plan que se puede contratar ahora. */
export type OfferedPlan = {
    id: number;
    name: string;
    productId: number;
    productName: string;
    currency: string;
    prices: { period: string; label: string; months: number; amount: number }[];
    limits: { name: string; value: string }[];
};
