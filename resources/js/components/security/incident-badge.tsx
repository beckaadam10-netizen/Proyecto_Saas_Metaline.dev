import type { LucideIcon } from 'lucide-react';
import {
    Archive,
    CircleAlert,
    CircleCheck,
    Search,
    Wrench,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { IncidentStatus } from '@/types';

const AMBER =
    'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';

const TONES: Record<IncidentStatus, { icon: LucideIcon; className: string }> = {
    abierto: {
        icon: CircleAlert,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    investigacion: { icon: Search, className: AMBER },
    tratamiento: { icon: Wrench, className: AMBER },
    resuelto: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    cerrado: {
        icon: Archive,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado de un incidente: icono y texto, nunca solo color. */
export function IncidentBadge({
    status,
    label,
}: {
    status: IncidentStatus;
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
