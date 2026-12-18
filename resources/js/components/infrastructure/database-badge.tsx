import type { LucideIcon } from 'lucide-react';
import { Archive, CircleCheck, PauseCircle, Wrench } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { DatabaseStatus } from '@/types';

const TONES: Record<DatabaseStatus, { icon: LucideIcon; className: string }> = {
    activa: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    mantenimiento: {
        icon: Wrench,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    suspendida: {
        icon: PauseCircle,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    retirada: {
        icon: Archive,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado de una base de datos: icono y texto, nunca solo color. */
export function DatabaseBadge({
    status,
    label,
}: {
    status: DatabaseStatus;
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
