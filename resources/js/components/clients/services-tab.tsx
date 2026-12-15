import { Link } from '@inertiajs/react';
import { Blocks, Plus, Receipt, Repeat } from 'lucide-react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import {
    ExpiryCell,
    SubscriptionBadge,
} from '@/components/subscriptions/subscription-badge';
import { Button } from '@/components/ui/button';
import { formatCurrency } from '@/lib/format';
import { create, show } from '@/routes/subscriptions';
import type { SubscriptionListItem } from '@/types';

const UPCOMING = [
    {
        icon: Blocks,
        title: 'Sistemas a la medida',
        text: 'Sistemas independientes desarrollados para el cliente.',
    },
    {
        icon: Receipt,
        title: 'Pagos y facturación',
        text: 'Historial de cobros y facturas del cliente.',
    },
];

/**
 * Servicios contratados: suscripciones SaaS del cliente y, cuando existan,
 * los módulos que faltan (se conectan mediante client_id).
 */
export function ServicesTab({
    clientId,
    subscriptions,
    canSubscribe,
}: {
    clientId: number;
    subscriptions: SubscriptionListItem[];
    canSubscribe: boolean;
}) {
    const addButton = canSubscribe && (
        <Button size="sm" asChild>
            <Link href={create({ query: { cliente: clientId } })}>
                <Plus />
                Nueva suscripción
            </Link>
        </Button>
    );

    return (
        <div className="space-y-6">
            {subscriptions.length === 0 ? (
                <TabEmptyState
                    icon={Repeat}
                    title="Sin suscripciones"
                    text="Este cliente todavía no contrató ningún producto SaaS."
                    action={addButton}
                />
            ) : (
                <section className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-sm font-semibold">Suscripciones</h2>
                        {addButton}
                    </div>
                    <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                        {subscriptions.map((item) => (
                            <li
                                key={item.id}
                                className="grid gap-2 p-5 text-sm sm:grid-cols-[1fr_auto_auto] sm:items-center sm:gap-6"
                            >
                                <div className="min-w-0">
                                    <Link
                                        href={show(item.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {item.product.name} · {item.plan.name}
                                    </Link>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        <span className="font-mono">
                                            {item.code}
                                        </span>
                                        {` · ${item.tenantName} · ${formatCurrency(item.price, item.currency)} ${item.billingPeriodLabel.toLowerCase()}`}
                                    </p>
                                </div>
                                <div>
                                    <ExpiryCell item={item} />
                                </div>
                                <div>
                                    <SubscriptionBadge
                                        status={item.status}
                                        label={item.statusLabel}
                                    />
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <ul className="grid gap-4 sm:grid-cols-2">
                {UPCOMING.map((item) => (
                    <li
                        key={item.title}
                        className="flex items-start gap-3 rounded-xl border border-dashed border-border p-5"
                    >
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                            <item.icon className="size-4" />
                        </span>
                        <div>
                            <p className="flex items-center gap-2 text-sm font-medium">
                                {item.title}
                                <span className="rounded-sm border border-border px-1.5 font-mono text-[10px] tracking-wider text-muted-foreground uppercase">
                                    Pronto
                                </span>
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {item.text}
                            </p>
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}
