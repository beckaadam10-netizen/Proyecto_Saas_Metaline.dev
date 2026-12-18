import { Head, Link, router } from '@inertiajs/react';
import { Database as DatabaseIcon, Plus, Search, X } from 'lucide-react';
import { DatabaseBadge } from '@/components/infrastructure/database-badge';
import { DatabaseDialog } from '@/components/infrastructure/database-dialog';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDate, formatMegabytes } from '@/lib/format';
import { index, show } from '@/routes/infrastructure/databases';
import type {
    Database,
    DatabaseFormOptions,
    DatabaseStatus,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    q: string | null;
    estado: DatabaseStatus | null;
    motor: string | null;
    servidor: string | null;
};

type Props = {
    databases: Paginated<Database>;
    filters: Filters;
    statusCounts: Record<DatabaseStatus, number>;
    options: {
        statuses: Option<DatabaseStatus>[];
        engines: Option[];
        servers: Option[];
    };
    /** null si el usuario no puede registrar bases de datos. */
    form: DatabaseFormOptions | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function DatabasesIndex({
    databases,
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
                only: ['databases', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && (
        <DatabaseDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Registrar base de datos
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Bases de datos" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Bases de datos"
                    description="Bases de datos de las instalaciones de Metaline y sus clientes. Es un inventario: el panel no se conecta a ellas ni guarda sus contraseñas."
                    actions={createButton}
                />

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
                                placeholder="Buscar por nombre, cliente, servidor o instalación"
                                aria-label="Buscar bases de datos"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Todos los motores"
                                items={options.engines}
                                value={filters.motor}
                                onChange={(motor) => apply({ motor })}
                            />
                            <FilterSelect
                                all="Todos los servidores"
                                items={options.servers}
                                value={filters.servidor}
                                onChange={(servidor) => apply({ servidor })}
                            />
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply({
                                            q: null,
                                            estado: null,
                                            motor: null,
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

                    {databases.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <DatabaseIcon className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay bases de datos'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra las bases de datos para saber qué motor usan, dónde están y cuánto ocupan.'}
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
                                            Base de datos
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
                                            Servidor
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Tamaño
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {databases.data.map((item) => (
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
                                                            item.engineLabel,
                                                            item.version,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' ')}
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
                                                {item.server?.name ?? (
                                                    <span className="text-muted-foreground">
                                                        Sin indicar
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap md:table-cell">
                                                {item.sizeMb !== null &&
                                                item.sizeMeasuredOn ? (
                                                    <>
                                                        {formatMegabytes(
                                                            item.sizeMb,
                                                        )}
                                                        <span className="block text-xs text-muted-foreground">
                                                            al{' '}
                                                            {formatDate(
                                                                item.sizeMeasuredOn,
                                                            )}
                                                        </span>
                                                    </>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        Sin medir
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <DatabaseBadge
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

                    {databases.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={databases} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

DatabasesIndex.layout = {
    breadcrumbs: [{ title: 'Bases de datos', href: index() }],
};
