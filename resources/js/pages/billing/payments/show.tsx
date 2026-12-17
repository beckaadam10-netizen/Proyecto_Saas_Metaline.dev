import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    BookOpen,
    FileText,
    History,
    LayoutList,
    Paperclip,
    ReceiptText,
    Undo2,
} from 'lucide-react';
import { PaymentBadge } from '@/components/billing/billing-badges';
import { DocumentList } from '@/components/billing/document-list';
import { PAYMENT_EVENTS } from '@/components/billing/history-events';
import type { PaymentAbilities } from '@/components/billing/payment-actions';
import { PaymentActions } from '@/components/billing/payment-actions';
import { ReceiptsTab } from '@/components/billing/receipts-tab';
import { ActionButton } from '@/components/records/action-button';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { HistoryTab } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { index as billing } from '@/routes/billing';
import { receipt as createReceipt } from '@/routes/billing/documents';
import { create as createInvoice } from '@/routes/billing/documents/invoices';
import { show as showObligation } from '@/routes/billing/obligations';
import { index, show } from '@/routes/billing/payments';
import { show as showClient } from '@/routes/clients';
import type {
    BillingDocumentItem,
    FinancialMovement,
    HistoryEntry,
    ObligationItem,
    PaymentDetail,
    PaymentMethodOption,
    PaymentStatus,
} from '@/types';

type Props = {
    payment: PaymentDetail;
    movements: FinancialMovement[];
    openObligations: ObligationItem[];
    methods: PaymentMethodOption[];
    submissionId: string;
    documents: BillingDocumentItem[];
    history: HistoryEntry[];
    can: PaymentAbilities;
};

const LIST =
    'divide-y divide-border overflow-hidden rounded-xl border border-border bg-card';
const ROW =
    'flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm';

const STATUS_TEXT: Partial<Record<PaymentStatus, string>> = {
    pendiente:
        'Por confirmar: todavía no cuenta como ingreso ni baja el saldo de ninguna cuenta.',
    rechazado: 'No se pudo comprobar. Nunca contó como ingreso.',
    anulado:
        'Se confirmó por error y se anuló: el ingreso quedó revertido y las cuentas vuelven a deberse.',
};

