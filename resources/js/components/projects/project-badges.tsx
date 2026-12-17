import type { LucideIcon } from 'lucide-react';
import {
    ArrowDown,
    ArrowUp,
    CircleCheck,
    CircleSlash,
    ClipboardCheck,
    Code,
    FileClock,
    FlaskConical,
    Inbox,
    Minus,
    OctagonAlert,
    PackageCheck,
    ReceiptText,
    SearchCheck,
} from 'lucide-react';
import { daysText } from '@/components/subscriptions/subscription-badge';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Priority, ProjectItem, ProjectStatus } from '@/types';

const AMBER =
    'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';
const GOOD = 'border-success/30 bg-success/10 text-success';
const NEUTRAL = 'border-border bg-muted text-muted-foreground';
const ACTIVE =
    'border-primary/30 bg-primary/10 text-primary dark:border-accent-foreground/30 dark:text-accent-foreground';

const STATUS: Record<ProjectStatus, { icon: LucideIcon; className: string }> = {
    solicitado: { icon: Inbox, className: NEUTRAL },
    analisis: { icon: SearchCheck, className: NEUTRAL },
    cotizacion: { icon: ReceiptText, className: NEUTRAL },
    por_aprobar: { icon: FileClock, className: AMBER },
    aprobado: { icon: ClipboardCheck, className: ACTIVE },
    desarrollo: { icon: Code, className: ACTIVE },
    pruebas: { icon: FlaskConical, className: ACTIVE },
    entrega: { icon: PackageCheck, className: ACTIVE },
    finalizado: { icon: CircleCheck, className: GOOD },
    cancelado: {
        icon: CircleSlash,
        className: 'border-border bg-transparent text-muted-foreground',
    },
};

export function ProjectBadge({
    status,
    label,
}: {
    status: ProjectStatus;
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

const PRIORITY: Record<Priority, { icon: LucideIcon; className: string }> = {
    baja: { icon: ArrowDown, className: 'text-muted-foreground' },
    media: { icon: Minus, className: 'text-muted-foreground' },
    alta: { icon: ArrowUp, className: 'text-amber-700 dark:text-amber-300' },
    urgente: { icon: OctagonAlert, className: 'text-destructive-foreground' },
};

export function PriorityLabel({
    priority,
    label,
}: {
    priority: Priority;
    label: string;
}) {
    const { icon: Icon, className } = PRIORITY[priority];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 text-xs whitespace-nowrap',
                className,
            )}
        >
            <Icon className="size-3.5" />
            {label}
        </span>
    );
}

/** "Atrasado, hace 3 días", "en 5 días"; null si ya no corre el plazo. */
export function dueNote(project: ProjectItem): string | null {
    if (
        project.daysLeft === null ||
        project.status === 'finalizado' ||
        project.status === 'cancelado'
    ) {
        return null;
    }

    return project.isLate
        ? `Atrasado, ${daysText(project.daysLeft)}`
        : daysText(project.daysLeft);
}

export function DeliveryCell({ project }: { project: ProjectItem }) {
    if (!project.dueOn) {
        return <span className="text-muted-foreground">Sin fecha</span>;
    }

    const note = dueNote(project);

    return (
        <>
            <time dateTime={project.dueOn} className="block whitespace-nowrap">
                {formatDate(project.dueOn)}
            </time>
            {note && (
                <span
                    className={cn(
                        'block text-xs',
                        project.isLate
                            ? 'text-destructive-foreground'
                            : 'text-muted-foreground',
                    )}
                >
                    {note}
                </span>
            )}
        </>
    );
}
