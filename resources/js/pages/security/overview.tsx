import type { InertiaLinkProps } from '@inertiajs/react';
import { Head, Link, router } from '@inertiajs/react';
import { CircleAlert, ShieldAlert, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { DashboardCard } from '@/components/dashboard/dashboard-card';
import { FilterDate } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { ShareBars } from '@/components/reports/share-bars';
import { LevelBadge } from '@/components/security/level-badge';
import {
    AccessChart,
    EventsChart,
} from '@/components/security/security-charts';
import { SecurityNav } from '@/components/security/security-nav';
import { Button } from '@/components/ui/button';
import { formatDateTime, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { activity, index } from '@/routes/security';
import { index as events } from '@/routes/security/events';
import { index as incidents } from '@/routes/security/incidents';
import { index as sessions } from '@/routes/security/sessions';
import { index as users } from '@/routes/security/users';
import type { SecurityEventDetail, ShareRow } from '@/types';

type Preset = 'hoy' | '7d' | '30d' | 'personalizado';

type Props = {
    status: {
        level: 'normal' | 'atencion' | 'critico';
        label: string;
        reasons: { text: string; href: string }[];
    };
    totals: {
        activeUsers: number;
        openSessions: number;
        failedAttempts: number;
        pendingIncidents: number;
        criticalAlerts: number;
        lastActivity: { user: string | null; at: string } | null;
    };
    charts: {
        events: { label: string; value: number }[];
        access: { label: string; accepted: number; rejected: number }[];
        levels: ShareRow[];
    };
    recent: SecurityEventDetail[];
    period: { preset: Preset; from: string; to: string; label: string };
};

const PRESETS: { value: Preset; label: string }[] = [
    { value: 'hoy', label: 'Hoy' },
    { value: '7d', label: 'Últimos 7 días' },
    { value: '30d', label: 'Últimos 30 días' },
    { value: 'personalizado', label: 'Personalizado' },
];

const STATUS = {
    normal: {
        icon: ShieldCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    atencion: {
        icon: CircleAlert,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200',
    },
    critico: {
        icon: ShieldAlert,
        className:
            'border-destructive/40 bg-destructive/10 text-destructive-foreground',
    },
} as const;

export default function SecurityOverview({
    status,
    totals,
    charts,
    recent,
    period,
}: Props) {
    const { icon: StatusIcon, className } = STATUS[status.level];

    return (
        <>
            <Head title="Seguridad" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Control"
                    title="Seguridad"
                    description="Estado de los accesos y de la protección de Metaline.dev."
                />
                <SecurityNav />

                <section
                    aria-label="Estado general"
                    className={cn('rounded-xl border px-5 py-4', className)}
                >
                    <p className="flex items-center gap-2 font-semibold">
                        <StatusIcon className="size-5 shrink-0" />
                        {status.label}
                    </p>
                    {status.reasons.length > 0 ? (
                        <ul className="mt-2 flex flex-wrap gap-x-5 gap-y-1 pl-7 text-sm">
                            {status.reasons.map((reason) => (
                                <li key={reason.text}>
                                    <Link
                                        href={reason.href}
                                        className="underline underline-offset-2"
                                    >
                                        {reason.text}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="mt-1 pl-7 text-sm">
                            No hay eventos altos por revisar ni incidentes
                            abiertos.
                        </p>
                    )}
                </section>

                <section
                    aria-label="Indicadores"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
                >
                    <Stat
                        label="Cuentas administrativas activas"
                        value={formatNumber(totals.activeUsers)}
                        href={users()}
                    />
                    <Stat
                        label="Sesiones abiertas"
                        value={formatNumber(totals.openSessions)}
                        href={sessions()}
                    />
                    <Stat
                        label="Intentos de acceso fallidos"
                        value={formatNumber(totals.failedAttempts)}
                        hint={period.label}
                        href={events({ query: { tipo: 'login_failed' } })}
                    />
                    <Stat
                        label="Incidentes sin resolver"
                        value={formatNumber(totals.pendingIncidents)}
                        href={incidents()}
                    />
                    <Stat
                        label="Alertas críticas sin revisar"
                        value={formatNumber(totals.criticalAlerts)}
                        href={events({
                            query: {
                                gravedad: 'critico',
                                revision: 'pendiente',
                            },
                        })}
                    />
                    <Stat
                        label="Última operación administrativa"
                        value={
                            totals.lastActivity
                                ? formatDateTime(totals.lastActivity.at)
                                : 'Ninguna'
                        }
                        hint={totals.lastActivity?.user ?? undefined}
                        href={activity()}
                        small
                    />
                </section>

                <PeriodFilter
                    key={`${period.preset}-${period.from}-${period.to}`}
                    period={period}
                />

                <div className="grid gap-4 xl:grid-cols-2">
                    <EventsChart
                        points={charts.events}
                        periodLabel={period.label}
                    />
                    <AccessChart
                        points={charts.access}
                        periodLabel={period.label}
                    />
                    <ShareBars
                        title="Eventos por gravedad"
                        description={period.label}
                        rows={
                            charts.levels.some((row) => row.value > 0)
                                ? charts.levels
                                : []
                        }
                        format={formatNumber}
                        empty="No hay eventos en este período."
                    />
                    <DashboardCard
                        title="Eventos recientes"
                        description="Los últimos registrados"
                        action={
                            <Link
                                href={events()}
                                className="text-sm underline underline-offset-2"
                            >
                                Ver todos
                            </Link>
                        }
                        contentClassName="p-0"
                    >
                        {recent.length === 0 ? (
                            <p className="p-5 text-sm text-muted-foreground">
                                Aún no hay eventos.
                            </p>
                        ) : (
                            <ul className="divide-y divide-border">
                                {recent.map((item) => (
                                    <li
                                        key={item.id}
                                        className="flex items-start justify-between gap-3 px-5 py-3 text-sm"
                                    >
                                        <div className="min-w-0">
                                            <p className="font-medium">
                                                {item.label}
                                            </p>
                                            <p className="mt-0.5 text-xs break-all text-muted-foreground">
                                                {[
                                                    item.user ?? item.email,
                                                    item.ip,
                                                    formatDateTime(item.at),
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </p>
                                        </div>
                                        <LevelBadge
                                            level={item.level}
                                            label={item.levelLabel}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </DashboardCard>
                </div>
            </div>
        </>
    );
}

/** Solo afecta a los gráficos y a los intentos fallidos. */
function PeriodFilter({ period }: { period: Props['period'] }) {
    const [custom, setCustom] = useState(period.preset === 'personalizado');
    const [from, setFrom] = useState<string | null>(period.from);
    const [to, setTo] = useState<string | null>(period.to);
    const invalid = !from || !to || from > to;

    const visit = (query: Record<string, string>) =>
        router.get(
            index.url({ query }),
            {},
            { preserveScroll: true, replace: true },
        );

    return (
        <div className="flex flex-wrap items-center gap-3">
            <div
                className="flex flex-wrap gap-1"
                role="group"
                aria-label="Período"
            >
                {PRESETS.map((item) => {
                    const active =
                        item.value === 'personalizado'
                            ? custom
                            : !custom && period.preset === item.value;

                    return (
                        <Button
                            key={item.value}
                            size="sm"
                            variant={active ? 'default' : 'outline'}
                            aria-pressed={active}
                            onClick={() => {
                                if (item.value === 'personalizado') {
                                    setCustom(true);
                                } else {
                                    visit({ periodo: item.value });
                                }
                            }}
                        >
                            {item.label}
                        </Button>
                    );
                })}
            </div>
            {custom && (
                <>
                    <FilterDate label="Desde" value={from} onChange={setFrom} />
                    <FilterDate label="Hasta" value={to} onChange={setTo} />
                    <Button
                        size="sm"
                        disabled={invalid}
                        onClick={() =>
                            from &&
                            to &&
                            visit({
                                periodo: 'personalizado',
                                desde: from,
                                hasta: to,
                            })
                        }
                    >
                        Aplicar
                    </Button>
                </>
            )}
        </div>
    );
}

function Stat({
    label,
    value,
    hint,
    href,
    small = false,
}: {
    label: string;
    value: string;
    hint?: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Para textos largos, como una fecha. */
    small?: boolean;
}) {
    return (
        <Link
            href={href}
            className="rounded-xl border border-border bg-card px-5 py-4 transition-colors hover:bg-muted/40"
        >
            <span className="block text-xs text-muted-foreground">{label}</span>
            <span
                className={cn(
                    'mt-1 block font-semibold tracking-tight',
                    small ? 'text-lg' : 'text-2xl',
                )}
            >
                {value}
            </span>
            {hint && (
                <span className="mt-1 block text-xs text-muted-foreground">
                    {hint}
                </span>
            )}
        </Link>
    );
}

SecurityOverview.layout = {
    breadcrumbs: [{ title: 'Seguridad', href: index() }],
};
