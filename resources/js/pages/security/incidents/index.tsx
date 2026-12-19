import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search, ShieldAlert, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { IncidentBadge } from '@/components/security/incident-badge';
import { IncidentDialog } from '@/components/security/incident-dialog';
import { LevelBadge } from '@/components/security/level-badge';
import { SecurityNav } from '@/components/security/security-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDateTime } from '@/lib/format';
import { index, show } from '@/routes/security/incidents';
import type {
    Incident,
    IncidentFormOptions,
    IncidentFromEvent,
    IncidentStatus,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    q: string | null;
    estado: IncidentStatus | null;
    gravedad: string | null;
    tipo: string | null;
};

type Props = {
    incidents: Paginated<Incident>;
    filters: Filters;
    statusCounts: Record<IncidentStatus, number>;
    options: {
        statuses: Option<IncidentStatus>[];
        levels: Option[];
        types: Option[];
    };
    /** null si el usuario no puede registrar incidentes. */
    form: IncidentFormOptions | null;
    /** Valores propuestos si se llegó desde un evento. */
    fromEvent: IncidentFromEvent | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function IncidentsIndex({
    incidents,
    filters,
    statusCounts,
    options,
    form,
    fromEvent,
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
                only: ['incidents', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && (
        <IncidentDialog
            options={form}
            fromEvent={fromEvent}
            trigger={
                <Button>
                    <Plus />
                    Registrar incidente
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Incidentes de seguridad" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="Incidentes"
                    description="Problemas de seguridad que necesitan seguimiento, desde que se detectan hasta que se cierran."
                    actions={createButton}
                />
                <SecurityNav />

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
                                placeholder="Buscar por título, código o responsable"
                                aria-label="Buscar incidentes"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Cualquier gravedad"
                                items={options.levels}
                                value={filters.gravedad}
                                onChange={(gravedad) => apply({ gravedad })}
                            />
                            <FilterSelect
                                all="Todos los tipos"
                                items={options.types}
                                value={filters.tipo}
                                onChange={(tipo) => apply({ tipo })}
                            />
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply({
                                            q: null,
                                            estado: null,
                                            gravedad: null,
                                            tipo: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {incidents.data.length === 0 ? (
                        <div className="p-4">
                            <TabEmptyState
                                icon={ShieldAlert}
                                title={
                                    hasFilters
                                        ? 'Sin resultados'
                                        : 'No hay incidentes'
                                }
                                text={
                                    hasFilters
                                        ? 'Prueba con otra búsqueda o limpia los filtros.'
                                        : 'Si algo sospechoso necesita seguimiento, regístralo aquí o créalo desde un evento.'
                                }
                            />
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Incidente
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Gravedad
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Responsable
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Detectado
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {incidents.data.map((item) => (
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
                                                        {item.title}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                                        <span className="font-mono">
                                                            {item.code}
                                                        </span>
                                                        {` · ${item.typeLabel}`}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                <LevelBadge
                                                    level={item.level}
                                                    label={item.levelLabel}
                                                />
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                {item.assignee ?? (
                                                    <span className="text-muted-foreground">
                                                        Sin asignar
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap text-muted-foreground lg:table-cell">
                                                {formatDateTime(
                                                    item.detectedAt,
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <IncidentBadge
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

                    {incidents.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={incidents} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

IncidentsIndex.layout = {
    breadcrumbs: [{ title: 'Incidentes de seguridad', href: index() }],
};
