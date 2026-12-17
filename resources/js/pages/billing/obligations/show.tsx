import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Ban,
    Banknote,
    Clock,
    FileText,
    History,
    LayoutList,
    Pencil,
    Wallet,
} from 'lucide-react';
import {
    ObligationBadge,
    PaymentBadge,
} from '@/components/billing/billing-badges';
import { DocumentList } from '@/components/billing/document-list';
import { dueNote } from '@/components/billing/due-cell';
import { OBLIGATION_EVENTS } from '@/components/billing/history-events';
import { ObligationFields } from '@/components/billing/obligation-fields';
import { ConfirmAction } from '@/components/confirm-action';
import { DetailTabs } from '@/components/records/detail-tabs';
import { EntityDialog } from '@/components/records/entity-dialog';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { FormField } from '@/components/records/form-field';
import { HistoryTab } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import { ReasonField } from '@/components/records/reason-field';
import { RecordError } from '@/components/records/record-error';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
    formatCurrency,
    formatDate,
    formatDateTime,
    todayIsoDate,
} from '@/lib/format';
import { index as billing } from '@/routes/billing';
import { proforma as createProforma } from '@/routes/billing/documents';
import { create as createInvoice } from '@/routes/billing/documents/invoices';
import { cancel, index, show, update } from '@/routes/billing/obligations';
import {
    create as createPayment,
    show as showPayment,
} from '@/routes/billing/payments';
import { show as showClient } from '@/routes/clients';
import { show as showProject } from '@/routes/projects';
import { show as showSubscription } from '@/routes/subscriptions';
import type {
    BillingDocumentItem,
    HistoryEntry,
    ObligationDetail,
    ObligationPayment,
    Option,
} from '@/types';

type Props = {
    obligation: ObligationDetail;
    payments: ObligationPayment[];
    pendingPayments: number;
    documents: BillingDocumentItem[];
    history: HistoryEntry[];
    options: { serviceTypes: Option[] };
    can: {
        update: boolean;
        cancel: boolean;
        registerPayment: boolean;
        proforma: boolean;
        invoice: boolean;
    };
};

