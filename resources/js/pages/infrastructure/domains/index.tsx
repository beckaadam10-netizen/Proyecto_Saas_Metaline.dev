import { Head, Link, router } from '@inertiajs/react';
import { CalendarClock, Globe, Plus, Search, X } from 'lucide-react';
import {
    DomainBadge,
    ExpiryCell,
} from '@/components/infrastructure/domain-badges';
import { DomainDialog } from '@/components/infrastructure/domain-dialog';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { index, show } from '@/routes/infrastructure/domains';
import type {
    Domain,
    DomainFormOptions,
    DomainKind,
    DomainStatus,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    q: string | null;
    estado: DomainStatus | null;
    tipo: DomainKind | null;
    atencion: '1' | null;
};

type Props = {
    domains: Paginated<Domain>;
    filters: Filters;
    statusCounts: Record<DomainStatus, number>;
    /** Dominios o certificados vencidos o por vencer. */
    attention: number;
    /** Días de aviso, según los umbrales del monitoreo. */
    noticeDays: number;
    options: { statuses: Option<DomainStatus>[]; kinds: Option<DomainKind>[] };
    /** null si el usuario no puede registrar dominios. */
    form: DomainFormOptions | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function DomainsIndex({
    domains,
    filters,
    statusCounts,
    attention,
    noticeDays,
    options,
    form,
}: Props) {
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<Filters>) => {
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
                only: ['domains', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && (
        <DomainDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Registrar dominio
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Dominios" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Dominios"
                    description="Dominios y subdominios de Metaline y sus clientes, con su vencimiento y su certificado SSL. El monitoreo actualiza la fecha del certificado; el resto lo anota el equipo."
                    actions={createButton}
                />

                {attention > 0 && filters.atencion === null && (
                    <Notice icon={CalendarClock}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {attention === 1
                                ? `1 dominio tiene el registro o el certificado SSL vencido, o le vence dentro de ${noticeDays} días.`
                                : `${attention} dominios tienen el registro o el certificado SSL vencido, o les vence dentro de ${noticeDays} días.`}
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    apply({ atencion: '1', estado: null })
                                }
                            >
                                Ver cuáles
                            </Button>
                        </span>
                    </Notice>
                )}

                <StatusFilter
                    options={options.statuses}
                    counts={statusCounts}
                    value={filters.estado}
                    onChange={(estado) => apply({ estado, atencion: null })}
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
                                placeholder="Buscar por dominio, cliente o instalación"
                                aria-label="Buscar dominios"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Dominios y subdominios"
                                items={options.kinds}
                                value={filters.tipo}
                                onChange={(tipo) =>
                                    apply({ tipo: tipo as DomainKind | null })
                                }
                            />
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply({
                                            q: null,
                                            estado: null,
                                            tipo: null,
                                            atencion: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {domains.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Globe className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay dominios'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra los dominios para saber cuándo vencen ellos y sus certificados.'}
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
                                            Dominio
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Cliente
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Vence
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Certificado SSL
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {domains.data.map((item) => (
                                        <tr
                                            key={item.id}
                                            className="group hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={show(item.id)}
                                                    className="block outline-none"
                                                >
                                                    <span className="block font-medium break-all group-focus-within:underline group-hover:underline">
                                                        {item.name}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                                        {[
                                                            item.kindLabel,
                                                            item.registrar
                                                                ?.name,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' · ')}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                {item.client?.name ??
                                                    'Metaline'}
                                                {item.installation && (
                                                    <span className="block font-mono text-xs text-muted-foreground">
                                                        {item.installation.code}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                                                <ExpiryCell
                                                    date={item.expiresOn}
                                                    state={item.expiryState}
                                                    days={item.daysLeft}
                                                />
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap md:table-cell">
                                                <ExpiryCell
                                                    date={item.sslExpiresOn}
                                                    state={item.sslState}
                                                    days={item.sslDaysLeft}
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                <DomainBadge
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

                    {domains.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={domains} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

DomainsIndex.layout = {
    breadcrumbs: [{ title: 'Dominios', href: index() }],
};
