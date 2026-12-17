import type { LucideIcon } from 'lucide-react';
import {
    Archive,
    CalendarClock,
    CircleCheck,
    CirclePlay,
    CircleSlash,
    CircleX,
    Clock,
    Files,
    Inbox,
    OctagonAlert,
    SearchCheck,
    UserRound,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type {
    DeploymentStatus,
    MaintenanceStatus,
    TicketStatus,
} from '@/types';

const NEUTRAL = 'border-border bg-muted text-muted-foreground';
const QUIET = 'border-border bg-transparent text-muted-foreground';
const GOOD = 'border-success/30 bg-success/10 text-success';
const ACTIVE =
    'border-primary/30 bg-primary/10 text-primary dark:border-accent-foreground/30 dark:text-accent-foreground';
const AMBER =
    'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';
const BAD =
    'border-destructive/30 bg-destructive/10 text-destructive-foreground';

const TONES: Record<
    DeploymentStatus | MaintenanceStatus | TicketStatus,
    { icon: LucideIcon; className: string }
> = {
    activo: { icon: CircleCheck, className: GOOD },
    fallido: { icon: CircleX, className: BAD },
    retirado: { icon: Archive, className: QUIET },
    reemplazado: { icon: Files, className: QUIET },
    vigente: { icon: CircleCheck, className: GOOD },
    por_iniciar: { icon: CalendarClock, className: NEUTRAL },
    vencido: { icon: OctagonAlert, className: BAD },
    cancelado: { icon: CircleSlash, className: QUIET },
    abierto: { icon: Inbox, className: AMBER },
    en_revision: { icon: SearchCheck, className: ACTIVE },
    en_proceso: { icon: CirclePlay, className: ACTIVE },
    pendiente_cliente: { icon: UserRound, className: NEUTRAL },
    resuelto: { icon: CircleCheck, className: GOOD },
    cerrado: { icon: Clock, className: QUIET },
};

/** Estado de una instalación, un contrato o un ticket. */
export function OperationBadge({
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
