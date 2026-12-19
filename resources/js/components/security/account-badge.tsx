import type { LucideIcon } from 'lucide-react';
import { CircleCheck, CircleSlash, Clock } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { AccountStatus } from '@/types';

const TONES: Record<AccountStatus, { icon: LucideIcon; className: string }> = {
    activa: {
        icon: CircleCheck,
        className: 'border-success/30 bg-success/10 text-success',
    },
    pendiente: {
        icon: Clock,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    desactivada: {
        icon: CircleSlash,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
};

/** Estado de una cuenta: icono y texto, nunca solo color. */
export function AccountBadge({
    status,
    label,
}: {
    status: AccountStatus;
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