export default function ObligationsShow({
    obligation,
    payments,
    pendingPayments,
    documents,
    history,
    options,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Pagos y facturación', href: billing() },
            { title: 'Cuentas por cobrar', href: index() },
            { title: obligation.code, href: show(obligation.id) },
        ],
    });

    const money = (value: number) => formatCurrency(value, obligation.currency);

    return (
        <>
            <Head title={`${obligation.code} · ${obligation.client.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {obligation.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {obligation.concept}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Link
                                href={showClient(obligation.client.id)}
                                className="underline underline-offset-2 hover:text-foreground"
                            >
                                {obligation.client.name}
                            </Link>
                            {obligation.origin && (
                                <>
                                    {' · '}
                                    <Link
                                        href={
                                            obligation.origin.kind ===
                                            'proyecto'
                                                ? showProject(
                                                      obligation.origin.id,
                                                  )
                                                : showSubscription(
                                                      obligation.origin.id,
                                                  )
                                        }
                                        className="underline underline-offset-2 hover:text-foreground"
                                    >
                                        {obligation.origin.kind === 'proyecto'
                                            ? 'Proyecto'
                                            : 'Suscripción'}{' '}
                                        {obligation.origin.code}
                                    </Link>
                                </>
                            )}
                        </p>
                        <div className="mt-2">
                            <ObligationBadge
                                status={obligation.status}
                                label={obligation.statusLabel}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {can.registerPayment && (
                            <Button asChild>
                                <Link
                                    href={createPayment({
                                        query: {
                                            cuenta: String(obligation.id),
                                        },
                                    })}
                                >
                                    <Banknote />
                                    Registrar pago
                                </Link>
                            </Button>
                        )}
                        {can.update && (
                            <EntityDialog
                                trigger={
                                    <Button variant="outline">
                                        <Pencil />
                                        Editar
                                    </Button>
                                }
                                title="Corregir la cuenta"
                                description="Los cambios quedan en el historial, con el valor anterior."
                                submitLabel="Guardar cambios"
                                form={update.form(obligation.id)}
                            >
                                {(errors) => (
                                    <>
                                        <ObligationFields
                                            errors={errors}
                                            serviceTypes={options.serviceTypes}
                                            minDue={obligation.issuedOn}
                                            obligation={obligation}
                                        />
                                        <RecordError errors={errors} />
                                    </>
                                )}
                            </EntityDialog>
                        )}
                        {can.cancel && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        variant="ghost"
                                        className="text-destructive-foreground hover:bg-destructive/10"
                                    >
                                        <Ban />
                                        Cancelar cuenta
                                    </Button>
                                }
                                title="Cancelar cuenta por cobrar"
                                description="El cliente dejará de deber este importe. Es definitivo, pero la cuenta y su historial se conservan."
                                confirmLabel="Cancelar cuenta"
                                form={cancel.form(obligation.id)}
                                destructive
                            >
                                {(errors) => <ReasonField errors={errors} />}
                            </ConfirmAction>
                        )}
                    </div>
                </header>

                {pendingPayments > 0 && (
                    <Notice icon={Clock}>
                        {pendingPayments === 1
                            ? 'Hay 1 pago por confirmar.'
                            : `Hay ${pendingPayments} pagos por confirmar.`}{' '}
                        El saldo no baja hasta que se confirme.
                    </Notice>
                )}

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact label="Importe" value={money(obligation.amount)} />
                    <KeyFact
                        label="Pagado y confirmado"
                        value={money(obligation.paid)}
                    />
                    <KeyFact label="Saldo" value={money(obligation.balance)} />
                    <KeyFact
                        label="Vencimiento"
                        value={formatDate(obligation.dueOn)}
                        hint={dueNote(obligation) ?? undefined}
                    />
                </section>

                <DetailTabs
                    label="Secciones de la cuenta"
                    tabs={[
                        {
                            key: 'pagos',
                            label: 'Pagos',
                            icon: Wallet,
                            count: payments.length,
                            content: (
                                <PaymentsTab
                                    items={payments}
                                    currency={obligation.currency}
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
                                    emptyText="Aquí aparecerán las proformas y facturas de esta cuenta."
                                    actions={
                                        (can.proforma || can.invoice) && (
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
                                                                        cuenta: String(
                                                                            obligation.id,
                                                                        ),
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            Registrar factura
                                                        </Link>
                                                    </Button>
                                                )}
                                                {can.proforma && (
                                                    <ProformaDialog
                                                        obligation={obligation}
                                                    />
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
                                        ['Cliente', obligation.client.name],
                                        [
                                            'Tipo de servicio',
                                            obligation.serviceTypeLabel,
                                        ],
                                        [
                                            'Fecha de emisión',
                                            formatDate(obligation.issuedOn),
                                        ],
                                        [
                                            'Registrada por',
                                            obligation.createdBy &&
                                                `${obligation.createdBy}${obligation.createdAt ? `, ${formatDateTime(obligation.createdAt)}` : ''}`,
                                        ],
                                        [
                                            'Descripción',
                                            obligation.description && (
                                                <span className="whitespace-pre-line">
                                                    {obligation.description}
                                                </span>
                                            ),
                                        ],
                                    ]}
                                />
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
                                    events={OBLIGATION_EVENTS}
                                    emptyText="Aquí aparecerá cada cambio de la cuenta."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function ProformaDialog({ obligation }: { obligation: ObligationDetail }) {
    const today = todayIsoDate();

    return (
        <EntityDialog
            trigger={<Button size="sm">Generar proforma</Button>}
            title="Generar proforma"
            description={`Pide al cliente el saldo actual, ${formatCurrency(obligation.balance, obligation.currency)}. Si ya había una proforma vigente, esta la reemplaza.`}
            submitLabel="Generar proforma"
            form={createProforma.form(obligation.id)}
        >
            {(errors) => (
                <div className="space-y-5">
                    <FormField
                        id="proforma_due_on"
                        label="Válida hasta"
                        error={errors.due_on}
                    >
                        <Input
                            id="proforma_due_on"
                            name="due_on"
                            type="date"
                            min={today}
                            defaultValue={
                                obligation.dueOn >= today
                                    ? obligation.dueOn
                                    : undefined
                            }
                        />
                    </FormField>
                    <FormField
                        id="proforma_notes"
                        label="Observaciones para el cliente"
                        error={errors.notes}
                        hint="Aparecen en el PDF. Por ejemplo, cómo puede pagar."
                    >
                        <Textarea
                            id="proforma_notes"
                            name="notes"
                            rows={3}
                            maxLength={500}
                        />
                    </FormField>
                    <RecordError errors={errors} />
                </div>
            )}
        </EntityDialog>
    );
}

function PaymentsTab({
    items,
    currency,
}: {
    items: ObligationPayment[];
    currency: string;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Wallet}
                title="Sin pagos"
                text="Aquí aparecerán los pagos aplicados a esta cuenta."
            />
        );
    }

    return (
        <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
            {items.map((item) => (
                <li
                    key={item.id}
                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm"
                >
                    <div className="min-w-0">
                        <Link
                            href={showPayment(item.id)}
                            className="font-medium hover:underline"
                        >
                            {formatDate(item.paidOn)} · {item.method}
                        </Link>
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            <span className="font-mono">{item.code}</span>
                            {item.reference && ` · Ref. ${item.reference}`}
                        </p>
                    </div>
                    <div className="flex items-center gap-4">
                        <PaymentBadge
                            status={item.status}
                            label={item.statusLabel}
                        />
                        <div className="text-right tabular-nums">
                            <p
                                className={
                                    item.counts
                                        ? 'font-medium'
                                        : 'text-muted-foreground'
                                }
                            >
                                {formatCurrency(item.applied, currency)}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {item.refunded > 0
                                    ? `${formatCurrency(item.refunded, currency)} reembolsado`
                                    : !item.counts && 'No baja el saldo'}
                            </p>
                        </div>
                    </div>
                </li>
            ))}
        </ul>
    );
}
