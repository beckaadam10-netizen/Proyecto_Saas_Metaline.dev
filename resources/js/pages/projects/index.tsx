import { Head, Link, router } from '@inertiajs/react';
import { Blocks, Plus, Search, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import {
    DeliveryCell,
    PriorityLabel,
    ProjectBadge,
} from '@/components/projects/project-badges';
import { ProgressBar } from '@/components/projects/work-badges';
import { ProjectNav } from '@/components/projects/project-nav';
import { KeyFact } from '@/components/records/facts';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency, formatNumber } from '@/lib/format';
import { create, index, show } from '@/routes/projects';
import type {
    Option,
    Paginated,
    ProjectFilters,
    ProjectItem,
    ProjectStatus,
} from '@/types';

type Props = {
    projects: Paginated<ProjectItem>;
    filters: ProjectFilters;
    statusCounts: Record<ProjectStatus, number>;
    summary: {
        total: number;
        open: number;
        late: number;
        finished: number;
        contracts: number;
        openTickets: number;
        /** null si el usuario no puede ver cotizaciones. */
        pendingQuotations: number | null;
    };
    options: {
        statuses: Option<ProjectStatus>[];
        priorities: Option[];
        clients: Option[];
        responsibles: Option[];
    };
    can: { create: boolean; viewBudget: boolean };
};

const HEADER = 'px-4 py-2.5 font-medium';

const VIEWS = [
    { value: 'activos', label: 'Activos' },
    { value: 'atrasados', label: 'Atrasados' },
    { value: 'archivados', label: 'Archivados' },
];

export default function ProjectsIndex({
    projects,
    filters,
    statusCounts,
    summary,
    options,
    can,
}: Props) {
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<ProjectFilters>) => {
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
                only: [
                    'projects',
                    'filters',
                    'statusCounts',
                    'summary',
                    'errors',
                ],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );
    const id = (value: string | null) => (value ? Number(value) : null);

    const createButton = can.create && (
        <Button asChild>
            <Link href={create()}>
                <Plus />
                Nuevo proyecto
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Sistemas a la medida" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Comercial"
                    title="Sistemas a la medida"
                    description="Proyectos de software desarrollados para un cliente en particular."
                    actions={createButton}
                />
                <ProjectNav />

                <section
                    aria-label="Resumen"
                    className="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-6"
                >
                    <KeyFact
                        label="Proyectos"
                        value={formatNumber(summary.total)}
                        hint="Sin contar los archivados"
                    />
                    <KeyFact
                        label="Activos"
                        value={formatNumber(summary.open)}
                    />
                    <KeyFact
                        label="Atrasados"
                        value={formatNumber(summary.late)}
                        hint="Pasó su entrega estimada"
                    />
                    {summary.pendingQuotations === null ? (
                        <KeyFact
                            label="Finalizados"
                            value={formatNumber(summary.finished)}
                        />
                    ) : (
                        <KeyFact
                            label="Cotizaciones pendientes"
                            value={formatNumber(summary.pendingQuotations)}
                            hint="Esperan la respuesta del cliente"
                        />
                    )}
                    <KeyFact
                        label="Mantenimientos activos"
                        value={formatNumber(summary.contracts)}
                    />
                    <KeyFact
                        label="Tickets abiertos"
                        value={formatNumber(summary.openTickets)}
                    />
                </section>

                <StatusFilter
                    options={options.statuses}
                    counts={statusCounts}
                    value={filters.estado}
                    onChange={(estado) => apply({ estado })}
                />

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <div className="flex flex-col gap-3 border-b border-border p-4">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por código, proyecto, cliente o NIT"
                                aria-label="Buscar proyectos"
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
                                    apply({ cliente: id(value) })
                                }
                            />
                            <FilterSelect
                                all="Todos los responsables"
                                items={options.responsibles}
                                value={filters.responsable}
                                onChange={(value) =>
                                    apply({ responsable: id(value) })
                                }
                            />
                            <FilterSelect
                                all="Cualquier prioridad"
                                items={options.priorities}
                                value={filters.prioridad}
                                onChange={(prioridad) =>
                                    apply({
                                        prioridad:
                                            prioridad as ProjectFilters['prioridad'],
                                    })
                                }
                            />
                            <FilterSelect
                                all="Todos, menos archivados"
                                items={VIEWS}
                                value={filters.ver}
                                onChange={(ver) =>
                                    apply({ ver: ver as ProjectFilters['ver'] })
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
                                            responsable: null,
                                            estado: null,
                                            prioridad: null,
                                            ver: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {projects.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Blocks className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay proyectos'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Aquí aparecerán los sistemas que desarrollas para tus clientes.'}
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
                                            Proyecto
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Cliente
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden xl:table-cell ${HEADER}`}
                                        >
                                            Responsable
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Entrega estimada
                                        </th>
                                        {can.viewBudget && (
                                            <th
                                                scope="col"
                                                className={`hidden text-right lg:table-cell ${HEADER}`}
                                            >
                                                Presupuesto
                                            </th>
                                        )}
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {projects.data.map((item) => (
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
                                                        {` · ${item.systemTypeLabel}`}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs text-muted-foreground md:hidden">
                                                        {item.client.name}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.client.name}
                                            </td>
                                            <td className="hidden px-4 py-3 xl:table-cell">
                                                {item.responsible ?? (
                                                    <span className="text-muted-foreground">
                                                        Sin asignar
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                <DeliveryCell project={item} />
                                            </td>
                                            {can.viewBudget && (
                                                <td className="hidden px-4 py-3 text-right tabular-nums lg:table-cell">
                                                    {item.budget !== null &&
                                                    item.currency ? (
                                                        formatCurrency(
                                                            item.budget,
                                                            item.currency,
                                                        )
                                                    ) : (
                                                        <span className="text-muted-foreground">
                                                            —
                                                        </span>
                                                    )}
                                                </td>
                                            )}
                                            <td className="px-4 py-3">
                                                <ProjectBadge
                                                    status={item.status}
                                                    label={item.statusLabel}
                                                />
                                                {item.progress !== null && (
                                                    <ProgressBar
                                                        value={item.progress}
                                                        label={`Avance de ${item.name}`}
                                                        className="mt-1.5 max-w-36"
                                                    />
                                                )}
                                                <span className="mt-1 block">
                                                    <PriorityLabel
                                                        priority={item.priority}
                                                        label={
                                                            item.priorityLabel
                                                        }
                                                    />
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {projects.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={projects} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ProjectsIndex.layout = {
    breadcrumbs: [{ title: 'Sistemas a la medida', href: index() }],
};
