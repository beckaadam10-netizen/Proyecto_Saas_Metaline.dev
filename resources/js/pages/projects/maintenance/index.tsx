import { Head, Link, router } from '@inertiajs/react';
import { CalendarClock, Plus, Search, Wrench, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { NewContractDialog } from '@/components/projects/contract-dialogs';
import { OperationBadge } from '@/components/projects/operation-badge';
import { contractNote } from '@/components/projects/operation-lists';
import { ProjectNav } from '@/components/projects/project-nav';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency, formatDate } from '@/lib/format';
import { index as projects } from '@/routes/projects';
import { index, show } from '@/routes/projects/maintenance';
import type {
    MaintenanceContract,
    MaintenanceFormOptions,
    MaintenanceStatus,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    q: string | null;
    estado: MaintenanceStatus | null;
    vencen: 'pronto' | null;
};

type Props = {
    contracts: Paginated<MaintenanceContract>;
    filters: Filters;
    statusCounts: Record<MaintenanceStatus, number>;
    endingSoon: number;
    options: { statuses: Option<MaintenanceStatus>[] };
    /** null si el usuario no puede registrar contratos. */
    form: MaintenanceFormOptions | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function MaintenanceIndex({
    contracts,
    filters,
    statusCounts,
    endingSoon,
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
                only: [
                    'contracts',
                    'filters',
                    'statusCounts',
                    'endingSoon',
                    'errors',
                ],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && form.projects.length > 0 && (
        <NewContractDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Nuevo contrato
                </Button>
            }
        />
    );
    // Quien no ve importes no necesita la columna.
    const showsPrice = contracts.data.some((item) => item.price !== null);

    return (
        <>
            <Head title="Mantenimiento" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Sistemas a la medida"
                    title="Mantenimiento"
                    description="Contratos de servicio posteriores a la entrega, con sus cuotas y renovaciones."
                    actions={createButton}
                />
                <ProjectNav />

                {endingSoon > 0 && filters.vencen === null && (
                    <Notice icon={CalendarClock}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {endingSoon === 1
                                ? '1 contrato termina en los próximos 30 días.'
                                : `${endingSoon} contratos terminan en los próximos 30 días.`}
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    apply({ vencen: 'pronto', estado: null })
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
                    onChange={(estado) => apply({ estado, vencen: null })}
                />

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <div className="flex flex-col gap-3 border-b border-border p-4 sm:flex-row">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por código, servicio, proyecto, cliente o NIT"
                                aria-label="Buscar contratos"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        {hasFilters && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setSearch('');
                                    apply({
                                        q: null,
                                        estado: null,
                                        vencen: null,
                                    });
                                }}
                            >
                                <X />
                                Limpiar
                            </Button>
                        )}
                    </div>

                    {contracts.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Wrench className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay contratos'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : form && form.projects.length === 0
                                      ? 'Un contrato siempre es de un proyecto: registra uno primero.'
                                      : 'Aquí aparecerán los mantenimientos contratados.'}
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
                                            Contrato
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Proyecto
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Termina
                                        </th>
                                        {showsPrice && (
                                            <th
                                                scope="col"
                                                className={`hidden text-right lg:table-cell ${HEADER}`}
                                            >
                                                Cuota
                                            </th>
                                        )}
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {contracts.data.map((item) => (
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
                                                    <span className="mt-0.5 block font-mono text-xs text-muted-foreground">
                                                        {item.code}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.project.name}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.client.name}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                                                <time dateTime={item.endsOn}>
                                                    {formatDate(item.endsOn)}
                                                </time>
                                                {contractNote(item) && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {contractNote(item)}
                                                    </span>
                                                )}
                                            </td>
                                            {showsPrice && (
                                                <td className="hidden px-4 py-3 text-right tabular-nums lg:table-cell">
                                                    {item.price !== null &&
                                                        item.currency &&
                                                        formatCurrency(
                                                            item.price,
                                                            item.currency,
                                                        )}
                                                    <span className="block text-xs text-muted-foreground">
                                                        {item.periodLabel}
                                                    </span>
                                                </td>
                                            )}
                                            <td className="px-4 py-3">
                                                <OperationBadge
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

                    {contracts.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={contracts} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

MaintenanceIndex.layout = {
    breadcrumbs: [
        { title: 'Sistemas a la medida', href: projects() },
        { title: 'Mantenimiento', href: index() },
    ],
};
