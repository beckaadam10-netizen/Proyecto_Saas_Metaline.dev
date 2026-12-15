import type { LucideIcon } from 'lucide-react';
import {
    History,
    MapPin,
    MessageSquareText,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
    UserRound,
} from 'lucide-react';
import { formatDateTime } from '@/lib/format';
import type { ClientHistoryEntry } from '@/types';
import { TabEmptyState } from './tab-empty-state';

const EVENTS: Record<string, { label: string; icon: LucideIcon }> = {
    created: { label: 'Cliente registrado', icon: Plus },
    updated: { label: 'Datos generales modificados', icon: Pencil },
    status_changed: { label: 'Cambio de estado', icon: RefreshCw },
    deleted: { label: 'Cliente eliminado', icon: Trash2 },
    contact_added: { label: 'Contacto agregado', icon: UserRound },
    contact_updated: { label: 'Contacto modificado', icon: UserRound },
    contact_primary: { label: 'Contacto principal cambiado', icon: UserRound },
    contact_removed: { label: 'Contacto eliminado', icon: UserRound },
    address_added: { label: 'Dirección agregada', icon: MapPin },
    address_updated: { label: 'Dirección modificada', icon: MapPin },
    address_primary: { label: 'Dirección principal cambiada', icon: MapPin },
    address_removed: { label: 'Dirección eliminada', icon: MapPin },
    note_added: { label: 'Observación agregada', icon: MessageSquareText },
    note_removed: { label: 'Observación eliminada', icon: MessageSquareText },
};

/**
 * Historial de modificaciones (audit_logs): quién, qué y cuándo, con el
 * valor anterior y el nuevo de cada campo.
 */
export function HistoryTab({ items }: { items: ClientHistoryEntry[] }) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={History}
                title="Sin movimientos"
                text="Aquí aparecerá cada cambio realizado sobre el cliente."
            />
        );
    }

    return (
        <ol className="relative space-y-6 border-l border-border pl-6">
            {items.map((entry) => {
                const event = EVENTS[entry.event] ?? {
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
                                                {change.old !== null &&
                                                    entry.event !==
                                                        'contact_added' &&
                                                    entry.event !==
                                                        'address_added' && (
                                                        <>
                                                            <del className="text-muted-foreground">
                                                                {change.old}
                                                            </del>
                                                            {change.new !==
                                                                null && ' → '}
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
