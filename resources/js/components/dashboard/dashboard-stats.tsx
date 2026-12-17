import type { LucideIcon } from 'lucide-react';
import {
    Blocks,
    Boxes,
    Building2,
    CalendarX2,
    Repeat,
    Wallet,
} from 'lucide-react';
import { formatCurrency, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DashboardData, StatSlot } from '@/types';

type StatKey = keyof DashboardData['stats'];

const STATS: {
    key: StatKey;
    label: string;
    icon: LucideIcon;
    format: 'number' | 'currency';
    caption: string;
}[] = [
    {
        key: 'clients',
        label: 'Total de clientes',
        icon: Building2,
        format: 'number',
        caption: 'Clientes y empresas registrados',
    },
    {
        key: 'products',
        label: 'Productos SaaS',
        icon: Boxes,
        format: 'number',
        caption: 'Productos multi-tenant registrados',
    },
    {
        key: 'active_subscriptions',
        label: 'Suscripciones activas',
        icon: Repeat,
        format: 'number',
        caption: 'Vigentes hoy',
    },
    {
        key: 'expired_subscriptions',
        label: 'Suscripciones vencidas',
        icon: CalendarX2,
        format: 'number',
        caption: 'Requieren renovación',
    },
    {
        key: 'standalone_systems',
        label: 'Sistemas independientes',
        icon: Blocks,
        format: 'number',
        caption: 'Sin contar los cancelados',
    },
    {
        key: 'monthly_revenue',
        label: 'Ingresos del mes',
        icon: Wallet,
        format: 'currency',
        caption: 'Pagos confirmados este mes',
    },
];

function StatTile({
    label,
    icon: Icon,
    slot,
    value,
    caption,
}: {
    label: string;
    icon: LucideIcon;
    slot: StatSlot;
    value: string;
    caption: string;
}) {
    return (
        <div
            className="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4"
            title={
                slot.available ? undefined : `Pendiente: módulo ${slot.module}`
            }
        >
            <div className="flex items-start justify-between gap-2">
                <p className="min-h-8 text-xs leading-4 font-medium text-muted-foreground">
                    {label}
                </p>
                <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-accent text-accent-foreground">
                    <Icon className="size-3.5" />
                </span>
            </div>
            <p
                className={cn(
                    'truncate text-2xl font-semibold tracking-tight tabular-nums',
                    !slot.available && 'text-muted-foreground',
                )}
            >
                {value}
            </p>
            <p className="text-[11px] leading-4 text-muted-foreground">
                {slot.available ? caption : 'Módulo pendiente'}
            </p>
        </div>
    );
}

/**
 * Indicadores principales. Solo se muestran los que el rol puede ver
 * (el servidor no envía los demás).
 */
export function DashboardStats({
    stats,
    currency,
}: {
    stats: DashboardData['stats'];
    currency: string;
}) {
    const visible = STATS.filter((stat) => stats[stat.key]);

    if (visible.length === 0) {
        return null;
    }

    return (
        <section
            aria-label="Indicadores principales"
            className="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6"
        >
            {visible.map((stat) => {
                const slot = stats[stat.key] as StatSlot;

                return (
                    <StatTile
                        key={stat.key}
                        label={stat.label}
                        icon={stat.icon}
                        slot={slot}
                        caption={stat.caption}
                        value={
                            stat.format === 'currency'
                                ? formatCurrency(slot.value, currency)
                                : formatNumber(slot.value)
                        }
                    />
                );
            })}
        </section>
    );
}
