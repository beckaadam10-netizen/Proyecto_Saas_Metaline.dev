import type { LucideIcon } from 'lucide-react';
import {
    CircleAlert,
    CircleDot,
    Info,
    ShieldAlert,
    TriangleAlert,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { SecurityLevel } from '@/types';

const TONES: Record<SecurityLevel, { icon: LucideIcon; className: string }> = {
    informativo: {
        icon: Info,
        className: 'border-border bg-transparent text-muted-foreground',
    },
    bajo: {
        icon: CircleDot,
        className: 'border-border bg-muted text-foreground',
    },
    medio: {
        icon: CircleAlert,
        className:
            'border-amber-300/70 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300',
    },
    alto: {
        icon: TriangleAlert,
        className:
            'border-destructive/30 bg-destructive/10 text-destructive-foreground',
    },
    critico: {
        icon: ShieldAlert,
        className:
            'border-transparent bg-destructive text-white dark:text-white',
    },
};

/** Gravedad: icono y texto, nunca solo color. */
export function LevelBadge({
    level,
    label,
}: {
    level: SecurityLevel;
    label: string;
}) {
    const { icon: Icon, className } = TONES[level];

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
