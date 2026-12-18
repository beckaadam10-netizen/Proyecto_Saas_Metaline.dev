import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    HardDriveDownload,
    OctagonAlert,
    Plus,
    Search,
    X,
} from 'lucide-react';
import { BackupBadge } from '@/components/infrastructure/backup-badge';
import { BackupDialog } from '@/components/infrastructure/backup-dialog';
import { BackupNav } from '@/components/infrastructure/backup-nav';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDateTime, formatMegabytes } from '@/lib/format';
import { index, show } from '@/routes/infrastructure/backups';
import { index as schedulesIndex } from '@/routes/infrastructure/schedules';
import type {
    Backup,
    BackupFormOptions,
    BackupStatus,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    q: string | null;
    estado: BackupStatus | null;
    tipo: string | null;
    atencion: '1' | null;
};

type Props = {
    backups: Paginated<Backup>;
    filters: Filters;
    statusCounts: Record<BackupStatus, number>;
    /** Fallidos sin resolver y programados sin resultado. */
    attention: number;
    /** Políticas cuyo respaldo no llegó. */
    overdueSchedules: number;
    options: { statuses: Option<BackupStatus>[]; types: Option[] };
    /** null si el usuario no puede registrar respaldos. */
    form: BackupFormOptions | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function BackupsIndex({
    backups,
    filters,
    statusCounts,
    attention,
    overdueSchedules,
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
                only: ['backups', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = form && (
        <BackupDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Registrar respaldo
                </Button>
            }
        />
    );

    return (
        <>
            <Head title="Respaldos" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Respaldos"
                    description="Respaldos hechos por el equipo. Uno aparece como completado solo cuando alguien comprobó la copia."
                    actions={createButton}
                />

                <BackupNav />

                {overdueSchedules > 0 && (
                    <Notice icon={CalendarClock}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {overdueSchedules === 1
                                ? 'A 1 política le falta su respaldo.'
                                : `A ${overdueSchedules} políticas les falta su respaldo.`}
                            <Button variant="outline" size="sm" asChild>
                                <Link href={schedulesIndex()}>
                                    Ver políticas
                                </Link>
                            </Button>
                        </span>
                    </Notice>
                )}

                {attention > 0 && filters.atencion === null && (
                    <Notice icon={OctagonAlert}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {attention === 1
                                ? '1 respaldo falló o pasó su hora sin resultado.'
                                : `${attention} respaldos fallaron o pasaron su hora sin resultado.`}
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
                                placeholder="Buscar por nombre, código, cliente, base o instalación"
                                aria-label="Buscar respaldos"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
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

                    {backups.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <HardDriveDownload className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay respaldos'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra cada respaldo para saber cuál fue el último que salió bien.'}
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
                                            Respaldo
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Qué se respalda
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Fecha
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
                                    {backups.data.map((item) => (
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
                                                        {item.code} ·{' '}
                                                        {item.typeLabel}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                {item.targetName}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.client?.name ??
                                                        'Metaline'}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                                                {formatDateTime(
                                                    item.finishedAt ??
                                                        item.scheduledFor,
                                                )}
                                                {item.late && (
                                                    <span className="block text-xs font-medium text-destructive-foreground">
                                                        Sin resultado
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap md:table-cell">
                                                {item.sizeMb === null ? (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                ) : (
                                                    formatMegabytes(item.sizeMb)
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <BackupBadge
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

                    {backups.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={backups} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

BackupsIndex.layout = {
    breadcrumbs: [{ title: 'Respaldos', href: index() }],
};
