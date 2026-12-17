import { Head, Link, router } from '@inertiajs/react';
import { FileText, Plus, Search, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { ProjectNav } from '@/components/projects/project-nav';
import {
    QuotationBadge,
    validityNote,
} from '@/components/projects/quotation-badge';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency, formatDate } from '@/lib/format';
import { index as projects } from '@/routes/projects';
import { create, index, show } from '@/routes/projects/quotations';
import type {
    Option,
    Paginated,
    QuotationFilters,
    QuotationItem,
    QuotationStatus,
} from '@/types';

type Props = {
    quotations: Paginated<QuotationItem>;
    filters: QuotationFilters;
    statusCounts: Record<QuotationStatus, number>;
    options: { statuses: Option<QuotationStatus>[]; clients: Option[] };
    can: { create: boolean };
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function QuotationsIndex({
    quotations,
    filters,
    statusCounts,
    options,
    can,
}: Props) {
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<QuotationFilters>) => {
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
                only: ['quotations', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = can.create && (
        <Button asChild>
            <Link href={create()}>
                <Plus />
                Nueva cotización
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Cotizaciones" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Sistemas a la medida"
                    title="Cotizaciones"
                    description="Propuestas con módulos y precios. Una aprobada se convierte en proyecto."
                    actions={createButton}
                />
                <ProjectNav />

                <StatusFilter
                    options={options.statuses}
                    counts={statusCounts}
                    value={filters.estado}
                    onChange={(estado) => apply({ estado })}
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
                                placeholder="Buscar por número, proyecto, cliente o NIT"
                                aria-label="Buscar cotizaciones"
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
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply({
                                            q: null,
                                            cliente: null,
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

                    {quotations.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <FileText className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay cotizaciones'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Prepara la primera propuesta para un cliente.'}
                            </p>
                            {!hasFilters && (
                                <div className="mt-2">{createButton}</div>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Cotización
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
                                            Válida hasta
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
                                    {quotations.data.map((item) => (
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
                                                        {item.projectName}
                                                    </span>
                                                    <span className="mt-0.5 block font-mono text-xs text-muted-foreground">
                                                        {item.reference}
                                                    </span>
                                                    <span className="mt-1.5 block sm:hidden">
                                                        <QuotationBadge
                                                            status={item.status}
                                                            label={
                                                                item.statusLabel
                                                            }
                                                        />
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.client.name}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap lg:table-cell">
                                                <time
                                                    dateTime={item.validUntil}
                                                >
                                                    {formatDate(
                                                        item.validUntil,
                                                    )}
                                                </time>
                                                {validityNote(item) && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {validityNote(item)}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right font-medium tabular-nums">
                                                {formatCurrency(
                                                    item.total,
                                                    item.currency,
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                <QuotationBadge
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

                    {quotations.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={quotations} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

QuotationsIndex.layout = {
    breadcrumbs: [
        { title: 'Sistemas a la medida', href: projects() },
        { title: 'Cotizaciones', href: index() },
    ],
};
