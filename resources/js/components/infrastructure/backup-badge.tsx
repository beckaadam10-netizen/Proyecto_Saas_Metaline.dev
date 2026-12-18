import type { LucideIcon } from 'lucide-react';
import {
    CalendarClock,
    CircleCheck,
    CircleSlash,
    LoaderCircle,
    OctagonAlert,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { BackupStatus } from '@/types';

const TONES: Record<BackupStatus, { icon: LucideIcon; className: string }> = {
    programado: {
        icon: CalendarClock,
        className: 'border-border bg-muted text-foreground',
    },
    en_ejecucion: {
        icon: LoaderCircle,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    completado: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    fallido: {
        icon: OctagonAlert,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    cancelado: {
        icon: CircleSlash,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado de un respaldo: icono y texto, nunca solo color. */
export function BackupBadge({
    status,
    label,
}: {
    status: BackupStatus;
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
