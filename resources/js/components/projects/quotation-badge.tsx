import type { LucideIcon } from 'lucide-react';
import {
    CircleCheck,
    CircleX,
    Clock,
    FilePen,
    Files,
    OctagonAlert,
} from 'lucide-react';
import { daysText } from '@/components/subscriptions/subscription-badge';
import { cn } from '@/lib/utils';
import type { QuotationItem, QuotationStatus } from '@/types';

const QUIET = 'border-border bg-transparent text-muted-foreground';

const STATUS: Record<QuotationStatus, { icon: LucideIcon; className: string }> =
    {
        borrador: {
            icon: FilePen,
            className: 'border-border bg-muted text-muted-foreground',
        },
        enviada: {
            icon: Clock,
            className:
                'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
        },
        aprobada: {
            icon: CircleCheck,
            className: 'border-success/30 bg-success/10 text-success',
        },
        rechazada: { icon: CircleX, className: QUIET },
        vencida: {
            icon: OctagonAlert,
            className:
                'border-destructive/30 bg-destructive/10 text-destructive-foreground',
        },
        reemplazada: { icon: Files, className: QUIET },
    };

export function QuotationBadge({
    status,
    label,
}: {
    status: QuotationStatus;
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

/** "en 5 días": solo importa mientras se espera la respuesta. */
export function validityNote(quotation: QuotationItem): string | null {
    return quotation.status === 'enviada' || quotation.status === 'vencida'
        ? daysText(quotation.daysLeft)
        : null;
}
