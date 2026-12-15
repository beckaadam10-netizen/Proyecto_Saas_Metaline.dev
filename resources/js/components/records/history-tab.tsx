import type { LucideIcon } from 'lucide-react';
import { History } from 'lucide-react';
import { formatDateTime } from '@/lib/format';
import type { HistoryEntry } from '@/types';
import { TabEmptyState } from './tab-empty-state';

export type HistoryEvents = Record<string, { label: string; icon: LucideIcon }>;

/**
 * Historial de modificaciones (audit_logs): quién, qué y cuándo, con el
 * valor anterior y el nuevo de cada campo.
 */
export function HistoryTab({
    items,
    events,
    emptyText,
}: {
    items: HistoryEntry[];
    events: HistoryEvents;
    emptyText: string;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={History}
                title="Sin movimientos"
                text={emptyText}
            />
        );
    }

    return (
        <ol className="relative space-y-6 border-l border-border pl-6">
            {items.map((entry) => {
                const event = events[entry.event] ?? {
                    label: entry.event,
                    icon: History,
                };
                const Icon = event.icon;

                return (
                    <li key={entry.id} className="relative">
                        <span className="absolute top-0.5 -left-[37px] flex size-7 items-center justify-center rounded-full border border-border bg-card text-muted-foreground">
                            <Icon className="size-3.5" />
                        </span>
                        <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                            <p className="text-sm font-medium">{event.label}</p>
                            <time
                                dateTime={entry.createdAt}
                                title={formatDateTime(entry.createdAt)}
                                className="text-xs text-muted-foreground"
                            >
                                {entry.createdAgo}
                            </time>
                        </div>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            por {entry.user}
                            {entry.description && ` · ${entry.description}`}
                        </p>

                        {entry.changes.length > 0 &&
                            entry.event !== 'created' && (
                                <dl className="mt-3 grid gap-1.5 rounded-lg border border-border bg-muted/40 p-3 text-xs">
                                    {entry.changes.map((change) => (
                                        <div
                                            key={change.field}
                                            className="grid grid-cols-[120px_1fr] gap-2"
                                        >
                                            <dt className="text-muted-foreground">
                                                {change.field}
                                            </dt>
                                            <dd className="min-w-0 break-words">
                                                {change.old !== null && (
                                                    <>
                                                        <del className="text-muted-foreground">
                                                            {change.old}
                                                        </del>
                                                        {change.new !== null &&
                                                            ' → '}
                                                    </>
                                                )}
                                                {change.new !== null && (
                                                    <span className="font-medium">
                                                        {change.new}
                                                    </span>
                                                )}
                                                {change.old === null &&
                                                    change.new === null && (
                                                        <span className="text-muted-foreground">
                                                            vacío
                                                        </span>
                                                    )}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            )}
                    </li>
                );
            })}
        </ol>
    );
}
