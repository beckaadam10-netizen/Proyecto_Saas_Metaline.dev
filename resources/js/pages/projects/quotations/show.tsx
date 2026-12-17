import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Files, History, LayoutList, ListOrdered } from 'lucide-react';
import { QUOTATION_EVENTS } from '@/components/projects/history-events';
import type { QuotationAbilities } from '@/components/projects/quotation-actions';
import { QuotationActions } from '@/components/projects/quotation-actions';
import {
    QuotationBadge,
    validityNote,
} from '@/components/projects/quotation-badge';
import { QuotationList } from '@/components/projects/quotation-list';
import { DetailTabs } from '@/components/records/detail-tabs';
import { DefinitionList, KeyFact } from '@/components/records/facts';
import { HistoryTab } from '@/components/records/history-tab';
import { Notice } from '@/components/records/notice';
import {
    formatCurrency,
    formatDate,
    formatDateTime,
    formatNumber,
} from '@/lib/format';
import { show as showClient } from '@/routes/clients';
import { index as projects, show as showProject } from '@/routes/projects';
import { index, show } from '@/routes/projects/quotations';
import type { HistoryEntry, QuotationDetail, QuotationItem } from '@/types';

type Props = {
    quotation: QuotationDetail;
    revisions: QuotationItem[];
    history: HistoryEntry[];
    can: QuotationAbilities;
};

const LINK = 'underline underline-offset-2 hover:text-foreground';

