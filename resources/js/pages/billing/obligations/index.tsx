import { Head, Link, router } from '@inertiajs/react';
import { Banknote, Plus, ReceiptText, Search, X } from 'lucide-react';
import { ObligationBadge } from '@/components/billing/billing-badges';
import { BillingNav } from '@/components/billing/billing-nav';
import { DueCell } from '@/components/billing/due-cell';
import { Pagination } from '@/components/pagination';
import { KeyFact } from '@/components/records/facts';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatCurrency } from '@/lib/format';
import { index as billing } from '@/routes/billing';
import { create, index, show } from '@/routes/billing/obligations';
import { create as createPayment } from '@/routes/billing/payments';
import type {
    ObligationFilters,
    ObligationItem,
    ObligationStatus,
    Option,
    Paginated,
} from '@/types';

type Props = {
    obligations: Paginated<ObligationItem>;
    filters: ObligationFilters;
    totals: { currency: string; pending: number; overdue: number }[];
    statusCounts: Record<ObligationStatus, number>;
    options: {
        statuses: Option<ObligationStatus>[];
        serviceTypes: Option[];
        clients: Option[];
    };
    can: { create: boolean; registerPayment: boolean };
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function ObligationsIndex({
    obligations,
    filters,
    totals,
    statusCounts,
    options,
    can,
}: Props) {
    const hasFilters = Object.values(filters).some(Boolean);

    const apply = (changes: Partial<ObligationFilters>) => {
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
                only: ['obligations', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="Cuentas por cobrar" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Pagos y facturación"
                    title="Cuentas por cobrar"
                    description="Lo que tus clientes te deben. El saldo baja cuando se confirma un pago."
                    actions={
                        <>
                            {can.create && (
                                <Button variant="outline" asChild>
                                    <Link href={create()}>
                                        <Plus />
                                        Nueva cuenta
                                    </Link>
                                </Button>
                            )}
                            {can.registerPayment && (
                                <Button asChild>
                                    <Link href={createPayment()}>
                                        <Banknote />
                                        Registrar pago
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                />
                <BillingNav />

                {totals.length > 0 && (
                    <section
                        aria-label="Totales por cobrar"
                        className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4"
                    >
                        {totals.flatMap((total) => [
                            <KeyFact
                                key={`${total.currency}-pending`}
                                label={`Por cobrar en ${total.currency}`}
                                value={formatCurrency(
                                    total.pending,
                                    total.currency,
                                )}
                                hint="Incluye lo vencido"
                            />,
                            <KeyFact
                                key={`${total.currency}-overdue`}
                                label={`Vencido en ${total.currency}`}
                                value={formatCurrency(
                                    total.overdue,
                                    total.currency,
                                )}
                            />,
                        ])}
                    </section>
                )}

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
                                placeholder="Buscar por código, concepto o cliente"
                                aria-label="Buscar cuentas"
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
                                all="Todos los servicios"
                                items={options.serviceTypes}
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
                                            cliente: null,
                                            estado: null,
                                            tipo: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {obligations.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <ReceiptText className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay cuentas por cobrar'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra lo que un cliente te debe para poder aplicarle sus pagos.'}
                            </p>
                            {!hasFilters && can.create && (
                                <Button asChild className="mt-2">
                                    <Link href={create()}>
                                        <Plus />
                                        Nueva cuenta
                                    </Link>
                                </Button>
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
                                            Vencimiento
                                        </th>
                                        <th
                                            scope="col"
                                            className={`text-right ${HEADER}`}
                                        >
                                            Saldo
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
                                    {obligations.data.map((item) => (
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
                                                        <ObligationBadge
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
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.serviceTypeLabel}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                <DueCell item={item} />
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                <span className="font-medium">
                                                    {formatCurrency(
                                                        item.balance,
                                                        item.currency,
                                                    )}
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    de{' '}
                                                    {formatCurrency(
                                                        item.amount,
                                                        item.currency,
                                                    )}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                <ObligationBadge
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

                    {obligations.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={obligations} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ObligationsIndex.layout = {
    breadcrumbs: [
        { title: 'Pagos y facturación', href: billing() },
        { title: 'Cuentas por cobrar', href: index() },
    ],
};
