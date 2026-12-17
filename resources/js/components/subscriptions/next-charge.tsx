import { Link } from '@inertiajs/react';
import { Banknote, ReceiptText } from 'lucide-react';
import { ObligationBadge } from '@/components/billing/billing-badges';
import { ActionButton } from '@/components/records/action-button';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate } from '@/lib/format';
import { show as showObligation } from '@/routes/billing/obligations';
import { create as createPayment } from '@/routes/billing/payments';
import { charge as generate } from '@/routes/subscriptions';
import type { SubscriptionCharge, SubscriptionDetail } from '@/types';
import { isPaid } from './backing-fields';

/** Cobro del próximo período y qué falta para registrarlo. */
export function NextCharge({
    subscription,
    charge,
    can,
}: {
    subscription: SubscriptionDetail;
    charge: SubscriptionCharge | null;
    can: {
        authorizeUnpaid: boolean;
        generateCharge: boolean;
        registerPayment: boolean;
    };
}) {
    if (
        subscription.status === 'cancelada' ||
        (!charge && !can.generateCharge)
    ) {
        return null;
    }

    const first = subscription.status === 'pendiente';
    const verb = first ? 'activar' : 'renovar';
    const open = charge !== null && charge.balance > 0;

    return (
        <section
            aria-label="Cobro del próximo período"
            className="flex flex-col gap-4 rounded-xl border border-border bg-card p-5 md:flex-row md:items-center md:justify-between"
        >
            <div className="flex min-w-0 items-start gap-3">
                <ReceiptText className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                <div className="min-w-0 text-sm">
                    <div className="flex flex-wrap items-center gap-2 font-medium">
                        {first
                            ? 'Cobro del primer período'
                            : 'Cobro del próximo período'}
                        {charge && (
                            <ObligationBadge
                                status={charge.status}
                                label={charge.statusLabel}
                            />
                        )}
                    </div>
                    <p className="mt-1 text-muted-foreground">
                        {charge ? (
                            <>
                                <Link
                                    href={showObligation(charge.id)}
                                    className="font-mono text-xs underline underline-offset-2 hover:text-foreground"
                                >
                                    {charge.code}
                                </Link>
                                {` · ${formatCurrency(charge.amount, charge.currency)}`}
                                {open &&
                                    ` · saldo ${formatCurrency(charge.balance, charge.currency)} · vence el ${formatDate(charge.dueOn)}`}
                            </>
                        ) : (
                            'Todavía no se generó.'
                        )}
                    </p>
                    <p className="mt-1">
                        {isPaid(charge)
                            ? `Pagado: ya se puede ${verb}.`
                            : `Se podrá ${verb} cuando el pago esté confirmado${can.authorizeUnpaid ? ', o si lo autorizas sin pago' : ''}.`}
                    </p>
                </div>
            </div>
            <div className="flex shrink-0 flex-wrap gap-2">
                {open && can.registerPayment && (
                    <Button variant="outline" size="sm" asChild>
                        <Link
                            href={createPayment({
                                query: { cuenta: String(charge.id) },
                            })}
                        >
                            <Banknote />
                            Registrar pago
                        </Link>
                    </Button>
                )}
                {can.generateCharge && (
                    <ActionButton
                        variant="outline"
                        action={generate(subscription.id)}
                    >
                        Generar cobro
                    </ActionButton>
                )}
            </div>
        </section>
    );
}
