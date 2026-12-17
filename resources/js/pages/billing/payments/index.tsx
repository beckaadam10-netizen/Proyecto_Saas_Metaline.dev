import { Head, Link, router } from '@inertiajs/react';
import { Banknote, Search, Wallet, X } from 'lucide-react';
import { PaymentBadge } from '@/components/billing/billing-badges';
import { BillingNav } from '@/components/billing/billing-nav';
import { Pagination } from '@/components/pagination';
import { FilterDate, FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency, formatDate } from '@/lib/format';
import { index as billing } from '@/routes/billing';
import { create, index, show } from '@/routes/billing/payments';
import type {
    Option,
    Paginated,
    PaymentFilters,
    PaymentItem,
    PaymentStatus,
} from '@/types';

type Props = {
    payments: Paginated<PaymentItem>;
    filters: PaymentFilters;
    statusCounts: Record<PaymentStatus, number>;
    options: {
        statuses: Option<PaymentStatus>[];
        clients: Option[];
        methods: Option[];
    };
    can: { create: boolean };
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function PaymentsIndex({
    payments,
    filters,
    statusCounts,
    options,
    can,
}: Props) {
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<PaymentFilters>) => {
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
                only: ['payments', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const registerButton = (
        <Button asChild>
            <Link href={create()}>
                <Banknote />
                Registrar pago
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Pagos" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Pagos"
                    description="Dinero recibido de tus clientes. Un pago solo cuenta como ingreso cuando se confirma."
                    actions={can.create && registerButton}
                />
                <BillingNav />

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
                                placeholder="Buscar por código, referencia, concepto o cliente"
                                aria-label="Buscar pagos"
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
                                    apply({
                                        cliente: value ? Number(value) : null,
                                    })
                                }
                            />
                            <FilterSelect
                                all="Todos los métodos"
                                items={options.methods}
                                value={filters.metodo}
                                onChange={(value) =>
                                    apply({
                                        metodo: value ? Number(value) : null,
                                    })
                                }
                            />
                            {/* Un rango al revés no se envía: se quita el otro extremo. */}
                            <FilterDate
                                label="Desde"
                                value={filters.desde}
                                onChange={(desde) =>
                                    apply({
                                        desde,
                                        hasta:
                                            desde &&
                                            filters.hasta &&
                                            filters.hasta < desde
                                                ? null
                                                : filters.hasta,
                                    })
                                }
                            />
                            <FilterDate
                                label="Hasta"
                                value={filters.hasta}
                                onChange={(hasta) =>
                                    apply({
                                        hasta,
                                        desde:
                                            hasta &&
                                            filters.desde &&
                                            filters.desde > hasta
                                                ? null
                                                : filters.desde,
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
                                            cliente: null,
                                            estado: null,
                                            metodo: null,
                                            desde: null,
                                            hasta: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {payments.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Wallet className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay pagos'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Aquí aparecerán los pagos que registres.'}
                            </p>
                            {!hasFilters && can.create && (
                                <div className="mt-2">{registerButton}</div>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Cliente
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Concepto
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Método
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Fecha
                                        </th>
                                        <th
                                            scope="col"
                                            className={`text-right ${HEADER}`}
                                        >
                                            Monto
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {payments.data.map((item) => (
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
                                                    <span className="mt-0.5 block font-mono text-xs text-muted-foreground">
                                                        {item.code}
                                                    </span>
                                                    <span className="mt-1.5 block sm:hidden">
                                                        <PaymentBadge
                                                            status={item.status}
                                                            label={
                                                                item.statusLabel
                                                            }
                                                        />
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.concept}
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                {item.method}
                                                {item.reference && (
                                                    <span className="block text-xs break-all text-muted-foreground">
                                                        Ref. {item.reference}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap lg:table-cell">
                                                <time dateTime={item.paidOn}>
                                                    {formatDate(item.paidOn)}
                                                </time>
                                            </td>
                                            <td className="px-4 py-3 text-right font-medium tabular-nums">
                                                {formatCurrency(
                                                    item.amount,
                                                    item.currency,
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                <PaymentBadge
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

                    {payments.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={payments} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

PaymentsIndex.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: billing() },
        { title: 'Pagos', href: index() },
    ],
};
