import { Link } from '@inertiajs/react';
import { Banknote, Plus, ReceiptText, Wallet } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    ObligationBadge,
    PaymentBadge,
} from '@/components/billing/billing-badges';
import { DocumentList } from '@/components/billing/document-list';
import { dueNote } from '@/components/billing/due-cell';
import { KeyFact } from '@/components/records/facts';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate } from '@/lib/format';
import { index as documentsIndex } from '@/routes/billing/documents';
import {
    create as createObligation,
    index as obligationsIndex,
    show as showObligation,
} from '@/routes/billing/obligations';
import {
    create as createPayment,
    index as paymentsIndex,
    show as showPayment,
} from '@/routes/billing/payments';
import type { ClientAccount } from '@/types';

/** Situación financiera del cliente: deuda, saldo a favor y pagos. */
export function AccountTab({
    clientId,
    account,
    canRegisterPayment,
    canCreateObligation,
}: {
    clientId: number;
    account: ClientAccount;
    canRegisterPayment: boolean;
    canCreateObligation: boolean;
}) {
    const query = { cliente: String(clientId) };

    return (
        <div className="space-y-6">
            <div className="flex flex-wrap justify-end gap-2">
                {canCreateObligation && (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={createObligation({ query })}>
                            <Plus />
                            Nueva cuenta
                        </Link>
                    </Button>
                )}
                {canRegisterPayment && (
                    <Button size="sm" asChild>
                        <Link href={createPayment({ query })}>
                            <Banknote />
                            Registrar pago
                        </Link>
                    </Button>
                )}
            </div>

            {account.totals.map((total) => (
                <div key={total.currency} className="grid gap-3 sm:grid-cols-3">
                    <KeyFact
                        label={`Debe en ${total.currency}`}
                        value={formatCurrency(total.pending, total.currency)}
                        hint="Incluye lo vencido"
                    />
                    <KeyFact
                        label={`Vencido en ${total.currency}`}
                        value={formatCurrency(total.overdue, total.currency)}
                    />
                    <KeyFact
                        label={`Saldo a favor en ${total.currency}`}
                        value={formatCurrency(total.credit, total.currency)}
                        hint={
                            total.credit > 0
                                ? 'Se aplica desde la ficha del pago'
                                : undefined
                        }
                    />
                </div>
            ))}

            <Section
                title="Cuentas con saldo"
                href={obligationsIndex({ query })}
            >
                {account.obligations.length === 0 ? (
                    <TabEmptyState
                        icon={ReceiptText}
                        title="Sin deudas"
                        text="Este cliente no tiene cuentas pendientes de pago."
                    />
                ) : (
                    <List>
                        {account.obligations.map((item) => (
                            <Row
                                key={item.id}
                                link={
                                    <Link
                                        href={showObligation(item.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {item.concept}
                                    </Link>
                                }
                                note={
                                    <>
                                        <span className="font-mono">
                                            {item.code}
                                        </span>
                                        {` · vence el ${formatDate(item.dueOn)} (${dueNote(item)})`}
                                    </>
                                }
                                badge={
                                    <ObligationBadge
                                        status={item.status}
                                        label={item.statusLabel}
                                    />
                                }
                                amount={formatCurrency(
                                    item.balance,
                                    item.currency,
                                )}
                                detail={
                                    item.paid > 0 &&
                                    `de ${formatCurrency(item.amount, item.currency)}`
                                }
                            />
                        ))}
                    </List>
                )}
            </Section>

            <Section title="Documentos" href={documentsIndex({ query })}>
                <DocumentList
                    items={account.documents}
                    emptyText="Aquí aparecerán las proformas, los recibos y las facturas de este cliente."
                />
            </Section>

            <Section title="Últimos pagos" href={paymentsIndex({ query })}>
                {account.payments.length === 0 ? (
                    <TabEmptyState
                        icon={Wallet}
                        title="Sin pagos"
                        text="Aquí aparecerán los pagos de este cliente."
                    />
                ) : (
                    <List>
                        {account.payments.map((item) => (
                            <Row
                                key={item.id}
                                link={
                                    <Link
                                        href={showPayment(item.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {item.concept}
                                    </Link>
                                }
                                note={
                                    <>
                                        <span className="font-mono">
                                            {item.code}
                                        </span>
                                        {` · ${formatDate(item.paidOn)} · ${item.method}`}
                                    </>
                                }
                                badge={
                                    <PaymentBadge
                                        status={item.status}
                                        label={item.statusLabel}
                                    />
                                }
                                amount={formatCurrency(
                                    item.amount,
                                    item.currency,
                                )}
                                detail={
                                    item.credit > 0 &&
                                    `${formatCurrency(item.credit, item.currency)} a favor`
                                }
                            />
                        ))}
                    </List>
                )}
            </Section>
        </div>
    );
}

function Section({
    title,
    href,
    children,
}: {
    title: string;
    href: ReturnType<typeof paymentsIndex>;
    children: ReactNode;
}) {
    return (
        <section className="space-y-3">
            <div className="flex items-center justify-between gap-3">
                <h2 className="text-sm font-semibold">{title}</h2>
                <Link
                    href={href}
                    className="text-sm text-muted-foreground underline underline-offset-2 hover:text-foreground"
                >
                    Ver todo
                </Link>
            </div>
            {children}
        </section>
    );
}

function List({ children }: { children: ReactNode }) {
    return (
        <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {children}
        </ul>
    );
}

function Row({
    link,
    note,
    badge,
    amount,
    detail,
}: {
    link: ReactNode;
    note: ReactNode;
    badge: ReactNode;
    amount: string;
    detail: ReactNode;
}) {
    return (
        <li className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm">
            <div className="min-w-0">
                {link}
                <p className="mt-0.5 text-xs text-muted-foreground">{note}</p>
            </div>
            <div className="flex items-center gap-4">
                {badge}
                <div className="text-right tabular-nums">
                    <p className="font-medium">{amount}</p>
                    {detail && (
                        <p className="text-xs text-muted-foreground">
                            {detail}
                        </p>
                    )}
                </div>
            </div>
        </li>
    );
}
