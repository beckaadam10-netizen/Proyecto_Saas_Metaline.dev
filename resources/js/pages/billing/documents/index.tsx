import { Head, Link, router } from '@inertiajs/react';
import { FileText, Plus, Search, X } from 'lucide-react';
import { DocumentBadge } from '@/components/billing/billing-badges';
import { BillingNav } from '@/components/billing/billing-nav';
import { IssuerDialog } from '@/components/billing/issuer-dialog';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency, formatDate } from '@/lib/format';
import { index as billing } from '@/routes/billing';
import { index, show } from '@/routes/billing/documents';
import { create as createInvoice } from '@/routes/billing/documents/invoices';
import type {
    BillingDocumentItem,
    BillingIssuer,
    DocumentFilters,
    DocumentType,
    Option,
    Paginated,
} from '@/types';

type Props = {
    documents: Paginated<BillingDocumentItem>;
    filters: DocumentFilters;
    typeCounts: Record<DocumentType, number>;
    options: { types: Option<DocumentType>[]; clients: Option[] };
    issuer: BillingIssuer;
    can: { create: boolean; updateIssuer: boolean };
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function DocumentsIndex({
    documents,
    filters,
    typeCounts,
    options,
    issuer,
    can,
}: Props) {
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<DocumentFilters>) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...changes })
                .filter(([, value]) => value)
                .map(([key, value]) => [key, String(value)]),
        );

        router.get(
            index.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['documents', 'filters', 'typeCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="Documentos" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Documentos"
                    description="Proformas y recibos sin valor fiscal, y las facturas que emites fuera del sistema."
                    actions={
                        <>
                            {can.updateIssuer && (
                                <IssuerDialog issuer={issuer} />
                            )}
                            {can.create && (
                                <Button asChild>
                                    <Link href={createInvoice()}>
                                        <Plus />
                                        Registrar factura
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />
                <BillingNav />

                {!issuer.tax_id && (
                    <Notice>
                        Tus proformas y recibos saldrán sin NIT.{' '}
                        {can.updateIssuer
                            ? 'Complétalo en “Datos de tu empresa”.'
                            : 'Un administrador puede completarlo.'}
                    </Notice>
                )}

                <StatusFilter
                    options={options.types}
                    counts={typeCounts}
                    value={filters.tipo}
                    onChange={(tipo) => apply({ tipo })}
                />

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <div className="flex flex-col gap-3 border-b border-border p-4 xl:flex-row">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por código, número de factura, concepto o cliente"
                                aria-label="Buscar documentos"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Todos los clientes"
                                items={options.clients}
                                value={filters.cliente}
                                onChange={(value) =>
                                    apply({
                                        cliente: value ? Number(value) : null,
                                    })
                                }
                            />
                            <FilterSelect
                                all="Vigentes y anulados"
                                items={[
                                    {
                                        value: 'vigentes',
                                        label: 'Solo vigentes',
                                    },
                                    {
                                        value: 'anulados',
                                        label: 'Solo anulados',
                                    },
                                ]}
                                value={filters.estado}
                                onChange={(estado) =>
                                    apply({
                                        estado: estado as DocumentFilters['estado'],
                                    })
                                }
                            />
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply({
                                            q: null,
                                            cliente: null,
                                            tipo: null,
                                            estado: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {documents.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <FileText className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay documentos'}
                            </p>
                            <p className="max-w-md text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'La proforma se genera desde una cuenta por cobrar, y el recibo, desde un pago confirmado.'}
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Documento
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Cliente
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Emisión
                                        </th>
                                        <th
                                            scope="col"
                                            className={`text-right ${HEADER}`}
                                        >
                                            Total
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {documents.data.map((item) => (
                                        <tr
                                            key={item.id}
                                            className="group hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={show(item.id)}
                                                    className="block outline-none"
                                                >
                                                    <span className="block font-medium group-focus-within:underline group-hover:underline">
                                                        {item.typeLabel}
                                                        {item.fiscalNumber &&
                                                            ` N.º ${item.fiscalNumber}`}
                                                    </span>
                                                    <span className="mt-0.5 block font-mono text-xs text-muted-foreground">
                                                        {item.code}
                                                    </span>
                                                    <span className="mt-1 block text-xs text-muted-foreground md:hidden">
                                                        {item.client.name}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.client.name}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.concept}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap lg:table-cell">
                                                <time dateTime={item.issuedOn}>
                                                    {formatDate(item.issuedOn)}
                                                </time>
                                            </td>
                                            <td className="px-4 py-3 text-right font-medium tabular-nums">
                                                {formatCurrency(
                                                    item.total,
                                                    item.currency,
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                <DocumentBadge
                                                    status={item.status}
                                                    label={item.statusLabel}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {documents.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={documents} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

DocumentsIndex.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: billing() },
        { title: 'Documentos', href: index() },
    ],
};
