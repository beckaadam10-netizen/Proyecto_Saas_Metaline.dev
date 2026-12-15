import { Info } from 'lucide-react';
import { Tag } from '@/components/products/product-badges';
import { DefinitionList } from '@/components/records/facts';
import { formatDateTime } from '@/lib/format';
import type { SubscriptionDetail, SubscriptionSyncEvent } from '@/types';

/**
 * Identificadores y avisos para la aplicación SaaS. Todavía no hay conexión:
 * los avisos se guardan hasta que exista (docs/integracion-saas.md).
 */
export function SyncTab({
    subscription,
    events,
}: {
    subscription: SubscriptionDetail;
    events: SubscriptionSyncEvent[];
}) {
    return (
        <div className="space-y-4">
            <p className="flex items-start gap-2.5 rounded-xl border border-border bg-card px-5 py-3.5 text-sm">
                <Info className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                <span>
                    La conexión con las aplicaciones SaaS aún no está
                    habilitada. Los avisos quedan guardados y no se envían a
                    ningún lado. Un fallo de envío nunca cambiará el estado de
                    la suscripción.
                </span>
            </p>

            <DefinitionList
                rows={[
                    [
                        'Identificador de la suscripción',
                        <span className="font-mono text-xs break-all">
                            {subscription.uuid}
                        </span>,
                    ],
                    [
                        'Identificador de la empresa (tenant)',
                        <span className="font-mono text-xs break-all">
                            {subscription.tenantUuid}
                        </span>,
                    ],
                ]}
            />

            {events.length > 0 && (
                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <h2 className="border-b border-border px-5 py-3 text-sm font-semibold">
                        Avisos registrados
                    </h2>
                    <ol className="divide-y divide-border">
                        {events.map((event) => (
                            <li
                                key={event.id}
                                className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-5 py-3 text-sm"
                            >
                                <span>
                                    <span className="mr-2 font-mono text-xs text-muted-foreground">
                                        #{event.sequence}
                                    </span>
                                    {event.typeLabel}
                                    {event.lastError && (
                                        <span className="block text-xs text-muted-foreground">
                                            {event.attempts} intentos ·{' '}
                                            {event.lastError}
                                        </span>
                                    )}
                                </span>
                                <span className="flex items-center gap-3 text-xs text-muted-foreground">
                                    {event.createdAt &&
                                        formatDateTime(event.createdAt)}
                                    <Tag>{event.statusLabel}</Tag>
                                </span>
                            </li>
                        ))}
                    </ol>
                </section>
            )}
        </div>
    );
}
