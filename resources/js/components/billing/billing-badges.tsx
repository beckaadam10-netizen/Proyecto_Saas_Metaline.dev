import type { LucideIcon } from 'lucide-react';
import {
    CircleCheck,
    CircleDashed,
    CircleSlash,
    CircleX,
    FileCheck,
    OctagonAlert,
    PieChart,
    Undo2,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { DocumentStatus, ObligationStatus, PaymentStatus } from '@/types';

type Tone = { icon: LucideIcon; className: string };

const AMBER =
    'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';
const GOOD = 'border-success/30 bg-success/10 text-success';
const NEUTRAL = 'border-border bg-muted text-muted-foreground';
const QUIET = 'border-border bg-transparent text-muted-foreground';

const OBLIGATION: Record<ObligationStatus, Tone> = {
    pendiente: { icon: CircleDashed, className: NEUTRAL },
    parcial: { icon: PieChart, className: AMBER },
    vencida: {
        icon: OctagonAlert,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    pagada: { icon: CircleCheck, className: GOOD },
    cancelada: { icon: CircleSlash, className: QUIET },
};

const PAYMENT: Record<PaymentStatus, Tone> = {
    pendiente: { icon: CircleDashed, className: AMBER },
    confirmado: { icon: CircleCheck, className: GOOD },
    rechazado: { icon: CircleX, className: QUIET },
    anulado: { icon: CircleSlash, className: QUIET },
    reembolsado_parcial: { icon: Undo2, className: NEUTRAL },
    reembolsado: { icon: Undo2, className: QUIET },
};

const DOCUMENT: Record<DocumentStatus, Tone> = {
    emitida: { icon: FileCheck, className: NEUTRAL },
    parcial: OBLIGATION.parcial,
    pagada: OBLIGATION.pagada,
    vencida: OBLIGATION.vencida,
    anulada: OBLIGATION.cancelada,
};

function StatusBadge({
    tone: { icon: Icon, className },
    label,
}: {
    tone: Tone;
    label: string;
}) {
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

export function ObligationBadge({
    status,
    label,
}: {
    status: ObligationStatus;
    label: string;
}) {
    return <StatusBadge tone={OBLIGATION[status]} label={label} />;
}

export function PaymentBadge({
    status,
    label,
}: {
    status: PaymentStatus;
    label: string;
}) {
    return <StatusBadge tone={PAYMENT[status]} label={label} />;
}

export function DocumentBadge({
    status,
    label,
}: {
    status: DocumentStatus;
    label: string;
}) {
    return <StatusBadge tone={DOCUMENT[status]} label={label} />;
}
