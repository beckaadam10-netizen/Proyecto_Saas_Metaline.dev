import { Head, Link, router } from '@inertiajs/react';
import { LifeBuoy, Plus, Search, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { OperationBadge } from '@/components/projects/operation-badge';
import { PriorityLabel } from '@/components/projects/project-badges';
import { ProjectNav } from '@/components/projects/project-nav';
import { TicketDialog } from '@/components/projects/ticket-dialog';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDate } from '@/lib/format';
import { index as projects } from '@/routes/projects';
import { index, show } from '@/routes/projects/tickets';
import type {
    Option,
    Paginated,
    Priority,
    SupportTicket,
    TicketFormOptions,
    TicketStatus,
} from '@/types';

type Filters = {
    q: string | null;
    estado: TicketStatus | null;
    prioridad: Priority | null;
    responsable: number | null;
};

type Props = {
    tickets: Paginated<SupportTicket>;
    filters: Filters;
    statusCounts: Record<TicketStatus, number>;
    options: {
        statuses: Option<TicketStatus>[];
        priorities: Option[];
        responsibles: Option[];
    };
    /** null si el usuario no puede registrar tickets. */
    form: TicketFormOptions | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function TicketsIndex({
    tickets,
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
                only: ['tickets', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && form.projects.length > 0 && (
        <TicketDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Nuevo ticket
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Soporte" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Sistemas a la medida"
                    title="Soporte"
                    description="Errores, consultas y pedidos de los clientes sobre sus sistemas."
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
                                placeholder="Buscar por código, título, proyecto o cliente"
                                aria-label="Buscar tickets"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Cualquier prioridad"
                                items={options.priorities}
                                value={filters.prioridad}
                                onChange={(prioridad) =>
                                    apply({
                                        prioridad: prioridad as Priority | null,
                                    })
                                }
                            />
                            <FilterSelect
                                all="Todos los responsables"
                                items={options.responsibles}
                                value={filters.responsable}
                                onChange={(value) =>
                                    apply({
                                        responsable: value
                                            ? Number(value)
                                            : null,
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
                                            prioridad: null,
                                            responsable: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {tickets.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <LifeBuoy className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay tickets'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : form && form.projects.length === 0
                                      ? 'Un ticket siempre es de un proyecto: registra uno primero.'
                                      : 'Aquí aparecerán las solicitudes de soporte.'}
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
                                            Ticket
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Proyecto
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
                                            Reportado
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {tickets.data.map((item) => (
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
                                                        {` · ${item.categoryLabel}`}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.project.name}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.client.name}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                {item.responsible ?? (
                                                    <span className="text-muted-foreground">
                                                        Sin asignar
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap lg:table-cell">
                                                <time
                                                    dateTime={item.reportedOn}
                                                >
                                                    {formatDate(
                                                        item.reportedOn,
                                                    )}
                                                </time>
                                            </td>
                                            <td className="px-4 py-3">
                                                <OperationBadge
                                                    status={item.status}
                                                    label={item.statusLabel}
                                                />
                                                {item.isOpen && (
                                                    <span className="mt-1 block">
                                                        <PriorityLabel
                                                            priority={
                                                                item.priority
                                                            }
                                                            label={
                                                                item.priorityLabel
                                                            }
                                                        />
                                                    </span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {tickets.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={tickets} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

TicketsIndex.layout = {
    breadcrumbs: [
        { title: 'Sistemas a la medida', href: projects() },
        { title: 'Soporte', href: index() },
    ],
};
