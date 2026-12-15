import { Head, Link, router } from '@inertiajs/react';
import { Building2, Plus, Search, User, Users, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { ClientStatusBadge } from '@/components/clients/client-status-badge';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/clients';
import type {
    ClientFilters,
    ClientListItem,
    ClientOptions,
    ClientStatus,
    Paginated,
} from '@/types';

type Props = {
    clients: Paginated<ClientListItem>;
    filters: ClientFilters;
    statusCounts: Record<ClientStatus, number>;
    options: ClientOptions;
    can: { create: boolean };
};

const ALL = 'todos';

export default function ClientsIndex({
    clients,
    filters,
    statusCounts,
    options,
    can,
}: Props) {
    const [search, setSearch] = useState(filters.q ?? '');
    const firstRender = useRef(true);
    const total = Object.values(statusCounts).reduce(
        (sum, count) => sum + count,
        0,
    );
    const hasFilters = Boolean(filters.q || filters.tipo || filters.estado);

    const apply = (changes: Partial<ClientFilters>) => {
        const next = { ...filters, ...changes };
        const query = Object.fromEntries(
            Object.entries({
                q: next.q || undefined,
                tipo: next.tipo || undefined,
                estado: next.estado || undefined,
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
                only: ['clients', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    // Búsqueda con espera de 350 ms para no consultar en cada tecla.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const timer = window.setTimeout(() => {
            if ((filters.q ?? '') !== search.trim()) {
                apply({ q: search.trim() || null });
            }
        }, 350);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <>
            <Head title="Clientes y empresas" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            Comercial
                        </p>
                        <h1 className="mt-1.5 text-2xl font-semibold tracking-tight">
                            Clientes y empresas
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Empresas y personas que contratan los servicios de
                            Metaline.dev.
                        </p>
                    </div>
                    {can.create && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Nuevo cliente
                            </Link>
                        </Button>
                    )}
                </header>

                {/* Filtros rápidos por estado */}
                <div
                    className="flex flex-wrap gap-2"
                    role="group"
                    aria-label="Filtrar por estado"
                >
                    {[
                        { value: null, label: 'Todos', count: total },
                        ...options.statuses.map((status) => ({
                            value: status.value,
                            label: status.label,
                            count: statusCounts[status.value],
                        })),
                    ].map((chip) => {
                        const active = filters.estado === chip.value;

                        return (
                            <button
                                key={chip.label}
                                type="button"
                                onClick={() => apply({ estado: chip.value })}
                                aria-pressed={active}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-full border px-3 py-1 text-sm transition-colors',
                                    active
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border bg-card hover:bg-muted',
                                )}
                            >
                                {chip.label}
                                <span
                                    className={cn(
                                        'text-xs tabular-nums',
                                        active
                                            ? 'text-primary-foreground/80'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {formatNumber(chip.count)}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    {/* Barra de búsqueda y filtros */}
                    <div className="flex flex-col gap-3 border-b border-border p-4 md:flex-row md:items-center">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por nombre, razón social, NIT, código o correo"
                                aria-label="Buscar clientes"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="flex gap-3">
                            <Select
                                value={filters.tipo ?? ALL}
                                onValueChange={(value) =>
                                    apply({
                                        tipo:
                                            value === ALL
                                                ? null
                                                : (value as ClientFilters['tipo']),
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full md:w-[150px]"
                                    aria-label="Tipo de cliente"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value={ALL}>
                                        Todos los tipos
                                    </SelectItem>
                                    {options.types.map((type) => (
                                        <SelectItem
                                            key={type.value}
                                            value={type.value}
                                        >
                                            {type.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Select
                                value={filters.orden}
                                onValueChange={(value) =>
                                    apply({
                                        orden: value as ClientFilters['orden'],
                                    })
                                }
                            >
                                <SelectTrigger
                                    className="w-full md:w-[170px]"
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
                                            tipo: null,
                                            estado: null,
                                        });
                                    }}
                                >
                                    <X />
                                </Button>
                            )}
                        </div>
                    </div>

                    {clients.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Users className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay clientes registrados'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra el primer cliente para empezar.'}
                            </p>
                            {!hasFilters && can.create && (
                                <Button asChild className="mt-2">
                                    <Link href={create()}>
                                        <Plus />
                                        Nuevo cliente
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
                                            NIT
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium lg:table-cell"
                                        >
                                            Contacto principal
                                        </th>
                                        <th
                                            scope="col"
                                            className="hidden px-4 py-2.5 font-medium xl:table-cell"
                                        >
                                            Ubicación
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
                                    {clients.data.map((client) => {
                                        const TypeIcon =
                                            client.type === 'empresa'
                                                ? Building2
                                                : User;

                                        return (
                                            <tr
                                                key={client.id}
                                                className="group hover:bg-muted/40"
                                            >
                                                <td className="px-4 py-3">
                                                    <Link
                                                        href={show(client.id)}
                                                        className="flex items-start gap-3 outline-none"
                                                    >
                                                        <span
                                                            className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-md bg-accent text-accent-foreground"
                                                            title={
                                                                client.typeLabel
                                                            }
                                                        >
                                                            <TypeIcon className="size-4" />
                                                        </span>
                                                        <span className="min-w-0">
                                                            <span className="block font-medium group-focus-within:underline group-hover:underline">
                                                                {
                                                                    client.tradeName
                                                                }
                                                            </span>
                                                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                                                <span className="font-mono">
                                                                    {
                                                                        client.code
                                                                    }
                                                                </span>
                                                                {client.legalName &&
                                                                    ` · ${client.legalName}`}
                                                            </span>
                                                        </span>
                                                    </Link>
                                                </td>
                                                <td className="hidden px-4 py-3 font-mono text-xs md:table-cell">
                                                    {client.taxId ?? (
                                                        <span className="text-muted-foreground">
                                                            —
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="hidden px-4 py-3 lg:table-cell">
                                                    {client.contact ? (
                                                        <>
                                                            <span className="block">
                                                                {
                                                                    client
                                                                        .contact
                                                                        .name
                                                                }
                                                            </span>
                                                            <span className="block text-xs text-muted-foreground">
                                                                {client.contact
                                                                    .email ??
                                                                    client
                                                                        .contact
                                                                        .phone ??
                                                                    ''}
                                                            </span>
                                                        </>
                                                    ) : (
                                                        <span className="text-muted-foreground">
                                                            —
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="hidden px-4 py-3 text-muted-foreground xl:table-cell">
                                                    {client.location || '—'}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <ClientStatusBadge
                                                        status={client.status}
                                                        label={
                                                            client.statusLabel
                                                        }
                                                    />
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {clients.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={clients} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ClientsIndex.layout = {
    breadcrumbs: [{ title: 'Clientes y empresas', href: index() }],
};
