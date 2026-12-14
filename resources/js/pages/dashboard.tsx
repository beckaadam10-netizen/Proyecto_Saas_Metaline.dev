import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AlertsPanel } from '@/components/dashboard/alerts-panel';
import { DashboardStats } from '@/components/dashboard/dashboard-stats';
import { NewClientsChart } from '@/components/dashboard/new-clients-chart';
import { PeriodSelector } from '@/components/dashboard/period-selector';
import { RecentActivity } from '@/components/dashboard/recent-activity';
import { RecentClientsTable } from '@/components/dashboard/recent-clients-table';
import { RecentPaymentsTable } from '@/components/dashboard/recent-payments-table';
import { RevenueChart } from '@/components/dashboard/revenue-chart';
import { SubscriptionChart } from '@/components/dashboard/subscription-chart';
import { UpcomingRenewalsTable } from '@/components/dashboard/upcoming-renewals-table';
import { usePermissions } from '@/hooks/use-permissions';
import { dashboard } from '@/routes';
import type { DashboardData } from '@/types';

/**
 * Resumen general: centro de control de Metaline.dev.
 *
 * Laravel solo envía las secciones que el rol puede ver; aquí cada sección
 * se pinta únicamente si llegó.
 */
export default function Dashboard({
    dashboard: data,
}: {
    dashboard: DashboardData;
}) {
    const { auth } = usePage().props;
    const { can } = usePermissions();
    const { stats, charts, tables, alerts, period, currency } = data;

    // Secciones secundarias presentes, en orden de lectura.
    const panels: ReactNode[] = [
        charts.new_clients && (
            <NewClientsChart
                key="new-clients"
                slot={charts.new_clients}
                periodLabel={period.label}
            />
        ),
        charts.subscriptions_by_status && (
            <SubscriptionChart
                key="subscriptions"
                slot={charts.subscriptions_by_status}
            />
        ),
        tables.recent_clients && (
            <RecentClientsTable
                key="recent-clients"
                slot={tables.recent_clients}
            />
        ),
        tables.upcoming_renewals && (
            <UpcomingRenewalsTable
                key="renewals"
                slot={tables.upcoming_renewals}
            />
        ),
        tables.recent_payments && (
            <RecentPaymentsTable
                key="payments"
                slot={tables.recent_payments}
                currency={currency}
            />
        ),
        tables.recent_activity && (
            <RecentActivity
                key="activity"
                slot={tables.recent_activity}
                global={can('seguridad.ver')}
            />
        ),
    ].filter(Boolean);

    return (
        <>
            <Head title="Resumen general" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                {/* A. Encabezado */}
                <header className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {auth.role?.label ?? 'Panel'} · {period.label}
                        </p>
                        <h1 className="mt-1.5 text-2xl font-semibold tracking-tight">
                            Resumen general
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Centro de control de Metaline.dev.
                        </p>
                    </div>
                    <PeriodSelector period={period} />
                </header>

                {/* B. Indicadores */}
                <DashboardStats stats={stats} currency={currency} />

                {/* C + E. Ingresos y alertas */}
                {/* [&>*]:min-w-0 evita que los gráficos ensanchen la cuadrícula en móvil. */}
                <div className="grid gap-6 lg:grid-cols-3 [&>*]:min-w-0">
                    {charts.revenue && (
                        <div className="lg:col-span-2">
                            <RevenueChart
                                slot={charts.revenue}
                                currency={currency}
                                periodLabel={period.label}
                            />
                        </div>
                    )}
                    <div
                        className={charts.revenue ? undefined : 'lg:col-span-3'}
                    >
                        <AlertsPanel alerts={alerts} />
                    </div>
                </div>

                {/* C + D. Gráficos y tablas */}
                {panels.length > 0 && (
                    <div className="grid gap-6 lg:grid-cols-2 [&>*]:min-w-0">
                        {panels}
                    </div>
                )}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Resumen general',
            href: dashboard(),
        },
    ],
};