export default function PaymentsShow({
    payment,
    movements,
    openObligations,
    methods,
    submissionId,
    documents,
    history,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Pagos y facturación', href: billing() },
            { title: 'Pagos', href: index() },
            { title: payment.code, href: show(payment.id) },
        ],
    });

    const money = (value: number) => formatCurrency(value, payment.currency);
    const statusText = STATUS_TEXT[payment.status];
    const unapplied =
        (Math.round(payment.amount * 100) -
            payment.allocations.reduce(
                (sum, item) => sum + Math.round(item.amount * 100),
                0,
            )) /
        100;
    const by = (name: string | null, date: string | null) =>
        name && `${name}${date ? `, ${formatDateTime(date)}` : ''}`;

    return (
        <>
            <Head title={`${payment.code} · ${payment.client.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {payment.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {payment.concept}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Link
                                href={showClient(payment.client.id)}
                                className="underline underline-offset-2 hover:text-foreground"
                            >
                                {payment.client.name}
                            </Link>
                        </p>
                        <div className="mt-2">
                            <PaymentBadge
                                status={payment.status}
                                label={payment.statusLabel}
                            />
                        </div>
                    </div>
                    <PaymentActions
                        // Al cambiar el dinero disponible cambian los formularios.
                        key={`${payment.status}-${payment.refunded}-${payment.credit}`}
                        payment={payment}
                        openObligations={openObligations}
                        methods={methods}
                        submissionId={submissionId}
                        can={can}
                    />
                </header>

                {statusText && <Notice>{statusText}</Notice>}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact label="Monto" value={money(payment.amount)} />
                    <KeyFact
                        label="Fecha de pago"
                        value={formatDate(payment.paidOn)}
                    />
                    <KeyFact
                        label="Método"
                        value={payment.method}
                        hint={
                            payment.reference
                                ? `Ref. ${payment.reference}`
                                : undefined
                        }
                    />
                    <KeyFact
                        label="Saldo a favor"
                        value={money(payment.credit)}
                        hint={
                            payment.refunded > 0
                                ? `${money(payment.refunded)} reembolsado`
                                : payment.status === 'pendiente' &&
                                    unapplied > 0
                                  ? `Quedarán ${money(unapplied)} al confirmar`
                                  : undefined
                        }
                    />
                </section>

                <DetailTabs
                    label="Secciones del pago"
                    tabs={[
                        {
                            key: 'distribucion',
                            label: 'Cuentas',
                            icon: ReceiptText,
                            count: payment.allocations.length,
                            content:
                                payment.allocations.length === 0 ? (
                                    <TabEmptyState
                                        icon={ReceiptText}
                                        title="Sin cuentas aplicadas"
                                        text="Este pago no se aplicó a ninguna cuenta por cobrar."
                                    />
                                ) : (
                                    <ul className={LIST}>
                                        {payment.allocations.map((item) => (
                                            <li key={item.id} className={ROW}>
                                                <div className="min-w-0">
                                                    <Link
                                                        href={showObligation(
                                                            item.obligationId,
                                                        )}
                                                        className="font-medium hover:underline"
                                                    >
                                                        {item.concept}
                                                    </Link>
                                                    <p className="mt-0.5 font-mono text-xs text-muted-foreground">
                                                        {item.code}
                                                    </p>
                                                </div>
                                                <div className="text-right tabular-nums">
                                                    <p className="font-medium">
                                                        {money(item.amount)}
                                                    </p>
                                                    {item.net < item.amount && (
                                                        <p className="text-xs text-muted-foreground">
                                                            {money(
                                                                item.amount -
                                                                    item.net,
                                                            )}{' '}
                                                            reembolsado
                                                        </p>
                                                    )}
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                ),
                        },
                        {
                            key: 'comprobantes',
                            label: 'Comprobantes',
                            icon: Paperclip,
                            count: payment.attachments.length,
                            content: (
                                <ReceiptsTab
                                    paymentId={payment.id}
                                    items={payment.attachments}
                                    canAttach={can.attach}
                                    canRemove={can.update}
                                />
                            ),
                        },
                        {
                            key: 'documentos',
                            label: 'Documentos',
                            icon: FileText,
                            count: documents.length,
                            content: (
                                <DocumentList
                                    items={documents}
                                    emptyText={
                                        payment.status === 'pendiente'
                                            ? 'El recibo se puede generar cuando el pago esté confirmado.'
                                            : 'Aquí aparecerán el recibo y la factura de este pago.'
                                    }
                                    actions={
                                        (can.receipt || can.invoice) && (
                                            <>
                                                {can.invoice && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={createInvoice(
                                                                {
                                                                    query: {
                                                                        pago: String(
                                                                            payment.id,
                                                                        ),
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            Registrar factura
                                                        </Link>
                                                    </Button>
                                                )}
                                                {can.receipt && (
                                                    <ActionButton
                                                        variant="default"
                                                        action={createReceipt(
                                                            payment.id,
                                                        )}
                                                    >
                                                        Generar recibo
                                                    </ActionButton>
                                                )}
                                            </>
                                        )
                                    }
                                />
                            ),
                        },
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        ['Cliente', payment.client.name],
                                        [
                                            'Tipo de servicio',
                                            payment.serviceTypeLabel,
                                        ],
                                        [
                                            'Registrado por',
                                            by(
                                                payment.registeredBy,
                                                payment.registeredAt,
                                            ),
                                        ],
                                        [
                                            'Confirmado por',
                                            by(
                                                payment.confirmedBy,
                                                payment.confirmedAt,
                                            ),
                                        ],
                                        ['Descripción', payment.description],
                                        [
                                            'Observaciones internas',
                                            payment.notes && (
                                                <span className="whitespace-pre-line">
                                                    {payment.notes}
                                                </span>
                                            ),
                                        ],
                                    ]}
                                />
                            ),
                        },
                        ...(payment.refunds.length > 0
                            ? [
                                  {
                                      key: 'reembolsos',
                                      label: 'Reembolsos',
                                      icon: Undo2,
                                      count: payment.refunds.length,
                                      content: (
                                          <ul className={LIST}>
                                              {payment.refunds.map((item) => (
                                                  <li
                                                      key={item.id}
                                                      className={ROW}
                                                  >
                                                      <div className="min-w-0">
                                                          <p className="font-medium">
                                                              {formatDate(
                                                                  item.refundedOn,
                                                              )}{' '}
                                                              · {item.source}
                                                          </p>
                                                          <p className="mt-0.5 text-xs break-words text-muted-foreground">
                                                              {[
                                                                  item.method,
                                                                  item.reference &&
                                                                      `Ref. ${item.reference}`,
                                                                  item.createdBy &&
                                                                      `por ${item.createdBy}`,
                                                              ]
                                                                  .filter(
                                                                      Boolean,
                                                                  )
                                                                  .join(' · ')}
                                                          </p>
                                                          <p className="mt-1 text-xs break-words">
                                                              {item.reason}
                                                          </p>
                                                      </div>
                                                      <p className="font-medium tabular-nums">
                                                          {money(item.amount)}
                                                      </p>
                                                  </li>
                                              ))}
                                          </ul>
                                      ),
                                  },
                              ]
                            : []),
                        {
                            key: 'movimientos',
                            label: 'Movimientos',
                            icon: BookOpen,
                            count: movements.length,
                            content:
                                movements.length === 0 ? (
                                    <TabEmptyState
                                        icon={BookOpen}
                                        title="Sin movimientos"
                                        text="El ingreso se anota al confirmar el pago."
                                    />
                                ) : (
                                    <ul className={LIST}>
                                        {movements.map((item) => (
                                            <li key={item.id} className={ROW}>
                                                <div>
                                                    <p className="font-medium">
                                                        {item.typeLabel}
                                                    </p>
                                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                                        {formatDate(
                                                            item.occurredOn,
                                                        )}
                                                        {item.createdAt &&
                                                            ` · anotado el ${formatDateTime(item.createdAt)}`}
                                                    </p>
                                                </div>
                                                <p className="font-medium tabular-nums">
                                                    {formatCurrency(
                                                        item.amount,
                                                        item.currency,
                                                    )}
                                                </p>
                                            </li>
                                        ))}
                                    </ul>
                                ),
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={PAYMENT_EVENTS}
                                    emptyText="Aquí aparecerá cada operación sobre el pago."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}
