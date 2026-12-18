import type { InertiaLinkProps } from '@inertiajs/react';
import { Head, Link } from '@inertiajs/react';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import { moneyText } from '@/components/infrastructure/cost-badges';
import { InfrastructureNav } from '@/components/infrastructure/infrastructure-nav';
import { InstallationsChart } from '@/components/infrastructure/installations-chart';
import { AlertList } from '@/components/infrastructure/monitoring';
import { PageHeader } from '@/components/records/page-header';
import { ShareBars } from '@/components/reports/share-bars';
import { formatMegabytes, formatNumber } from '@/lib/format';
import { index } from '@/routes/infrastructure';
import { index as backups } from '@/routes/infrastructure/backups';
import { index as costs } from '@/routes/infrastructure/costs';
import { index as databases } from '@/routes/infrastructure/databases';
import { index as domains } from '@/routes/infrastructure/domains';
import { index as installations } from '@/routes/infrastructure/installations';
import { alerts as alertsRoute } from '@/routes/infrastructure/monitoring';
import { index as servers } from '@/routes/infrastructure/servers';
import type { Money, MonitorAlert, ShareRow } from '@/types';

type Props = {
    totals: {
        servers: { total: number; active: number; inactive: number };
        installations: { total: number; active: number };
        products: number;
        systems: number;
        domains: { total: number; attention: number };
        databases: { total: number; sizeMb: number; measured: number };
        backups: { completed: number; attention: number };
        alerts: number;
    };
    charts: {
        byServer: ShareRow[];
        byProvider: ShareRow[];
        byStatus: ShareRow[];
        storage: ShareRow[];
        databases: ShareRow[];
        evolution: { label: string; value: number }[];
    };
    alerts: MonitorAlert[];
    canManage: boolean;
    /** null si el usuario no ve costos. */
    estimatedMonthly: Money[] | null;
};

const count = (value: number, one: string, many: string) =>
    `${formatNumber(value)} ${value === 1 ? one : many}`;

