import { Head, Link, router } from '@inertiajs/react';
import { Boxes, Plus, Search, Tags, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import {
    AvailabilityBadge,
    ProductStatusBadge,
} from '@/components/products/product-badges';
import { ProductLogo } from '@/components/products/product-logo';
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
import { formatNumber } from '@/lib/format';
import { create, index, show } from '@/routes/products';
import { index as categoriesIndex } from '@/routes/products/categories';
import type {
    Paginated,
    ProductFilters,
    ProductListItem,
    ProductOptions,
    ProductStatus,
} from '@/types';

type Props = {
    products: Paginated<ProductListItem>;
    filters: ProductFilters;
    statusCounts: Record<ProductStatus, number>;
    options: ProductOptions;
    can: { create: boolean };
};

const ALL = 'todas';

export default function ProductsIndex({
    products,
    filters,
    statusCounts,
    options,
    can,
}: Props) {
    const hasFilters = Boolean(
        filters.q ||
        filters.categoria ||
        filters.estado ||
        filters.disponibilidad,
    );

    const apply = (changes: Partial<ProductFilters>) => {
        const next = { ...filters, ...changes };
        const query = Object.fromEntries(
            Object.entries({
                q: next.q || undefined,
                categoria: next.categoria ? String(next.categoria) : undefined,
                estado: next.estado || undefined,
                disponibilidad: next.disponibilidad || undefined,
                orden: next.orden !== 'recientes' ? next.orden : undefined,
            }).filter(([, value]) => value !== undefined),
        ) as Record<string, string>;

        router.get(
            index.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['products', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="Productos SaaS" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Comercial"
                    title="Productos SaaS"
                    description="Catálogo de software que Metaline.dev ofrece por suscripción."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link href={categoriesIndex()}>
                                    <Tags />
                                    Categorías
                                </Link>
                            </Button>
                            {can.create && (
                                <Button asChild>
                                    <Link href={create()}>
                                        <Plus />
                                        Nuevo producto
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
                    <div className="flex flex-col gap-3 border-b border-border p-4 xl:flex-row xl:items-center">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por nombre, código, slug o dominio"
                                aria-label="Buscar productos"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <Select
                                value={
                                    filters.categoria
                                        ? String(filters.categoria)
                                        : ALL
                                }
                                onValueChange={(value) =>
                                    apply({
                                        categoria:
                                            value === ALL
                                                ? null
                                                : Number(value),
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full sm:w-[190px]"
                                    aria-label="Categoría"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>
                                        Todas las categorías
                                    </SelectItem>
                                    {options.categories.map((category) => (
                                        <SelectItem
                                            key={category.value}
                                            value={category.value}
                                        >
                                            {category.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Select
                                value={filters.disponibilidad ?? ALL}
                                onValueChange={(value) =>
                                    apply({
                                        disponibilidad:
                                            value === ALL
                                                ? null
                                                : (value as ProductFilters['disponibilidad']),
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full sm:w-[190px]"
                                    aria-label="Disponibilidad comercial"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>
                                        Disponibilidad: todas
                                    </SelectItem>
                                    {options.availabilities.map((option) => (
                                        <SelectItem
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Select
                                value={filters.orden}
                                onValueChange={(value) =>
                                    apply({
                                        orden: value as ProductFilters['orden'],
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full sm:w-[160px]"
                                    aria-label="Ordenar"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="recientes">
                                        Más recientes
                                    </SelectItem>
                                    <SelectItem value="nombre">
                                        Nombre (A–Z)
                                    </SelectItem>
                                    <SelectItem value="codigo">
                                        Código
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
                                            categoria: null,
                                            estado: null,
                                            disponibilidad: null,
                                        });
                                    }}
                                >
                                    <X />
                                </Button>
                            )}
                        </div>
                    </div>

                    {products.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Boxes className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'El catálogo está vacío'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : can.create
                                      ? 'Registra el primer producto para empezar.'
                                      : 'Todavía no se ha registrado ningún producto.'}
                            </p>
                            {!hasFilters && can.create && (
                                <Button asChild className="mt-2">
                                    <Link href={create()}>
                                        <Plus />
                                        Nuevo producto
                                    </Link>
                                </Button>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th
                                            scope="col"
                                            className="px-4 py-2.5 font-medium"
                                        >
                                            Producto
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium lg:table-cell"
                                        >
                                            Categoría
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium md:table-cell"
                                        >
                                            Versión
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 text-right font-medium xl:table-cell"
                                        >
                                            Módulos
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium md:table-cell"
                                        >
                                            Disponibilidad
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
                                    {products.data.map((product) => (
                                        <tr
                                            key={product.id}
                                            className="group hover:bg-muted/40"
                                        >
                                            <td className="px-4 py-3">
                                                <Link
                                                    href={show(product.id)}
                                                    className="flex items-start gap-3 outline-none"
                                                >
                                                    <ProductLogo
                                                        url={product.logoUrl}
                                                        className="mt-0.5"
                                                    />
                                                    <span className="min-w-0">
                                                        <span className="block font-medium group-focus-within:underline group-hover:underline">
                                                            {product.name}
                                                        </span>
                                                        <span className="mt-0.5 block font-mono text-xs text-muted-foreground">
                                                            {product.code}
                                                        </span>
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 text-muted-foreground lg:table-cell">
                                                {product.category ?? '—'}
                                            </td>
                                            <td className="hidden px-4 py-3 font-mono text-xs md:table-cell">
                                                {product.version ?? (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 text-right tabular-nums xl:table-cell">
                                                {formatNumber(
                                                    product.modulesCount,
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                <AvailabilityBadge
                                                    availability={
                                                        product.availability
                                                    }
                                                    label={
                                                        product.availabilityLabel
                                                    }
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                <ProductStatusBadge
                                                    status={product.status}
                                                    label={product.statusLabel}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {products.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={products} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Productos SaaS', href: index() }],
};
