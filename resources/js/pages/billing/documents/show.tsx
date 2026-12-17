import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Ban,
    Download,
    Eye,
    History,
    LayoutList,
    Paperclip,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { DocumentBadge } from '@/components/billing/billing-badges';
import { InvoiceFileField } from '@/components/billing/file-field';
import { DOCUMENT_EVENTS } from '@/components/billing/history-events';
import { ConfirmAction } from '@/components/confirm-action';
import { DetailTabs } from '@/components/records/detail-tabs';
import { EntityDialog } from '@/components/records/entity-dialog';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { HistoryTab } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import { ReasonField } from '@/components/records/reason-field';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/format';
import { index as billing } from '@/routes/billing';
import {
    attach,
    file,
    index,
    show,
    voidMethod,
} from '@/routes/billing/documents';
import { show as showObligation } from '@/routes/billing/obligations';
import { show as showPayment } from '@/routes/billing/payments';
import { show as showClient } from '@/routes/clients';
import type { BillingDocumentDetail, HistoryEntry } from '@/types';

type Props = {
    document: BillingDocumentDetail;
    history: HistoryEntry[];
    can: { void: boolean; attach: boolean };
};

const NOTICE: Record<BillingDocumentDetail['type'], string> = {
    proforma:
        'Sin valor fiscal. Informa al cliente lo que debe pagar; no prueba un pago.',
    recibo: 'Sin valor fiscal. Deja constancia de un pago confirmado.',
    factura:
        'Registro de una factura emitida fuera del sistema. Anularla aquí no la anula ante Impuestos.',
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

export default function DocumentsShow({ document, history, can }: Props) {
    const title = document.fiscalNumber
        ? `Factura N.º ${document.fiscalNumber}`
        : document.typeLabel;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Pagos y facturación', href: billing() },
            { title: 'Documentos', href: index() },
            { title: document.code, href: show(document.id) },
        ],
    });

    const money = (value: number) => formatCurrency(value, document.currency);
    const adjusted = document.discount > 0 || document.tax > 0;
    const rows: [string, ReactNode][] = [
        ['Concepto', document.concept],
        [
            'Cuenta por cobrar',
            document.obligation && (
                <Link
                    href={showObligation(document.obligation.id)}
                    className={LINK}
                >
                    {document.obligation.code}
                </Link>
            ),
        ],
        [
            'Pago',
            document.payment && (
                <Link href={showPayment(document.payment.id)} className={LINK}>
                    {document.payment.code}
                </Link>
            ),
        ],
        ['Razón social del cliente', document.recipient.legal_name],
        ['NIT del cliente', document.recipient.tax_id],
        ...(adjusted
            ? ([
                  ['Subtotal', money(document.subtotal)],
                  ['Descuento', money(document.discount)],
                  ['Impuestos', money(document.tax)],
              ] as [string, ReactNode][])
            : []),
        [
            'Registrado por',
            document.createdBy &&
                `${document.createdBy}${document.createdAt ? `, ${formatDateTime(document.createdAt)}` : ''}`,
        ],
        [
            'Observaciones',
            document.notes && (
                <span className="whitespace-pre-line">{document.notes}</span>
            ),
        ],
    ];

    return (
        <>
            <Head title={`${document.code} · ${document.client.name}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {document.code}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {title}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Link
                                href={showClient(document.client.id)}
                                className={LINK}
                            >
                                {document.client.name}
                            </Link>
                        </p>
                        <div className="mt-2">
                            <DocumentBadge
                                status={document.status}
                                label={document.statusLabel}
                            />
                        </div>
                    </div>
                    <div className="flex shrink-0 flex-wrap gap-2">
                        {document.hasFile && (
                            <>
                                <Button asChild>
                                    <a
                                        href={file.url(document.id)}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <Eye />
                                        Ver PDF
                                    </a>
                                </Button>
                                <Button variant="outline" asChild>
                                    <a
                                        href={file.url(document.id, {
                                            query: { descargar: 1 },
                                        })}
                                        download
                                    >
                                        <Download />
                                        Descargar
                                    </a>
                                </Button>
                            </>
                        )}
                        {can.attach && (
                            <EntityDialog
                                trigger={
                                    <Button variant="outline">
                                        <Paperclip />
                                        Adjuntar PDF
                                    </Button>
                                }
                                title="Adjuntar la factura"
                                description="Se adjunta una sola vez y no se puede cambiar después."
                                submitLabel="Adjuntar"
                                form={attach.form(document.id)}
                            >
                                {(errors) => (
                                    <InvoiceFileField
                                        error={errors.file}
                                        required
                                    />
                                )}
                            </EntityDialog>
                        )}
                        {can.void && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        variant="ghost"
                                        className="text-destructive-foreground hover:bg-destructive/10"
                                    >
                                        <Ban />
                                        Anular
                                    </Button>
                                }
                                title={`Anular ${document.code}`}
                                description={
                                    document.type === 'factura'
                                        ? 'Solo anula este registro. Si la factura también debe anularse ante Impuestos, hazlo por tu vía habitual.'
                                        : 'El documento se conserva y su PDF dirá ANULADO. No cambia la cuenta ni el pago.'
                                }
                                confirmLabel="Anular documento"
                                form={voidMethod.form(document.id)}
                                destructive
                            >
                                {(errors) => <ReasonField errors={errors} />}
                            </ConfirmAction>
                        )}
                    </div>
                </header>

                <Notice>{NOTICE[document.type]}</Notice>

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-3"
                >
                    <KeyFact label="Total" value={money(document.total)} />
                    <KeyFact
                        label="Fecha de emisión"
                        value={formatDate(document.issuedOn)}
                    />
                    {document.type === 'recibo' ? (
                        <KeyFact
                            label="Pago"
                            value={document.payment?.code}
                            mono
                        />
                    ) : (
                        <KeyFact
                            label={
                                document.type === 'proforma'
                                    ? 'Válida hasta'
                                    : 'Vencimiento'
                            }
                            value={
                                document.dueOn
                                    ? formatDate(document.dueOn)
                                    : null
                            }
                        />
                    )}
                </section>

                <DetailTabs
                    label="Secciones del documento"
                    tabs={[
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: <DefinitionList rows={rows} />,
                        },
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={DOCUMENT_EVENTS}
                                    emptyText="Aquí aparecerá cada operación sobre el documento."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}
