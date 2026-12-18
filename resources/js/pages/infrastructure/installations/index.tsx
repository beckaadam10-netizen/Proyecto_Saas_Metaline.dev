import { Head, Link, router } from '@inertiajs/react';
import { Boxes, Plus, Search, X } from 'lucide-react';
import { InfrastructureNav } from '@/components/infrastructure/infrastructure-nav';
import { InstallationBadge } from '@/components/infrastructure/installation-badge';
import { InstallationDialog } from '@/components/infrastructure/installation-dialog';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { index as infrastructure } from '@/routes/infrastructure';
import { index, show } from '@/routes/infrastructure/installations';
import { show as showServer } from '@/routes/infrastructure/servers';
import type {
    Installation,
    InstallationFormOptions,
    InstallationKind,
    InstallationOptions,
    InstallationStatus,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    q: string | null;
    estado: InstallationStatus | null;
    tipo: InstallationKind | null;
    servidor: number | null;
};

type Props = {
    installations: Paginated<Installation>;
    filters: Filters;
    statusCounts: Record<InstallationStatus, number>;
    options: InstallationOptions & { allServers: Option[] };
    /** null si el usuario no puede registrar instalaciones. */
    form: InstallationFormOptions | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function InstallationsIndex({
    installations,
    filters,
    statusCounts,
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
                only: ['installations', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && (
        <InstallationDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Nueva instalación
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Instalaciones" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura Cloud"
                    title="Instalaciones"
                    description="Cada instancia independiente de un producto o sistema para un cliente, con su servidor, dominio y base de datos. No es la suscripción: es el recurso técnico."
                    actions={createButton}
                />
                <InfrastructureNav />

                <StatusFilter
                    options={options.allStatuses}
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
                                placeholder="Buscar por código, dominio, base de datos, cliente, producto o proyecto"
                                aria-label="Buscar instalaciones"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Productos y sistemas"
                                items={options.kinds}
                                value={filters.tipo}
                                onChange={(tipo) =>
                                    apply({
                                        tipo: tipo as InstallationKind | null,
                                    })
                                }
                            />
                            <FilterSelect
                                all="Todos los servidores"
                                items={options.allServers}
                                value={filters.servidor}
                                onChange={(value) =>
                                    apply({
                                        servidor: value ? Number(value) : null,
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
                                            tipo: null,
                                            servidor: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {installations.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Boxes className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay instalaciones'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra cada instalación de un producto SaaS o de un sistema a la medida.'}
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
                                            Instalación
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Producto o sistema
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Servidor
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden xl:table-cell ${HEADER}`}
                                        >
                                            Versión
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {installations.data.map((item) => (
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
                                                        {item.client.name}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                                        <span className="font-mono">
                                                            {item.code}
                                                        </span>
                                                        {item.domain &&
                                                            ` · ${item.domain}`}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.target.name}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.kindLabel} ·{' '}
                                                    {item.environmentLabel}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                {item.server ? (
                                                    <Link
                                                        href={showServer(
                                                            item.server.id,
                                                        )}
                                                        className="hover:underline"
                                                    >
                                                        {item.server.name}
                                                        <span className="block text-xs text-muted-foreground">
                                                            {
                                                                item.server
                                                                    .modeLabel
                                                            }
                                                        </span>
                                                    </Link>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        Sin asignar
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 font-mono text-xs xl:table-cell">
                                                {item.version ?? (
                                                    <span className="font-sans text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <InstallationBadge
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

                    {installations.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={installations} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

InstallationsIndex.layout = {
    breadcrumbs: [
        { title: 'Infraestructura Cloud', href: infrastructure() },
        { title: 'Instalaciones', href: index() },
    ],
};
