import { Form, Head, Link, router } from '@inertiajs/react';
import {
    CircleCheck,
    Flag,
    Search,
    ShieldAlert,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { Pagination } from '@/components/pagination';
import { DefinitionList } from '@/components/records/facts';
import { FilterDate, FilterSelect } from '@/components/records/filter-fields';
import { FormField } from '@/components/records/form-field';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { LevelBadge } from '@/components/security/level-badge';
import { SecurityNav } from '@/components/security/security-nav';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDateTime } from '@/lib/format';
import { index, review } from '@/routes/security/events';
import {
    index as incidentsIndex,
    show as showIncident,
} from '@/routes/security/incidents';
import { show as showUser } from '@/routes/security/users';
import type {
    Option,
    Paginated,
    SecurityEventDetail,
    SecurityLevel,
} from '@/types';

type Filters = {
    q: string | null;
    gravedad: SecurityLevel | null;
    tipo: string | null;
    usuario: string | null;
    revision: string | null;
    desde: string | null;
    hasta: string | null;
};

type Props = {
    events: Paginated<SecurityEventDetail>;
    filters: Filters;
    levelCounts: Record<SecurityLevel, number>;
    /** Sin revisar, en total. */
    pending: number;
    levels: Option<SecurityLevel>[];
    types: Option[];
    users: Option[];
    canReview: boolean;
    canCreateIncident: boolean;
    errors: Partial<Record<keyof Filters, string>>;
};

const REVIEWS: Option[] = [
    { value: 'pendiente', label: 'Por revisar' },
    { value: 'revisado', label: 'Revisados' },
];

const EMPTY: Filters = {
    q: null,
    gravedad: null,
    tipo: null,
    usuario: null,
    revision: null,
    desde: null,
    hasta: null,
};

