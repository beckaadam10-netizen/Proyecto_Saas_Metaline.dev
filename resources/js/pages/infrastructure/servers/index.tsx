import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    OctagonAlert,
    Plus,
    Search,
    Server as ServerIcon,
    X,
} from 'lucide-react';
import {
    ServerBadge,
    resourcesText,
} from '@/components/infrastructure/server-badges';
import { ServerDialog } from '@/components/infrastructure/server-dialog';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency, formatDate } from '@/lib/format';
import { index, show } from '@/routes/infrastructure/servers';
import type {
    Option,
    Paginated,
    Server,
    ServerFormOptions,
    ServerOptions,
    ServerStatus,
} from '@/types';

type Filters = {
    q: string | null;
    estado: ServerStatus | null;
    modalidad: string | null;
    proveedor: number | null;
    renuevan: 'pronto' | null;
};

type Props = {
    servers: Paginated<Server>;
    filters: Filters;
    statusCounts: Record<ServerStatus, number>;
    renewingSoon: number;
    options: ServerOptions & { allProviders: Option[] };
    /** null si el usuario no puede registrar servidores. */
    form: ServerFormOptions | null;
    withCost: boolean;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function ServersIndex({
    servers,
    filters,
    statusCounts,
    renewingSoon,
    options,
    form,
    withCost,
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
                only: ['servers', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && (
        <ServerDialog
            options={form}
            withCost={withCost}
            trigger={
                <Button>
                    <Plus />
                    Nuevo servidor
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Servidores" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Servidores"
                    description="Inventario de servidores, VPS e instancias. El estado lo registra el equipo: todavía no hay monitoreo automático."
                    actions={createButton}
                />

                {renewingSoon > 0 && filters.renuevan === null && (
                    <Notice icon={CalendarClock}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {renewingSoon === 1
                                ? '1 servidor se renueva en los próximos 30 días o tiene la renovación vencida.'
                                : `${renewingSoon} servidores se renuevan en los próximos 30 días o tienen la renovación vencida.`}
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    apply({ renuevan: 'pronto', estado: null })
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
                    onChange={(estado) => apply({ estado, renuevan: null })}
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
                                placeholder="Buscar por código, nombre, IP, región o cliente"
                                aria-label="Buscar servidores"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Cualquier modalidad"
                                items={options.modes}
                                value={filters.modalidad}
                                onChange={(modalidad) => apply({ modalidad })}
                            />
                            <FilterSelect
                                all="Todos los proveedores"
                                items={options.allProviders}
                                value={filters.proveedor}
                                onChange={(value) =>
                                    apply({
                                        proveedor: value ? Number(value) : null,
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
                                            estado: null,
                                            modalidad: null,
                                            proveedor: null,
                                            renuevan: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {servers.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <ServerIcon className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay servidores'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra los servidores donde se instalan los productos y sistemas.'}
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
                                            Servidor
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Proveedor
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden xl:table-cell ${HEADER}`}
                                        >
                                            Recursos
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Renovación
                                        </th>
                                        {withCost && (
                                            <th
                                                scope="col"
                                                className={`hidden text-right lg:table-cell ${HEADER}`}
                                            >
                                                Costo mensual
                                            </th>
                                        )}
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {servers.data.map((item) => (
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
                                                        {item.name}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                                        <span className="font-mono">
                                                            {item.code}
                                                        </span>
                                                        {` · ${item.modeLabel}`}
                                                        {item.client &&
                                                            ` para ${item.client.name}`}
                                                        {item.publicIp && (
                                                            <span className="font-mono">
                                                                {` · ${item.publicIp}`}
                                                            </span>
                                                        )}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.provider?.name ?? (
                                                    <span className="text-muted-foreground">
                                                        Propio
                                                    </span>
                                                )}
                                                <span className="block text-xs text-muted-foreground">
                                                    {[
                                                        item.typeLabel,
                                                        item.region,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 text-muted-foreground xl:table-cell">
                                                {resourcesText(item) ?? '—'}
                                                <span className="block text-xs">
                                                    {item.installationsCount ===
                                                    1
                                                        ? '1 instalación'
                                                        : `${item.installationsCount} instalaciones`}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap lg:table-cell">
                                                {item.renewsOn ? (
                                                    <span
                                                        className={
                                                            item.renewsSoon
                                                                ? 'font-medium text-amber-700 dark:text-amber-300'
                                                                : undefined
                                                        }
                                                    >
                                                        {formatDate(
                                                            item.renewsOn,
                                                        )}
                                                    </span>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            {withCost && (
                                                <td className="hidden px-4 py-3 text-right tabular-nums lg:table-cell">
                                                    {item.monthlyCost !==
                                                        null && item.currency
                                                        ? formatCurrency(
                                                              item.monthlyCost,
                                                              item.currency,
                                                          )
                                                        : '—'}
                                                </td>
                                            )}
                                            <td className="px-4 py-3">
                                                <ServerBadge
                                                    status={item.status}
                                                    label={item.statusLabel}
                                                />
                                                {item.openIncidents > 0 && (
                                                    <span className="mt-1 flex items-center gap-1 text-xs text-destructive-foreground">
                                                        <OctagonAlert className="size-3.5" />
                                                        {item.openIncidents ===
                                                        1
                                                            ? '1 incidencia abierta'
                                                            : `${item.openIncidents} incidencias abiertas`}
                                                    </span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {servers.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={servers} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ServersIndex.layout = {
    breadcrumbs: [{ title: 'Servidores', href: index() }],
};
