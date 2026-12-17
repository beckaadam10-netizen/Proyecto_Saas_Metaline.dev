import type { LucideIcon } from 'lucide-react';
import {
    CircleCheck,
    CircleDashed,
    CirclePause,
    CirclePlay,
    CircleSlash,
    CircleX,
    Clock,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { RequirementStatus, TaskStatus, VersionStatus } from '@/types';

type Tone = { icon: LucideIcon; className: string };

const NEUTRAL = 'border-border bg-muted text-muted-foreground';
const QUIET = 'border-border bg-transparent text-muted-foreground';
const GOOD = 'border-success/30 bg-success/10 text-success';
const ACTIVE =
    'border-primary/30 bg-primary/10 text-primary dark:border-accent-foreground/30 dark:text-accent-foreground';
const AMBER =
    'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';

/** Los valores de los tres estados no se repiten con otro sentido. */
const TONES: Record<RequirementStatus | TaskStatus | VersionStatus, Tone> = {
    pendiente: { icon: CircleDashed, className: NEUTRAL },
    en_proceso: { icon: CirclePlay, className: ACTIVE },
    cumplido: { icon: CircleCheck, className: GOOD },
    descartado: { icon: CircleSlash, className: QUIET },
    en_curso: { icon: CirclePlay, className: ACTIVE },
    bloqueada: { icon: CirclePause, className: AMBER },
    terminada: { icon: CircleCheck, className: GOOD },
    cancelada: { icon: CircleSlash, className: QUIET },
    en_revision: { icon: Clock, className: AMBER },
    aprobada: { icon: CircleCheck, className: GOOD },
    rechazada: { icon: CircleX, className: QUIET },
};

export function WorkBadge({
    status,
    label,
}: {
    status: keyof typeof TONES;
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

/** Avance con su número: nunca solo el color o el largo de la barra. */
export function ProgressBar({
    value,
    label,
    className,
}: {
    value: number;
    label: string;
    className?: string;
}) {
    return (
        <div className={cn('flex items-center gap-2.5', className)}>
            <div
                role="progressbar"
                aria-label={label}
                aria-valuenow={value}
                aria-valuemin={0}
                aria-valuemax={100}
                className="h-1.5 min-w-16 flex-1 overflow-hidden rounded-full bg-muted"
            >
                <div
                    className="h-full rounded-full bg-primary dark:bg-accent-foreground"
                    style={{ width: `${value}%` }}
                />
            </div>
            <span className="text-xs text-muted-foreground tabular-nums">
                {value} %
            </span>
        </div>
    );
}
