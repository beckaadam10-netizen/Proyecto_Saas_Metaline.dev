import type { LucideIcon } from 'lucide-react';
import { Ban, CalendarClock, CircleCheck, CircleX } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { CredentialStatus } from '@/types';

const TONES: Record<CredentialStatus, { icon: LucideIcon; className: string }> =
    {
        activa: {
            icon: CircleCheck,
            className: 'border-success/30 bg-success/10 text-success',
        },
        por_vencer: {
            icon: CalendarClock,
            className:
                'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
        },
        vencida: {
            icon: CircleX,
            className:
                'border-destructive/30 bg-destructive/10 text-destructive-foreground',
        },
        revocada: {
            icon: Ban,
            className: 'border-border bg-transparent text-muted-foreground',
        },
    };

/** Estado de una credencial: icono y texto, nunca solo color. */
export function CredentialBadge({
    status,
    label,
}: {
    status: CredentialStatus;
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
