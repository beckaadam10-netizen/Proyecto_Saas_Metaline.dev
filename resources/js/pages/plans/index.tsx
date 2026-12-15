import { Head, Link, router } from '@inertiajs/react';
import { Columns3, Layers, Plus, Search, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import {
    PlanStatusBadge,
    VisibilityBadge,
} from '@/components/plans/plan-badges';
import { AnnualSaving, PlanAmount } from '@/components/plans/plan-values';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { compare, create, index, show } from '@/routes/plans';
import { index as productsIndex } from '@/routes/products';
import type {
    Option,
    Paginated,
    PlanFilters,
    PlanListItem,
    PlanStatus,
} from '@/types';

type Props = {
    plans: Paginated<PlanListItem>;
    filters: PlanFilters;
    statusCounts: Record<PlanStatus, number>;
    options: { statuses: Option<PlanStatus>[]; products: Option[] };
    can: { create: boolean };
};

const ALL = 'todos';

export default function PlansIndex({
    plans,
    filters,
    statusCounts,
    options,
    can,
}: Props) {
    const hasFilters = Boolean(
        filters.q || filters.producto || filters.estado || filters.publicacion,
    );
    // Conserva el producto filtrado al crear o comparar.
    const productQuery = filters.producto
        ? { query: { producto: filters.producto } }
        : undefined;

    const apply = (changes: Partial<PlanFilters>) => {
        const next = { ...filters, ...changes };
        const query = Object.fromEntries(
            Object.entries({
                q: next.q || undefined,
                producto: next.producto ? String(next.producto) : undefined,
                estado: next.estado || undefined,
                publicacion: next.publicacion || undefined,
            }).filter(([, value]) => value !== undefined),
        ) as Record<string, string>;

        router.get(
            index.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['plans', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="Planes y funcionalidades" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Comercial"
                    title="Planes y funcionalidades"
                    description="Planes de cada producto SaaS, con sus precios, funcionalidades y límites."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link href={compare(productQuery)}>
                                    <Columns3 />
                                    Comparar planes
                                </Link>
                            </Button>
                            {can.create && (
                                <Button asChild>
                                    <Link href={create(productQuery)}>
                                        <Plus />
                                        Nuevo plan
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />

                <StatusFilter
                    options={options.statuses}
                    counts={statusCounts}
                    value={filters.estado}
                    onChange={(estado) => apply({ estado })}
                />

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <div className="flex flex-col gap-3 border-b border-border p-4 lg:flex-row lg:items-center">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por nombre, código o producto"
                                aria-label="Buscar planes"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <Select
                                value={
                                    filters.producto
                                        ? String(filters.producto)
                                        : ALL
                                }
                                onValueChange={(value) =>
                                    apply({
                                        producto:
                                            value === ALL
                                                ? null
                                                : Number(value),
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full sm:w-[240px]"
                                    aria-label="Producto"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>
                                        Todos los productos
                                    </SelectItem>
                                    {options.products.map((product) => (
                                        <SelectItem
                                            key={product.value}
                                            value={product.value}
                                        >
                                            {product.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Select
                                value={filters.publicacion ?? ALL}
                                onValueChange={(value) =>
                                    apply({
                                        publicacion:
                                            value === ALL
                                                ? null
                                                : (value as PlanFilters['publicacion']),
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full sm:w-[200px]"
                                    aria-label="Publicación"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>
                                        Publicados y ocultos
                                    </SelectItem>
                                    <SelectItem value="publicado">
                                        Publicados
                                    </SelectItem>
                                    <SelectItem value="oculto">
                                        Ocultos
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Limpiar filtros"
                                    onClick={() => {
                                        setSearch('');
                                        apply({
                                            q: null,
                                            producto: null,
                                            estado: null,
                                            publicacion: null,
                                        });
                                    }}
                                >
                                    <X />
                                </Button>
                            )}
                        </div>
                    </div>

                    {plans.data.length === 0 ? (
                        <EmptyState
                            hasFilters={hasFilters}
                            hasProducts={options.products.length > 0}
                            canCreate={can.create}
                            createHref={create(productQuery)}
                        />
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th
                                            scope="col"
                                            className="px-4 py-2.5 font-medium"
                                        >
                                            Plan
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 text-right font-medium md:table-cell"
                                        >
                                            Mensual
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 text-right font-medium md:table-cell"
                                        >
                                            Anual
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium lg:table-cell"
                                        >
                                            Publicación
                                        </th>
                                        <th
                                            scope="col"
                                            className="px-4 py-2.5 font-medium"
                                        >
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {plans.data.map((plan) => (
                                        <tr
                                            key={plan.id}
                                            className="group hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={show(plan.id)}
                                                    className="block outline-none"
                                                >
                                                    <span className="block font-medium group-focus-within:underline group-hover:underline">
                                                        {plan.name}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                                        <span className="font-mono">
                                                            {plan.code}
                                                        </span>
                                                        {` · ${plan.product.name}`}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 text-right md:table-cell">
                                                <PlanAmount
                                                    amount={plan.monthlyPrice}
                                                    currency={plan.currency}
                                                />
                                            </td>
                                            <td className="hidden px-4 py-3 text-right md:table-cell">
                                                <PlanAmount
                                                    amount={plan.annualPrice}
                                                    currency={plan.currency}
                                                />
                                                <AnnualSaving plan={plan} />
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                <VisibilityBadge
                                                    isPublic={plan.isPublic}
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                <PlanStatusBadge
                                                    status={plan.status}
                                                    label={plan.statusLabel}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {plans.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={plans} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

function EmptyState({
    hasFilters,
    hasProducts,
    canCreate,
    createHref,
}: {
    hasFilters: boolean;
    hasProducts: boolean;
    canCreate: boolean;
    createHref: ReturnType<typeof create>;
}) {
    const [title, text] = hasFilters
        ? ['Sin resultados', 'Prueba con otra búsqueda o limpia los filtros.']
        : !hasProducts
          ? [
                'Primero hace falta un producto',
                'Los planes pertenecen a un producto SaaS. Registra uno para poder crear sus planes.',
            ]
          : [
                'Aún no hay planes',
                canCreate
                    ? 'Crea el primer plan de uno de tus productos.'
                    : 'Todavía no se ha registrado ningún plan.',
            ];

    return (
        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <Layers className="size-5" />
            </span>
            <p className="font-medium">{title}</p>
            <p className="max-w-sm text-sm text-muted-foreground">{text}</p>
            {!hasFilters && canCreate && (
                <Button asChild className="mt-2">
                    <Link href={hasProducts ? createHref : productsIndex()}>
                        {hasProducts ? 'Nuevo plan' : 'Ir a productos'}
                    </Link>
                </Button>
            )}
        </div>
    );
}

PlansIndex.layout = {
    breadcrumbs: [{ title: 'Planes y funcionalidades', href: index() }],
};
