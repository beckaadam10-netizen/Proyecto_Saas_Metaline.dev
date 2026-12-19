import { Head, Link, router } from '@inertiajs/react';
import { Search, UserPlus, Users, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { AccountBadge } from '@/components/security/account-badge';
import { SecurityNav } from '@/components/security/security-nav';
import { UserDialog } from '@/components/security/user-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDate, formatDateTime } from '@/lib/format';
import { index, show } from '@/routes/security/users';
import type { AccountStatus, AdminAccount, Option, Paginated } from '@/types';

type Filters = {
    q: string | null;
    rol: string | null;
    estado: AccountStatus | null;
};

type Props = {
    users: Paginated<AdminAccount>;
    filters: Filters;
    statusCounts: Record<AccountStatus, number>;
    roles: Option[];
    canCreate: boolean;
};

const STATUSES: Option<AccountStatus>[] = [
    { value: 'activa', label: 'Activas' },
    { value: 'pendiente', label: 'Sin completar' },
    { value: 'desactivada', label: 'Desactivadas' },
];

const HEADER = 'px-4 py-2.5 font-medium';

export default function UsersIndex({
    users,
    filters,
    statusCounts,
    roles,
    canCreate,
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
                only: ['users', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="Usuarios y accesos" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="Usuarios y accesos"
                    description="Cuentas del equipo de Metaline que entran a este panel. Los usuarios de los sistemas de tus clientes no están aquí."
                    actions={
                        canCreate && (
                            <UserDialog
                                roles={roles}
                                trigger={
                                    <Button>
                                        <UserPlus />
                                        Nueva cuenta
                                    </Button>
                                }
                            />
                        )
                    }
                />
                <SecurityNav />

                <StatusFilter
                    options={STATUSES}
                    counts={statusCounts}
                    value={filters.estado}
                    onChange={(estado) => apply({ estado })}
                />

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <div className="flex flex-col gap-3 border-b border-border p-4 sm:flex-row">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por nombre o correo"
                                aria-label="Buscar cuentas"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <FilterSelect
                            all="Todos los roles"
                            items={roles}
                            value={filters.rol}
                            onChange={(rol) => apply({ rol })}
                        />
                        {hasFilters && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setSearch('');
                                    apply({ q: null, rol: null, estado: null });
                                }}
                            >
                                <X />
                                Limpiar
                            </Button>
                        )}
                    </div>

                    {users.data.length === 0 ? (
                        <div className="p-4">
                            <TabEmptyState
                                icon={Users}
                                title="Sin resultados"
                                text="Prueba con otra búsqueda o limpia los filtros."
                            />
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Cuenta
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Rol
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Último acceso
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Creada
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {users.data.map((item) => (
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
                                                    <span className="mt-0.5 block text-xs break-all text-muted-foreground">
                                                        {item.email}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                {item.roleLabel}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap text-muted-foreground lg:table-cell">
                                                {item.lastLoginAt
                                                    ? formatDateTime(
                                                          item.lastLoginAt,
                                                      )
                                                    : 'Sin registro'}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap text-muted-foreground lg:table-cell">
                                                {item.createdAt
                                                    ? formatDate(item.createdAt)
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <AccountBadge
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

                    {users.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={users} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Usuarios y accesos', href: index() }],
};
