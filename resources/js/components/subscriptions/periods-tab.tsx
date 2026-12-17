import { Link } from '@inertiajs/react';
import { CalendarCheck } from 'lucide-react';
import { ObligationBadge } from '@/components/billing/billing-badges';
import { Tag } from '@/components/products/product-badges';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { show as showObligation } from '@/routes/billing/obligations';
import type { SubscriptionRenewal } from '@/types';

/** Períodos registrados, con su importe y el respaldo del pago. */
export function PeriodsTab({ items }: { items: SubscriptionRenewal[] }) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={CalendarCheck}
                title="Sin períodos"
                text="El primero se registra al activar la suscripción; después, uno por cada renovación."
            />
        );
    }

    return (
        <ol className="divide-y divide-border rounded-xl border border-border bg-card">
            {items.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-col gap-2 p-5 text-sm md:flex-row md:items-start md:justify-between"
                >
                    <div>
                        <p className="flex flex-wrap items-center gap-2 font-medium">
                            {formatDate(item.startsOn)} –{' '}
                            {formatDate(item.endsOn)}
                            <Tag>
                                {item.number === 1
                                    ? 'Activación'
                                    : `Renovación ${item.number - 1}`}
                            </Tag>
                        </p>
                        <p className="mt-1 text-muted-foreground">
                            {item.backing === 'pagado' && item.paidOn
                                ? `${item.backingLabel} el ${formatDate(item.paidOn)} · ${item.paymentReference}`
                                : `${item.backingLabel} · ${item.authorizationReason}`}
                        </p>
                        {item.obligation && (
                            <p className="mt-1 flex flex-wrap items-center gap-2">
                                <Link
                                    href={showObligation(item.obligation.id)}
                                    className="font-mono text-xs underline underline-offset-2"
                                >
                                    {item.obligation.code}
                                </Link>
                                <ObligationBadge
                                    status={item.obligation.status}
                                    label={item.obligation.statusLabel}
                                />
                            </p>
                        )}
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            Registrado por {item.confirmedBy ?? 'Sistema'}
                            {item.createdAt &&
                                ` el ${formatDateTime(item.createdAt)}`}
                        </p>
                    </div>
                    <p className="shrink-0 font-medium tabular-nums md:text-right">
                        {formatCurrency(item.amount, item.currency)}
                        <span className="block text-xs font-normal text-muted-foreground">
                            {item.billingPeriodLabel}
                        </span>
                    </p>
                </li>
            ))}
        </ol>
    );
}
