import type { LucideIcon } from 'lucide-react';
import { Archive, CircleCheck, PauseCircle } from 'lucide-react';
import { formatCurrency, formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { CostStatus, InfrastructureCost, Money } from '@/types';

const TONES: Record<CostStatus, { icon: LucideIcon; className: string }> = {
    activo: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    pausado: {
        icon: PauseCircle,
        className: 'border-border bg-muted text-muted-foreground',
    },
    finalizado: {
        icon: Archive,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado de un costo: icono y texto, nunca solo color. */
export function CostBadge({
    status,
    label,
}: {
    status: CostStatus;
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

/** Cada moneda por separado: nunca se suman entre sí. */
export function moneyText(items: Money[]): string | null {
    return items.length === 0
        ? null
        : items
              .map((item) => formatCurrency(item.amount, item.currency))
              .join(' · ');
}

/** Próximo vencimiento, con aviso si está cerca o ya pasó. */
export function DueText({
    cost,
}: {
    cost: Pick<InfrastructureCost, 'nextDueOn' | 'dueState'>;
}) {
    if (!cost.nextDueOn) {
        return <span className="text-muted-foreground">Sin fecha</span>;
    }

    return (
        <>
            <time dateTime={cost.nextDueOn}>{formatDate(cost.nextDueOn)}</time>
            {(cost.dueState === 'vencido' ||
                cost.dueState === 'por_vencer') && (
                <span
                    className={cn(
                        'block text-xs font-medium',
                        cost.dueState === 'vencido'
                            ? 'text-destructive-foreground'
                            : 'text-amber-700 dark:text-amber-300',
                    )}
                >
                    {cost.dueState === 'vencido'
                        ? 'Pago pendiente'
                        : 'Vence pronto'}
                </span>
            )}
        </>
    );
}
