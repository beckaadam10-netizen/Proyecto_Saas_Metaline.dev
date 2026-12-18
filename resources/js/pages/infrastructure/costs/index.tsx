import { Head, Link, router } from '@inertiajs/react';
import {
    CalendarClock,
    ChartColumn,
    Plus,
    Search,
    Wallet,
    X,
} from 'lucide-react';
import {
    CostBadge,
    DueText,
    moneyText,
} from '@/components/infrastructure/cost-badges';
import { CostDialog } from '@/components/infrastructure/cost-dialog';
import { CostSummary } from '@/components/infrastructure/cost-summary';
import { InfrastructureNav } from '@/components/infrastructure/infrastructure-nav';
import { Pagination } from '@/components/pagination';
import { DetailTabs } from '@/components/records/detail-tabs';
import { KeyFact } from '@/components/records/facts';
import { FilterSelect } from '@/components/records/filter-fields';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency } from '@/lib/format';
import { index, show } from '@/routes/infrastructure/costs';
import type {
    CostFormOptions,
    CostReport,
    CostStatus,
    InfrastructureCost,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    q: string | null;
    estado: CostStatus | null;
    servicio: string | null;
    proveedor: string | null;
    vencen: '1' | null;
    anio: string | null;
};

type Props = {
    costs: Paginated<InfrastructureCost>;
    filters: Filters;
    statusCounts: Record<CostStatus, number>;
    /** Vencidos o que vencen en 7 días. */
    dueSoon: number;
    report: CostReport;
    /** Del más reciente al primero con pagos. */
    years: number[];
    options: {
        statuses: Option<CostStatus>[];
        categories: Option[];
        providers: Option[];
    };
    form: CostFormOptions;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function CostsIndex({
    costs,
    filters,
    statusCounts,
    dueSoon,
    report,
    years,
    options,
    form,
}: Props) {
    const hasFilters = Object.entries(filters).some(
        ([key, value]) => key !== 'anio' && value,
    );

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
                only: ['costs', 'filters', 'statusCounts', 'report', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = (
        <CostDialog
            options={form}
            trigger={
                <Button>
                    <Plus />
                    Registrar costo
                </Button>
            }
        />
    );

    const list = (
        <div className="space-y-4">
            <StatusFilter
                options={options.statuses}
                counts={statusCounts}
                value={filters.estado}
                onChange={(estado) => apply({ estado, vencen: null })}
            />

            <section className="overflow-hidden rounded-xl border border-border bg-card">
                <div className="flex flex-col gap-3 border-b border-border p-4 xl:flex-row">
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Buscar por nombre, proveedor, servidor o producto"
                            aria-label="Buscar costos"
                            maxLength={100}
                            className="pl-9"
                        />
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                        <FilterSelect
                            all="Todos los servicios"
                            items={options.categories}
                            value={filters.servicio}
                            onChange={(servicio) => apply({ servicio })}
                        />
                        <FilterSelect
                            all="Todos los proveedores"
                            items={options.providers}
                            value={filters.proveedor}
                            onChange={(proveedor) => apply({ proveedor })}
                        />
                        {hasFilters && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setSearch('');
                                    apply({
                                        q: null,
                                        estado: null,
                                        servicio: null,
                                        proveedor: null,
                                        vencen: null,
                                    });
                                }}
                            >
                                <X />
                                Limpiar
                            </Button>
                        )}
                    </div>
                </div>

                {costs.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                        <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                            <Wallet className="size-5" />
                        </span>
                        <p className="font-medium">
                            {hasFilters
                                ? 'Sin resultados'
                                : 'Aún no hay costos'}
                        </p>
                        <p className="max-w-sm text-sm text-muted-foreground">
                            {hasFilters
                                ? 'Prueba con otra búsqueda o limpia los filtros.'
                                : 'Registra lo que pagas por servidores, dominios y otros servicios.'}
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
                                        Costo
                                    </th>
                                    <th
                                        scope="col"
                                        className={`hidden lg:table-cell ${HEADER}`}
                                    >
                                        Para
                                    </th>
                                    <th
                                        scope="col"
                                        className={`text-right ${HEADER}`}
                                    >
                                        Estimado
                                    </th>
                                    <th
                                        scope="col"
                                        className={`hidden sm:table-cell ${HEADER}`}
                                    >
                                        Próximo pago
                                    </th>
                                    <th
                                        scope="col"
                                        className={`hidden md:table-cell ${HEADER}`}
                                    >
                                        Estado
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {costs.data.map((item) => (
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
                                                    {[
                                                        item.categoryLabel,
                                                        item.provider,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </span>
                                            </Link>
                                        </td>
                                        <td className="hidden px-4 py-3 text-muted-foreground lg:table-cell">
                                            {item.installation ??
                                                item.product ??
                                                item.server ??
                                                'Sin asignar'}
                                        </td>
                                        <td className="px-4 py-3 text-right whitespace-nowrap tabular-nums">
                                            {formatCurrency(
                                                item.amount,
                                                item.currency,
                                            )}
                                            <span className="block text-xs text-muted-foreground">
                                                {item.cycleLabel}
                                            </span>
                                        </td>
                                        <td className="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                                            <DueText cost={item} />
                                        </td>
                                        <td className="hidden px-4 py-3 md:table-cell">
                                            <CostBadge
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

                {costs.last_page > 1 && (
                    <div className="border-t border-border px-4 py-3">
                        <Pagination paginator={costs} />
                    </div>
                )}
            </section>
        </div>
    );

    return (
        <>
            <Head title="Costos de infraestructura" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura"
                    title="Costos"
                    description="Lo que Metaline paga por servidores y servicios. No incluye los cobros a clientes."
                    actions={createButton}
                />
                <InfrastructureNav />

                {dueSoon > 0 && filters.vencen === null && (
                    <Notice icon={CalendarClock}>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            {dueSoon === 1
                                ? '1 pago está vencido o vence en los próximos 7 días.'
                                : `${dueSoon} pagos están vencidos o vencen en los próximos 7 días.`}
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    apply({ vencen: '1', estado: null })
                                }
                            >
                                Ver cuáles
                            </Button>
                        </span>
                    </Notice>
                )}

                <section
                    aria-label="Totales"
                    className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <KeyFact
                        label="Estimado al mes"
                        value={moneyText(report.estimatedMonthly)}
                        hint="Costos activos, sin pagos únicos"
                    />
                    <KeyFact
                        label="Estimado al año"
                        value={moneyText(report.estimatedAnnual)}
                        hint="Costos activos, sin pagos únicos"
                    />
                    <KeyFact
                        label="Pagado este mes"
                        value={moneyText(report.paidThisMonth)}
                        hint="Pagos registrados"
                    />
                    <KeyFact
                        label={`Pagado en ${report.year}`}
                        value={moneyText(report.paidYear)}
                        hint="Pagos registrados"
                    />
                </section>

                <DetailTabs
                    label="Secciones de costos"
                    tabs={[
                        {
                            key: 'registros',
                            label: 'Costos',
                            icon: Wallet,
                            content: list,
                        },
                        {
                            key: 'resumen',
                            label: 'Resumen',
                            icon: ChartColumn,
                            content: (
                                <CostSummary
                                    report={report}
                                    years={years}
                                    onYear={(anio) => apply({ anio })}
                                />
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

CostsIndex.layout = {
    breadcrumbs: [{ title: 'Costos de infraestructura', href: index() }],
};
