import { CircleCheck, CircleSlash } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { ProviderStatus } from '@/types';

/** Estado de un proveedor: icono y texto, nunca solo color. */
export function ProviderBadge({
    status,
    label,
}: {
    status: ProviderStatus;
    label: string;
}) {
    const Icon = status === 'activo' ? CircleCheck : CircleSlash;

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                status === 'activo'
                    ? 'border-success/30 bg-success/10 text-success'
                    : 'border-border bg-transparent text-muted-foreground',
            )}
        >
            <Icon className="size-3.5" />
            {label}
        </span>
    );
}