export default function QuotationsShow({
    quotation,
    revisions,
    history,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sistemas a la medida', href: projects() },
            { title: 'Cotizaciones', href: index() },
            { title: quotation.reference, href: show(quotation.id) },
        ],
    });

    const longText = (text: string | null) =>
        text && <span className="whitespace-pre-line">{text}</span>;

    return (
        <>
            <Head title={`${quotation.reference} · ${quotation.projectName}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                    <div className="min-w-0">
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            {quotation.reference}
                        </p>
                        <h1 className="mt-1 text-2xl font-semibold tracking-tight break-words">
                            {quotation.projectName}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Link
                                href={showClient(quotation.client.id)}
                                className={LINK}
                            >
                                {quotation.client.name}
                            </Link>
                            {quotation.project && (
                                <>
                                    {' · '}
                                    <Link
                                        href={showProject(quotation.project.id)}
                                        className={LINK}
                                    >
                                        Proyecto {quotation.project.code}
                                    </Link>
                                </>
                            )}
                        </p>
                        <div className="mt-2">
                            <QuotationBadge
                                status={quotation.status}
                                label={quotation.statusLabel}
                            />
                        </div>
                    </div>
                    <QuotationActions
                        key={quotation.status}
                        quotation={quotation}
                        can={can}
                    />
                </header>

                <StatusNotice quotation={quotation} canConvert={can.convert} />

                <section
                    aria-label="Datos clave"
                    className="grid gap-3 sm:grid-cols-3"
                >
                    <KeyFact
                        label="Total"
                        value={formatCurrency(
                            quotation.total,
                            quotation.currency,
                        )}
                    />
                    <KeyFact
                        label="Enviada"
                        value={
                            quotation.issuedOn
                                ? formatDate(quotation.issuedOn)
                                : 'Todavía no'
                        }
                    />
                    <KeyFact
                        label="Válida hasta"
                        value={formatDate(quotation.validUntil)}
                        hint={validityNote(quotation) ?? undefined}
                    />
                </section>

                <DetailTabs
                    label="Secciones de la cotización"
                    tabs={[
                        {
                            key: 'detalle',
                            label: 'Detalle',
                            icon: ListOrdered,
                            count: quotation.items.length,
                            content: <ItemsTab quotation={quotation} />,
                        },
                        {
                            key: 'datos',
                            label: 'Datos',
                            icon: LayoutList,
                            content: (
                                <DefinitionList
                                    rows={[
                                        [
                                            'Tipo de sistema',
                                            quotation.systemTypeLabel,
                                        ],
                                        [
                                            'Preparada por',
                                            quotation.createdBy &&
                                                `${quotation.createdBy}${quotation.createdAt ? `, ${formatDateTime(quotation.createdAt)}` : ''}`,
                                        ],
                                        [
                                            'Descripción',
                                            longText(quotation.description),
                                        ],
                                        [
                                            'Condiciones comerciales',
                                            longText(quotation.terms),
                                        ],
                                        [
                                            'Observaciones internas',
                                            longText(quotation.notes),
                                        ],
                                    ]}
                                />
                            ),
                        },
                        ...(revisions.length > 1
                            ? [
                                  {
                                      key: 'revisiones',
                                      label: 'Revisiones',
                                      icon: Files,
                                      count: revisions.length,
                                      content: (
                                          <QuotationList
                                              items={revisions}
                                              currentId={quotation.id}
                                          />
                                      ),
                                  },
                              ]
                            : []),
                        {
                            key: 'historial',
                            label: 'Historial',
                            icon: History,
                            count: history.length,
                            content: (
                                <HistoryTab
                                    items={history}
                                    events={QUOTATION_EVENTS}
                                    emptyText="Aquí aparecerá cada operación sobre la cotización."
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

function StatusNotice({
    quotation,
    canConvert,
}: {
    quotation: QuotationDetail;
    canConvert: boolean;
}) {
    const decided = quotation.decidedOn
        ? ` el ${formatDate(quotation.decidedOn)}${quotation.decidedBy ? `, registrado por ${quotation.decidedBy}` : ''}`
        : '';
    const note = quotation.decisionNote ? ` “${quotation.decisionNote}”` : '';
    const text: Partial<Record<QuotationDetail['status'], string>> = {
        enviada: 'Esperando la respuesta del cliente.',
        vencida:
            'Pasó su fecha de validez sin respuesta. Para aprobarla, crea una revisión con una fecha nueva.',
        aprobada: `Aprobada${decided}.${note}${canConvert ? ' Ya puedes convertirla en proyecto.' : ''}`,
        rechazada: `Rechazada${decided}.${note}`,
        reemplazada:
            'Hay una revisión más reciente: mírala en la pestaña Revisiones.',
    };
    const message = text[quotation.status];

    return message ? <Notice>{message}</Notice> : null;
}

function ItemsTab({ quotation }: { quotation: QuotationDetail }) {
    const money = (value: number) => formatCurrency(value, quotation.currency);
    const totals: [string, string][] = [
        ...(quotation.discount > 0 || quotation.tax > 0
            ? ([['Subtotal', money(quotation.subtotal)]] as [string, string][])
            : []),
        ...(quotation.discount > 0
            ? ([['Descuento', `- ${money(quotation.discount)}`]] as [
                  string,
                  string,
              ][])
            : []),
        ...(quotation.tax > 0
            ? ([
                  [
                      `Impuestos (${formatNumber(quotation.taxRate)} %)`,
                      money(quotation.tax),
                  ],
              ] as [string, string][])
            : []),
    ];

    return (
        <div className="overflow-hidden rounded-xl border border-border bg-card">
            <div className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b border-border text-left text-xs text-muted-foreground">
                            <th scope="col" className="px-5 py-2.5 font-medium">
                                Descripción
                            </th>
                            <th
                                scope="col"
                                className="hidden px-5 py-2.5 text-right font-medium sm:table-cell"
                            >
                                Cantidad
                            </th>
                            <th
                                scope="col"
                                className="hidden px-5 py-2.5 text-right font-medium sm:table-cell"
                            >
                                Precio unitario
                            </th>
                            <th
                                scope="col"
                                className="px-5 py-2.5 text-right font-medium"
                            >
                                Importe
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-border">
                        {quotation.items.map((item) => (
                            <tr key={item.id}>
                                <td className="px-5 py-3">
                                    {item.module && (
                                        <span className="block text-xs text-muted-foreground">
                                            {item.module}
                                        </span>
                                    )}
                                    <span className="whitespace-pre-line">
                                        {item.description}
                                    </span>
                                    <span className="mt-0.5 block text-xs text-muted-foreground sm:hidden">
                                        {formatNumber(item.quantity)} ×{' '}
                                        {money(item.unitPrice)}
                                    </span>
                                </td>
                                <td className="hidden px-5 py-3 text-right tabular-nums sm:table-cell">
                                    {formatNumber(item.quantity)}
                                </td>
                                <td className="hidden px-5 py-3 text-right tabular-nums sm:table-cell">
                                    {money(item.unitPrice)}
                                </td>
                                <td className="px-5 py-3 text-right tabular-nums">
                                    {money(item.amount)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <dl className="ml-auto grid max-w-sm grid-cols-2 gap-y-1.5 border-t border-border px-5 py-4 text-sm">
                {totals.map(([label, value]) => (
                    <div key={label} className="contents">
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="text-right tabular-nums">{value}</dd>
                    </div>
                ))}
                <dt className="font-semibold">Total</dt>
                <dd className="text-right font-semibold tabular-nums">
                    {money(quotation.total)}
                </dd>
            </dl>
        </div>
    );
}