export default function SecurityEvents({
    events,
    filters,
    levelCounts,
    pending,
    levels,
    types,
    users,
    canReview,
    canCreateIncident,
    errors,
}: Props) {
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const selected = events.data.find((item) => item.id === selectedId);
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
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="Eventos de seguridad" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="Eventos de seguridad"
                    description="Accesos, intentos fallidos y cambios delicados, con su gravedad. Los altos y críticos quedan por revisar."
                />
                <SecurityNav />

                {pending > 0 && filters.revision !== 'pendiente' && (
                    <Notice icon={Flag}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {pending === 1
                                ? '1 evento está por revisar.'
                                : `${pending} eventos están por revisar.`}
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    apply({ ...EMPTY, revision: 'pendiente' })
                                }
                            >
                                Ver cuáles
                            </Button>
                        </span>
                    </Notice>
                )}

                <StatusFilter
                    options={levels}
                    counts={levelCounts}
                    value={filters.gravedad}
                    onChange={(gravedad) => apply({ gravedad })}
                />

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
                                    placeholder="Buscar por persona, correo o IP"
                                    aria-label="Buscar eventos"
                                    maxLength={100}
                                    className="pl-9"
                                />
                            </div>
                            <div className="grid gap-3 sm:grid-cols-3 xl:flex">
                                <FilterSelect
                                    all="Todos los tipos"
                                    items={types}
                                    value={filters.tipo}
                                    onChange={(tipo) => apply({ tipo })}
                                />
                                <FilterSelect
                                    all="Todas las personas"
                                    items={users}
                                    value={filters.usuario}
                                    onChange={(usuario) => apply({ usuario })}
                                />
                                <FilterSelect
                                    all="Con o sin revisión"
                                    items={REVIEWS}
                                    value={filters.revision}
                                    onChange={(revision) => apply({ revision })}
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

                    {events.data.length === 0 ? (
                        <div className="p-4">
                            <TabEmptyState
                                icon={ShieldCheck}
                                title="Sin eventos"
                                text={
                                    hasFilters
                                        ? 'Prueba con otra búsqueda o limpia los filtros.'
                                        : 'Aquí aparecerán los accesos y los cambios delicados.'
                                }
                            />
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {events.data.map((item) => (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() => setSelectedId(item.id)}
                                        className="flex w-full flex-wrap items-start justify-between gap-x-4 gap-y-2 px-4 py-3 text-left text-sm outline-none hover:bg-muted/40 focus-visible:bg-muted/60"
                                    >
                                        <span className="min-w-0 flex-1 basis-72">
                                            <span className="block font-medium">
                                                {item.label}
                                            </span>
                                            <span className="mt-0.5 block text-xs break-all text-muted-foreground">
                                                {[
                                                    item.user ??
                                                        item.email ??
                                                        'Desconocido',
                                                    item.ip,
                                                    item.device,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </span>
                                            {item.reason && (
                                                <span className="mt-0.5 block">
                                                    {item.reason}
                                                </span>
                                            )}
                                        </span>
                                        <span className="flex shrink-0 flex-col items-start gap-1 sm:items-end">
                                            <span className="flex flex-wrap items-center gap-2">
                                                <ReviewMark
                                                    review={item.review}
                                                />
                                                <LevelBadge
                                                    level={item.level}
                                                    label={item.levelLabel}
                                                />
                                            </span>
                                            <time
                                                dateTime={item.at}
                                                className="text-xs text-muted-foreground"
                                            >
                                                {formatDateTime(item.at)}
                                            </time>
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}

                    {events.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={events} />
                        </div>
                    )}
                </section>
            </div>

            <Dialog
                open={selected !== undefined}
                onOpenChange={(open) => !open && setSelectedId(null)}
            >
                <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                    {selected && (
                        <Detail
                            item={selected}
                            canReview={canReview}
                            canCreateIncident={canCreateIncident}
                            onDone={() => setSelectedId(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}

function ReviewMark({ review }: { review: SecurityEventDetail['review'] }) {
    if (review === null) {
        return null;
    }

    return review === 'pendiente' ? (
        <span className="inline-flex items-center gap-1 text-xs font-medium">
            <Flag className="size-3.5" />
            Por revisar
        </span>
    ) : (
        <span className="inline-flex items-center gap-1 text-xs text-muted-foreground">
            <CircleCheck className="size-3.5" />
            Revisado
        </span>
    );
}

function Detail({
    item,
    canReview,
    canCreateIncident,
    onDone,
}: {
    item: SecurityEventDetail;
    canReview: boolean;
    canCreateIncident: boolean;
    onDone: () => void;
}) {
    return (
        <>
            <DialogTitle>{item.label}</DialogTitle>
            <DialogDescription>{formatDateTime(item.at)}</DialogDescription>

            <div className="flex flex-wrap items-center gap-3">
                <LevelBadge level={item.level} label={item.levelLabel} />
                <ReviewMark review={item.review} />
            </div>
            {item.reason && <p className="text-sm">{item.reason}</p>}

            <DefinitionList
                rows={[
                    [
                        'Cuenta',
                        item.userId ? (
                            <Link
                                href={showUser(item.userId)}
                                className="underline underline-offset-2"
                            >
                                {item.user}
                            </Link>
                        ) : (
                            'Ninguna cuenta del panel'
                        ),
                    ],
                    ['Correo usado', item.email],
                    ['Dirección IP', item.ip],
                    ['Dispositivo', item.device],
                    ...item.details.map(
                        (detail) =>
                            [detail.label, detail.value] as [string, string],
                    ),
                ]}
            />

            {item.incident ? (
                <p className="text-sm">
                    Se sigue en el incidente{' '}
                    <Link
                        href={showIncident(item.incident.id)}
                        className="underline underline-offset-2"
                    >
                        {item.incident.code}
                    </Link>
                    .
                </p>
            ) : (
                canCreateIncident && (
                    <div>
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={incidentsIndex({
                                    query: { evento: item.id },
                                })}
                            >
                                <ShieldAlert />
                                Crear incidente
                            </Link>
                        </Button>
                    </div>
                )
            )}

            {item.review === 'revisado' && (
                <p className="text-sm text-muted-foreground">
                    Revisado por {item.reviewedBy ?? '—'}
                    {item.reviewedAt &&
                        `, ${formatDateTime(item.reviewedAt)}`}:{' '}
                    {item.reviewNote}
                </p>
            )}

            {canReview && item.review !== 'revisado' && (
                <Form
                    {...review.form(item.id)}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onDone}
                    className="space-y-3"
                >
                    {({ processing, errors }) => (
                        <>
                            <FormField
                                id="note"
                                label="Conclusión"
                                error={errors.note}
                                hint="Qué comprobaste. Por ejemplo: era Ana desde su casa."
                            >
                                <Textarea
                                    id="note"
                                    name="note"
                                    rows={2}
                                    maxLength={230}
                                />
                            </FormField>
                            <div className="flex flex-wrap justify-end gap-2">
                                {item.review === null && (
                                    <Button
                                        type="submit"
                                        name="review"
                                        value="pendiente"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        <Flag />
                                        Dejar por revisar
                                    </Button>
                                )}
                                <Button
                                    type="submit"
                                    name="review"
                                    value="revisado"
                                    disabled={processing}
                                >
                                    <CircleCheck />
                                    Marcar como revisado
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            )}
        </>
    );
}

SecurityEvents.layout = {
    breadcrumbs: [{ title: 'Eventos de seguridad', href: index() }],
};
