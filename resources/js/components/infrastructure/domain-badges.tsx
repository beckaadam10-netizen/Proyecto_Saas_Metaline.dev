import type { LucideIcon } from 'lucide-react';
import {
    Archive,
    CircleCheck,
    CircleSlash,
    PauseCircle,
    Wrench,
} from 'lucide-react';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { DomainStatus, ExpiryState } from '@/types';

const TONES: Record<DomainStatus, { icon: LucideIcon; className: string }> = {
    activo: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    configuracion: {
        icon: Wrench,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    suspendido: {
        icon: PauseCircle,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    transferido: {
        icon: Archive,
        className: 'border-border bg-transparent text-muted-foreground',
    },
    cancelado: {
        icon: CircleSlash,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado de un dominio: icono y texto, nunca solo color. */
export function DomainBadge({
    status,
    label,
}: {
    status: DomainStatus;
    label: string;
}) {
    const { icon: Icon, className } = TONES[status];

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

/** "Vence en 12 días", "Venció hace 3 días"; nada si falta mucho. */
export function expiryText(
    state: ExpiryState,
    days: number | null,
): string | null {
    if (days === null || (state !== 'vencido' && state !== 'por_vencer')) {
        return null;
    }

    if (days === 0) {
        return 'Vence hoy';
    }

    const count = Math.abs(days);
    const unit = count === 1 ? 'día' : 'días';

    return days < 0
        ? `Venció hace ${count} ${unit}`
        : `Vence en ${count} ${unit}`;
}

/** Fecha de vencimiento, con aviso si está cerca o ya pasó. */
export function ExpiryCell({
    date,
    state,
    days,
}: {
    date: string | null;
    state: ExpiryState;
    days: number | null;
}) {
    if (date === null) {
        return <span className="text-muted-foreground">Sin registrar</span>;
    }

    const text = expiryText(state, days);

    return (
        <>
            <time dateTime={date}>{formatDate(date)}</time>
            {text && (
                <span
                    className={cn(
                        'block text-xs font-medium',
                        state === 'vencido'
                            ? 'text-destructive-foreground'
                            : 'text-amber-700 dark:text-amber-300',
                    )}
                >
                    {text}
                </span>
            )}
        </>
    );
}
