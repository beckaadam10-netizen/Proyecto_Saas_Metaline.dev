import { daysText } from '@/components/subscriptions/subscription-badge';
import { formatDate } from '@/lib/format';
import type { ObligationItem } from '@/types';

/** "en 5 días", "hace 3 días"; null cuando ya no hay nada que cobrar. */
export function dueNote(item: ObligationItem): string | null {
    return item.status === 'pagada' || item.status === 'cancelada'
        ? null
        : daysText(item.daysLeft);
}

export function DueCell({ item }: { item: ObligationItem }) {
    const note = dueNote(item);

    return (
        <>
            <time dateTime={item.dueOn} className="block">
                {formatDate(item.dueOn)}
            </time>
            {note && (
                <span className="block text-xs text-muted-foreground">
                    {note}
                </span>
            )}
        </>
    );
}