export default function InfrastructureOverview({
    totals,
    charts,
    alerts,
    canManage,
    estimatedMonthly,
}: Props) {
    return (
        <>
            <Head title="Infraestructura cloud" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Infraestructura cloud"
                    description="Resumen de lo registrado en servidores, instalaciones, dominios, bases de datos y respaldos."
                />
                <InfrastructureNav />

                <section
                    aria-label="Totales"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <Stat
                        label="Servidores"
                        value={formatNumber(totals.servers.total)}
                        hint={`${count(totals.servers.active, 'activo', 'activos')} · ${count(totals.servers.inactive, 'no activo', 'no activos')}`}
                        href={servers()}
                    />
                    <Stat
                        label="Instalaciones"
                        value={formatNumber(totals.installations.total)}
                        hint={count(
                            totals.installations.active,
                            'activa',
                            'activas',
                        )}
                        href={installations()}
                    />
                    <Stat
                        label="Productos SaaS alojados"
                        value={formatNumber(totals.products)}
                        hint="Con al menos una instalación"
                        href={installations({ query: { tipo: 'saas' } })}
                    />
                    <Stat
                        label="Sistemas a la medida alojados"
                        value={formatNumber(totals.systems)}
                        hint="Con al menos una instalación"
                        href={installations({ query: { tipo: 'a_medida' } })}
                    />
                    <Stat
                        label="Dominios"
                        value={formatNumber(totals.domains.total)}
                        hint={
                            totals.domains.attention > 0
                                ? `${count(totals.domains.attention, 'vencido o por vencer', 'vencidos o por vencer')}`
                                : 'Ninguno por vencer'
                        }
                        warn={totals.domains.attention > 0}
                        href={domains()}
                    />
                    <Stat
                        label="Bases de datos"
                        value={formatNumber(totals.databases.total)}
                        hint={
                            totals.databases.measured > 0
                                ? `${formatMegabytes(totals.databases.sizeMb)} en ${count(totals.databases.measured, 'medida', 'medidas')}`
                                : 'Sin mediciones de tamaño'
                        }
                        href={databases()}
                    />
                    <Stat
                        label="Respaldos completados"
                        value={formatNumber(totals.backups.completed)}
                        hint={
                            totals.backups.attention > 0
                                ? `Últimos 30 días · ${count(totals.backups.attention, 'pendiente de revisar', 'pendientes de revisar')}`
                                : 'Últimos 30 días'
                        }
                        warn={totals.backups.attention > 0}
                        href={backups()}
                    />
                    {estimatedMonthly ? (
                        <Stat
                            label="Costo estimado al mes"
                            value={moneyText(estimatedMonthly) ?? 'Sin costos'}
                            hint="Costos activos, sin pagos únicos"
                            href={costs()}
                        />
                    ) : (
                        <Stat
                            label="Alertas abiertas"
                            value={formatNumber(totals.alerts)}
                            warn={totals.alerts > 0}
                            href={alertsRoute()}
                        />
                    )}
                </section>

                <section className="space-y-3">
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="font-semibold">
                            Alertas abiertas ({formatNumber(totals.alerts)})
                        </h2>
                        <Link
                            href={alertsRoute()}
                            className="text-sm underline underline-offset-2"
                        >
                            Ver todas
                        </Link>
                    </div>
                    {alerts.length === 0 ? (
                        <p className="rounded-xl border border-border bg-card px-5 py-4 text-sm text-muted-foreground">
                            No hay alertas abiertas.
                        </p>
                    ) : (
                        <AlertList items={alerts} canManage={canManage} />
                    )}
                </section>

                <div className="grid gap-4 xl:grid-cols-2">
                    <InstallationsChart points={charts.evolution} />
                    <ShareBars
                        title="Estado de las instalaciones"
                        description="Sin contar las retiradas"
                        rows={charts.byStatus}
                        format={formatNumber}
                        empty="Aún no hay instalaciones."
                    />
                    <ShareBars
                        title="Instalaciones por servidor"
                        description="Sin contar las retiradas"
                        rows={charts.byServer}
                        format={formatNumber}
                        empty="Aún no hay instalaciones."
                    />
                    <ShareBars
                        title="Instalaciones por proveedor"
                        description="Según el proveedor de su servidor"
                        rows={charts.byProvider}
                        format={formatNumber}
                        empty="Aún no hay instalaciones."
                    />
                    <ShareBars
                        title="Almacenamiento contratado"
                        description="Disco de cada servidor, no el que está en uso"
                        rows={charts.storage}
                        format={(value) => `${formatNumber(value)} GB`}
                        empty="Ningún servidor tiene su almacenamiento registrado."
                    />
                    <ShareBars
                        title="Bases de datos más grandes"
                        description="Última medición anotada de cada una"
                        rows={charts.databases}
                        format={formatMegabytes}
                        showTotal={false}
                        empty="Aún no hay mediciones de tamaño."
                    />
                </div>

                <DashboardCard
                    title="Uso de CPU, memoria y disco"
                    description="No disponible"
                >
                    <p className="text-sm text-muted-foreground">
                        Todavía no hay una integración que mida los servidores,
                        así que no se muestra ninguna cifra.
                    </p>
                </DashboardCard>
            </div>
        </>
    );
}

/** Un total que lleva a su módulo. */
function Stat({
    label,
    value,
    hint,
    warn = false,
    href,
}: {
    label: string;
    value: string;
    hint?: string;
    /** Hay algo que revisar: lo dice el texto, el color lo refuerza. */
    warn?: boolean;
    href: NonNullable<InertiaLinkProps['href']>;
}) {
    return (
        <Link
            href={href}
            className="rounded-xl border border-border bg-card px-5 py-4 transition-colors hover:bg-muted/40"
        >
            <span className="block text-xs text-muted-foreground">{label}</span>
            <span className="mt-1 block text-2xl font-semibold tracking-tight">
                {value}
            </span>
            {hint && (
                <span
                    className={
                        warn
                            ? 'mt-1 block text-xs font-medium text-amber-700 dark:text-amber-300'
                            : 'mt-1 block text-xs text-muted-foreground'
                    }
                >
                    {hint}
                </span>
            )}
        </Link>
    );
}

InfrastructureOverview.layout = {
    breadcrumbs: [{ title: 'Infraestructura cloud', href: index() }],
};
