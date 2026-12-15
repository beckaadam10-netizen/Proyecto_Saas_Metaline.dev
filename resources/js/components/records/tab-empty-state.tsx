import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

export function TabEmptyState({
    icon: Icon,
    title,
    text,
    action,
}: {
    icon: LucideIcon;
    title: string;
    text: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-2 rounded-xl border border-dashed border-border px-4 py-12 text-center">
            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <Icon className="size-5" />
            </span>
            <p className="font-medium">{title}</p>
            <p className="max-w-sm text-sm text-muted-foreground">{text}</p>
            {action && <div className="mt-2">{action}</div>}
        </div>
    );
}
