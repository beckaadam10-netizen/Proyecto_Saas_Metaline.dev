import { Head, Link, router } from '@inertiajs/react';
import { Plus, Repeat, Search, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import {
    ExpiryCell,
    SubscriptionBadge,
} from '@/components/subscriptions/subscription-badge';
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
import { formatCurrency } from '@/lib/format';
import { create, index, show } from '@/routes/subscriptions';
import type {
    Option,
    Paginated,
    SubscriptionFilters,
    SubscriptionListItem,
    SubscriptionStatus,
} from '@/types';

type Props = {
    subscriptions: Paginated<SubscriptionListItem>;
    filters: SubscriptionFilters;
    statusCounts: Record<SubscriptionStatus, number>;
    options: {
        statuses: Option<SubscriptionStatus>[];
        clients: Option[];
        products: Option[];
        plans: Option[];
    };
    can: { create: boolean };
};

const ALL = 'todos';

export default function SubscriptionsIndex({
    subscriptions,
    filters,
    statusCounts,
    options,
    can,
}: Props) {
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<SubscriptionFilters>) => {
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
                only: ['subscriptions', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const idFilters = [
        {
            key: 'cliente',
            all: 'Todos los clientes',
            items: options.clients,
        },
        {
            key: 'producto',
            all: 'Todos los productos',
            items: options.products,
        },
        { key: 'plan', all: 'Todos los planes', items: options.plans },
    ] as const;

    return (
        <>
            <Head title="Suscripciones" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Comercial"
                    title="Suscripciones"
                    description="Contrataciones de productos SaaS, con su vencimiento y sus renovaciones."
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus />
                                    Nueva suscripción
                                </Link>
                            </Button>
                        )
                    }
                />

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
                                placeholder="Buscar por código, cliente, NIT o empresa"
                                aria-label="Buscar suscripciones"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            {idFilters.map(({ key, all, items }) => (
                                <Select
                                    key={key}
                                    value={
                                        filters[key]
                                            ? String(filters[key])
                                            : ALL
                                    }
                                    onValueChange={(value) =>
                                        apply({
                                            [key]:
                                                value === ALL
                                                    ? null
                                                    : Number(value),
                                        })
                                    }
                                >
                                    <SelectTrigger
                                        className="w-full xl:w-[220px]"
                                        aria-label={all}
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>
                                            {all}
                                        </SelectItem>
                                        {items.map((item) => (
                                            <SelectItem
                                                key={item.value}
                                                value={item.value}
                                            >
                                                {item.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            ))}
                            <Select
                                value={filters.vencimiento ?? ALL}
                                onValueChange={(value) =>
                                    apply({
                                        vencimiento:
                                            value === ALL
                                                ? null
                                                : (value as SubscriptionFilters['vencimiento']),
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full xl:w-[220px]"
                                    aria-label="Vencimiento"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>
                                        Cualquier vencimiento
                                    </SelectItem>
                                    <SelectItem value="proximas">
                                        Vencen en 30 días
                                    </SelectItem>
                                    <SelectItem value="atencion">
                                        En gracia o vencidas
                                    </SelectItem>
                                    <SelectItem value="pagadas">
                                        Pagadas, por registrar
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            {hasFilters && (
                                <Button
                                    variant="ghost"
                                    onClick={() => {
                                        setSearch('');
                                        apply({
                                            q: null,
                                            cliente: null,
                                            producto: null,
                                            plan: null,
                                            estado: null,
                                            vencimiento: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {subscriptions.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Repeat className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay suscripciones'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Aquí aparecerán las contrataciones de tus clientes.'}
                            </p>
                            {!hasFilters && can.create && (
                                <Button asChild className="mt-2">
                                    <Link href={create()}>
                                        <Plus />
                                        Nueva suscripción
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
                                            Cliente
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium md:table-cell"
                                        >
                                            Producto y plan
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 text-right font-medium lg:table-cell"
                                        >
                                            Precio
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium sm:table-cell"
                                        >
                                            Vencimiento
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
                                    {subscriptions.data.map((item) => (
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
                                                        {item.client.name}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs text-muted-foreground">
                                                        <span className="font-mono">
                                                            {item.code}
                                                        </span>
                                                        {item.tenantName !==
                                                            item.client.name &&
                                                            ` · ${item.tenantName}`}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.plan.name}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.product.name}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 text-right tabular-nums lg:table-cell">
                                                {formatCurrency(
                                                    item.price,
                                                    item.currency,
                                                )}
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.billingPeriodLabel}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                <ExpiryCell item={item} />
                                            </td>
                                            <td className="px-4 py-3">
                                                <SubscriptionBadge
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

                    {subscriptions.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={subscriptions} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

SubscriptionsIndex.layout = {
    breadcrumbs: [{ title: 'Suscripciones', href: index() }],
};
