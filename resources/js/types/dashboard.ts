import type { PaymentStatus } from './billing';

import type { SubscriptionStatus } from './subscriptions';

/**
 * Datos del dashboard principal (App\Services\Dashboard\DashboardService).
 *
 * Cada sección llega SOLO si el rol del usuario tiene permiso; por eso
 * todas las claves son opcionales. "available" indica si el módulo que
 * alimenta la pieza ya existe (si no, el valor es cero / vacío).
 */

export type DashboardPeriodPreset =
    | '7d'
    | '30d'
    | '90d'
    | '12m'
    | 'personalizado';

export type DashboardPeriod = {
    preset: DashboardPeriodPreset;
    from: string;
    to: string;
    label: string;
    granularity: 'day' | 'month';
};

type Slot = {
    available: boolean;
    /** Módulo que alimenta la pieza (para el estado vacío). */
    module: string;
};

export type StatSlot = Slot & { value: number };

export type SeriesPoint = { key: string; label: string; value: number };

export type SeriesSlot = Slot & { points: SeriesPoint[] };

export type DistributionSegment = {
    key: SubscriptionStatus;
    label: string;
    value: number;
};

export type DistributionSlot = Slot & { segments: DistributionSegment[] };

export type TableSlot<Row> = Slot & { rows: Row[] };

/** Filas que aportarán los módulos comerciales (contrato acordado). */
export type RecentClientRow = {
    id: number;
    name: string;
    contact: string | null;
    createdAt: string;
    createdAgo: string;
    /** Enlace a la ficha del cliente. */
    href?: string;
};

export type UpcomingRenewalRow = {
    id: number;
    client: string;
    product: string;
    endsAt: string;
    daysLeft: number;
    /** Enlace a la suscripción. */
    href?: string;
};

export type RecentPaymentRow = {
    id: number;
    client: string;
    amount: number;
    currency: string;
    status: PaymentStatus;
    statusLabel: string;
    paidAt: string;
    href: string;
};

export type ActivityRow = {
    id: number;
    label: string;
    severity: 'info' | 'warning' | 'danger';
    actor: string;
    ip: string | null;
    device: string | null;
    at: string;
    ago: string;
};

export type DashboardAlert = {
    key:
        | 'expired_subscriptions'
        | 'pending_payments'
        | 'projects'
        | 'infrastructure'
        | 'security';
    count: number;
    severity: 'warning' | 'danger';
    title: string;
    description: string;
    href: string | null;
};

export type DashboardData = {
    period: DashboardPeriod;
    currency: string;
    stats: Partial<{
        clients: StatSlot;
        products: StatSlot;
        active_subscriptions: StatSlot;
        expired_subscriptions: StatSlot;
        standalone_systems: StatSlot;
        monthly_revenue: StatSlot;
    }>;
    charts: Partial<{
        revenue: SeriesSlot;
        new_clients: SeriesSlot;
        subscriptions_by_status: DistributionSlot;
    }>;
    tables: Partial<{
        recent_clients: TableSlot<RecentClientRow>;
        upcoming_renewals: TableSlot<UpcomingRenewalRow>;
        recent_payments: TableSlot<RecentPaymentRow>;
        recent_activity: TableSlot<ActivityRow>;
    }>;
    alerts: DashboardAlert[];
};
