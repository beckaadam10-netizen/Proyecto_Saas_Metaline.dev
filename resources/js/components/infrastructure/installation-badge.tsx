import type { LucideIcon } from 'lucide-react';
import {
    Archive,
    CircleCheck,
    CircleDashed,
    CircleX,
    Hammer,
    LoaderCircle,
    PauseCircle,
    Wrench,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { InstallationStatus } from '@/types';

const NEUTRAL = 'border-border bg-muted text-muted-foreground';
const ACTIVE =
    'border-primary/30 bg-primary/10 text-primary dark:border-accent-foreground/30 dark:text-accent-foreground';
const AMBER =
    'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';
const BAD =
    'border-destructive/30 bg-destructive/10 text-destructive-foreground';

const TONES: Record<
    InstallationStatus,
    { icon: LucideIcon; className: string }
> = {
    pendiente: { icon: CircleDashed, className: NEUTRAL },
    preparacion: { icon: Hammer, className: ACTIVE },
    instalando: { icon: LoaderCircle, className: ACTIVE },
    activa: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    mantenimiento: { icon: Wrench, className: AMBER },
    suspendida: { icon: PauseCircle, className: BAD },
    error: { icon: CircleX, className: BAD },
    retirada: {
        icon: Archive,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

/** Estado de una instalación: icono y texto, nunca solo color. */
export function InstallationBadge({
    status,
    label,
}: {
    status: InstallationStatus;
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
