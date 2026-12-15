import type { LucideIcon } from 'lucide-react';
import {
    CircleCheck,
    CircleDashed,
    CircleSlash,
    PauseCircle,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ClientStatus } from '@/types';

const STYLES: Record<ClientStatus, { icon: LucideIcon; className: string }> = {
    prospecto: {
        icon: CircleDashed,
        className: 'border-border bg-muted text-muted-foreground',
    },
    activo: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    suspendido: {
        icon: PauseCircle,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    inactivo: {
        icon: CircleSlash,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/**
 * Estado del cliente: icono + texto (el color nunca comunica el estado solo).
 */
export function ClientStatusBadge({
    status,
    label,
    className,
}: {
    status: ClientStatus;
    label: string;
    className?: string;
}) {
    const { icon: Icon, className: tone } = STYLES[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                tone,
                className,
            )}
        >
            <Icon className="size-3.5" />
            {label}
        </span>
    );
}
