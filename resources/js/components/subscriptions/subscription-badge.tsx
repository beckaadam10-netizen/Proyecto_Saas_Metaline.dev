import type { LucideIcon } from 'lucide-react';
import {
    CircleCheck,
    CircleDashed,
    CircleSlash,
    Clock,
    OctagonAlert,
    PauseCircle,
} from 'lucide-react';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { SubscriptionListItem, SubscriptionStatus } from '@/types';

const AMBER =
    'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';

const STATUS: Record<
    SubscriptionStatus,
    { icon: LucideIcon; className: string }
> = {
    pendiente: {
        icon: CircleDashed,
        className: 'border-border bg-muted text-muted-foreground',
    },
    activa: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    gracia: { icon: Clock, className: AMBER },
    vencida: {
        icon: OctagonAlert,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    suspendida: { icon: PauseCircle, className: AMBER },
    cancelada: {
        icon: CircleSlash,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado de la suscripción: icono + texto, nunca solo color. */
export function SubscriptionBadge({
    status,
    label,
}: {
    status: SubscriptionStatus;
    label: string;
}) {
    const { icon: Icon, className } = STATUS[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                className,
            )}
        >
            <Icon className="size-3.5" />
            {label}
        </span>
    );
}

/** Vencimiento en palabras: "en 5 días", "hoy", "hace 3 días". */
export function daysText(days: number): string {
    if (days === 0) {
        return 'hoy';
    }

    const amount = Math.abs(days) === 1 ? '1 día' : `${Math.abs(days)} días`;

    return days > 0 ? `en ${amount}` : `hace ${amount}`;
}

export function ExpiryCell({ item }: { item: SubscriptionListItem }) {
    if (!item.periodEndsOn || item.daysLeft === null) {
        return <span className="text-muted-foreground">—</span>;
    }

    // En una cancelada la cuenta de días no aporta nada.
    const note =
        item.status === 'gracia' && item.graceEndsOn
            ? `Gracia hasta el ${formatDate(item.graceEndsOn)}`
            : item.status === 'cancelada'
              ? null
              : daysText(item.daysLeft);

    return (
        <>
            <time dateTime={item.periodEndsOn} className="block">
                {formatDate(item.periodEndsOn)}
            </time>
            {note && (
                <span className="block text-xs text-muted-foreground">
                    {note}
                </span>
            )}
        </>
    );
}
