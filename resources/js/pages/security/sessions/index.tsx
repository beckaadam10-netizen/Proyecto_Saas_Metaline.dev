import { Head, Link, router, usePoll } from '@inertiajs/react';
import { LogOut, Monitor, Search, Smartphone, X } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { Pagination } from '@/components/pagination';
import { Notice } from '@/components/records/notice';
import { PageHeader } from '@/components/records/page-header';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { PasswordConfirmField } from '@/components/security/password-confirm-field';
import { SecurityNav } from '@/components/security/security-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDateTime } from '@/lib/format';
import { destroy, index } from '@/routes/security/sessions';
import { show as showUser } from '@/routes/security/users';
import type { AdminSession, Paginated } from '@/types';

type Filters = { q: string | null; usuario: string | null };

type Props = {
    sessions: Paginated<AdminSession>;
    filters: Filters;
    /** Nombre de la cuenta, si se llegó desde su ficha. */
    filteredUser: string | null;
    lifetimeMinutes: number;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function SessionsIndex({
    sessions,
    filters,
    filteredUser,
    lifetimeMinutes,
}: Props) {
    usePoll(60_000, { only: ['sessions'] });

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
            <Head title="Sesiones activas" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="Sesiones activas"
                    description={`Dispositivos con el panel abierto. Una sesión se cierra sola tras ${lifetimeMinutes} minutos sin uso.`}
                />
                <SecurityNav />

                {filteredUser && (
                    <Notice>
                        <span className="flex flex-wrap items-center justify-between gap-3">
                            Solo las sesiones de {filteredUser}.
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => apply({ usuario: null })}
                            >
                                Ver todas
                            </Button>
                        </span>
                    </Notice>
                )}

                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <div className="flex gap-3 border-b border-border p-4">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Buscar por nombre, correo o IP"
                                aria-label="Buscar sesiones"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        {filters.q && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setSearch('');
                                    apply({ q: null });
                                }}
                            >
                                <X />
                                Limpiar
                            </Button>
                        )}
                    </div>

                    {sessions.data.length === 0 ? (
                        <div className="p-4">
                            <TabEmptyState
                                icon={Monitor}
                                title="Sin sesiones"
                                text="No hay sesiones abiertas que coincidan."
                            />
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Usuario
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Dispositivo
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Inicio
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Última actividad
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            <span className="sr-only">
                                                Acciones
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {sessions.data.map((item) => (
                                        <tr key={item.key}>
                                            <td className="px-4 py-3">
                                                {item.user ? (
                                                    <Link
                                                        href={showUser(
                                                            item.user.id,
                                                        )}
                                                        className="font-medium hover:underline"
                                                    >
                                                        {item.user.name}
                                                    </Link>
                                                ) : (
                                                    'Cuenta eliminada'
                                                )}
                                                {item.isCurrent && (
                                                    <Badge
                                                        variant="secondary"
                                                        className="ml-2"
                                                    >
                                                        Esta sesión
                                                    </Badge>
                                                )}
                                                <span className="block text-xs break-all text-muted-foreground">
                                                    {item.user?.email}
                                                </span>
                                                <span className="block text-xs text-muted-foreground md:hidden">
                                                    {item.device} ·{' '}
                                                    {item.ip ?? 'IP sin dato'}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                <span className="flex items-center gap-2">
                                                    {item.mobile ? (
                                                        <Smartphone className="size-4 text-muted-foreground" />
                                                    ) : (
                                                        <Monitor className="size-4 text-muted-foreground" />
                                                    )}
                                                    {item.device}
                                                </span>
                                                <span className="block pl-6 font-mono text-xs text-muted-foreground">
                                                    {item.ip ?? 'IP sin dato'}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap text-muted-foreground lg:table-cell">
                                                {item.startedAt
                                                    ? formatDateTime(
                                                          item.startedAt,
                                                      )
                                                    : 'No disponible'}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap sm:table-cell">
                                                {item.inUse
                                                    ? 'En uso'
                                                    : 'Sin uso'}
                                                <time
                                                    dateTime={item.lastActiveAt}
                                                    title={formatDateTime(
                                                        item.lastActiveAt,
                                                    )}
                                                    className="block text-xs text-muted-foreground"
                                                >
                                                    {item.lastActiveAgo}
                                                </time>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {item.user &&
                                                    item.canRevoke &&
                                                    !item.isCurrent && (
                                                        <ConfirmAction
                                                            trigger={
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                >
                                                                    <LogOut />
                                                                    Cerrar
                                                                </Button>
                                                            }
                                                            title="Cerrar sesión"
                                                            description={`${item.user.name}, ${item.device}, ${item.ip ?? 'IP sin dato'}. Tendrá que volver a iniciar sesión en ese dispositivo.`}
                                                            confirmLabel="Cerrar sesión"
                                                            form={destroy.form({
                                                                user: item.user
                                                                    .id,
                                                                key: item.key,
                                                            })}
                                                            destructive
                                                        >
                                                            {(errors) => (
                                                                <PasswordConfirmField
                                                                    errors={
                                                                        errors
                                                                    }
                                                                />
                                                            )}
                                                        </ConfirmAction>
                                                    )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {sessions.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={sessions} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

SessionsIndex.layout = {
    breadcrumbs: [{ title: 'Sesiones activas', href: index() }],
};
