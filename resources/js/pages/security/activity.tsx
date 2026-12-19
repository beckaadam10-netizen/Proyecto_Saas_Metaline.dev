import { Head, Link, router } from '@inertiajs/react';
import { CircleX, ScrollText, Search, X } from 'lucide-react';
import { useState } from 'react';
import { Pagination } from '@/components/pagination';
import { DefinitionList } from '@/components/records/facts';
import { FilterDate, FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { SecurityNav } from '@/components/security/security-nav';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDateTime } from '@/lib/format';
import { activity as activityRoute } from '@/routes/security';
import type { ActivityEntry, Option, Paginated } from '@/types';

type Filters = {
    q: string | null;
    modulo: string | null;
    usuario: string | null;
    resultado: string | null;
    desde: string | null;
    hasta: string | null;
};

type Props = {
    activity: Paginated<ActivityEntry>;
    filters: Filters;
    modules: Option[];
    users: Option[];
    errors: Partial<Record<keyof Filters, string>>;
};

const RESULTS: Option[] = [
    { value: 'correcto', label: 'Completadas' },
    { value: 'rechazado', label: 'Rechazadas' },
];

const EMPTY: Filters = {
    q: null,
    modulo: null,
    usuario: null,
    resultado: null,
    desde: null,
    hasta: null,
};

export default function Activity({
    activity,
    filters,
    modules,
    users,
    errors,
}: Props) {
    const [selected, setSelected] = useState<ActivityEntry | null>(null);
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<Filters>) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...changes })
                .filter(([, value]) => value)
                .map(([key, value]) => [key, String(value)]),
        );

        router.get(
            activityRoute.url({ query }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="Registro de actividades" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="Registro de actividades"
                    description="Quién hizo qué, cuándo y desde dónde, en todos los módulos. Nadie puede modificarlo ni borrarlo desde el panel."
                />
                <SecurityNav />

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <div className="space-y-3 border-b border-border p-4">
                        <div className="flex flex-col gap-3 xl:flex-row">
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    type="search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Buscar por persona, descripción o IP"
                                    aria-label="Buscar actividades"
                                    maxLength={100}
                                    className="pl-9"
                                />
                            </div>
                            <div className="grid gap-3 sm:grid-cols-3 xl:flex">
                                <FilterSelect
                                    all="Todos los módulos"
                                    items={modules}
                                    value={filters.modulo}
                                    onChange={(modulo) => apply({ modulo })}
                                />
                                <FilterSelect
                                    all="Todas las personas"
                                    items={users}
                                    value={filters.usuario}
                                    onChange={(usuario) => apply({ usuario })}
                                />
                                <FilterSelect
                                    all="Cualquier resultado"
                                    items={RESULTS}
                                    value={filters.resultado}
                                    onChange={(resultado) =>
                                        apply({ resultado })
                                    }
                                />
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <FilterDate
                                label="Desde"
                                value={filters.desde}
                                onChange={(desde) => apply({ desde })}
                            />
                            <FilterDate
                                label="Hasta"
                                value={filters.hasta}
                                onChange={(hasta) => apply({ hasta })}
                            />
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply(EMPTY);
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                            {errors.hasta && (
                                <p className="text-sm text-destructive-foreground">
                                    {errors.hasta}
                                </p>
                            )}
                        </div>
                    </div>

                    {activity.data.length === 0 ? (
                        <div className="p-4">
                            <TabEmptyState
                                icon={ScrollText}
                                title="Sin actividades"
                                text={
                                    hasFilters
                                        ? 'Prueba con otra búsqueda o limpia los filtros.'
                                        : 'Aquí aparecerá cada operación del equipo.'
                                }
                            />
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {activity.data.map((item) => (
                                <li key={item.key}>
                                    <button
                                        type="button"
                                        onClick={() => setSelected(item)}
                                        className="flex w-full flex-wrap items-start justify-between gap-x-4 gap-y-1 px-4 py-3 text-left text-sm outline-none hover:bg-muted/40 focus-visible:bg-muted/60"
                                    >
                                        <span className="min-w-0 flex-1 basis-72">
                                            <span className="flex flex-wrap items-center gap-x-2 font-medium">
                                                {item.action}
                                                {item.rejected && <Rejected />}
                                            </span>
                                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                                {[
                                                    item.user,
                                                    item.module,
                                                    item.subject &&
                                                        `${item.subject.type} ${item.subject.name ?? `N.º ${item.subject.id}`}`,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </span>
                                            {item.description && (
                                                <span className="mt-0.5 line-clamp-1 text-muted-foreground">
                                                    {item.description}
                                                </span>
                                            )}
                                        </span>
                                        <time
                                            dateTime={item.at}
                                            className="shrink-0 text-xs text-muted-foreground"
                                        >
                                            {formatDateTime(item.at)}
                                        </time>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}

                    {activity.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={activity} />
                        </div>
                    )}
                </section>
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
            >
                <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                    {selected && <Detail item={selected} />}
                </DialogContent>
            </Dialog>
        </>
    );
}

function Rejected() {
    return (
        <span className="inline-flex items-center gap-1 text-xs font-medium text-destructive-foreground">
            <CircleX className="size-3.5" />
            Rechazada
        </span>
    );
}

function Detail({ item }: { item: ActivityEntry }) {
    const { subject } = item;

    return (
        <>
            <DialogTitle>{item.action}</DialogTitle>
            <DialogDescription>{formatDateTime(item.at)}</DialogDescription>

            <DefinitionList
                rows={[
                    ['Responsable', item.user],
                    ['Módulo', item.module],
                    ['Resultado', item.rejected ? 'Rechazada' : 'Completada'],
                    [
                        'Registro',
                        subject &&
                            (subject.href ? (
                                <Link
                                    href={subject.href}
                                    className="underline underline-offset-2"
                                >
                                    {subject.type}{' '}
                                    {subject.name ?? `N.º ${subject.id}`}
                                </Link>
                            ) : (
                                `${subject.type} ${subject.name ?? `N.º ${subject.id}`}${subject.deleted ? ' (eliminado)' : ''}`
                            )),
                    ],
                    ['Dirección IP', item.ip],
                    ['Dispositivo', item.device],
                    ['Descripción', item.description],
                ]}
            />

            {item.changes.length > 0 && (
                <div className="overflow-x-auto rounded-xl border border-border">
                    <table className="w-full text-sm">
                        <thead>
                            <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                <th
                                    scope="col"
                                    className="px-4 py-2.5 font-medium"
                                >
                                    Dato
                                </th>
                                <th
                                    scope="col"
                                    className="px-4 py-2.5 font-medium"
                                >
                                    Antes
                                </th>
                                <th
                                    scope="col"
                                    className="px-4 py-2.5 font-medium"
                                >
                                    Después
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {item.changes.map((change) => (
                                <tr key={change.field}>
                                    <td className="px-4 py-2.5 text-muted-foreground">
                                        {change.field}
                                    </td>
                                    <td className="px-4 py-2.5 break-words">
                                        {change.old ?? '—'}
                                    </td>
                                    <td className="px-4 py-2.5 break-words">
                                        {change.new ?? '—'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </>
    );
}

Activity.layout = {
    breadcrumbs: [{ title: 'Registro de actividades', href: activityRoute() }],
};
