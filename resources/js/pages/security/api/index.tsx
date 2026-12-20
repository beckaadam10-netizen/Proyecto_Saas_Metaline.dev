import { Head, Link, router } from '@inertiajs/react';
import { KeyRound, Plus, Search, X } from 'lucide-react';
import { Pagination } from '@/components/pagination';
import { PageHeader } from '@/components/records/page-header';
import { StatusFilter } from '@/components/records/status-filter';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { CredentialBadge } from '@/components/security/credential-badge';
import { CredentialDialog } from '@/components/security/credential-dialog';
import { SecurityNav } from '@/components/security/security-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { formatDate, formatDateTime } from '@/lib/format';
import { index, show } from '@/routes/security/api';
import type {
    Credential,
    CredentialFormOptions,
    CredentialStatus,
    Option,
    Paginated,
} from '@/types';

type Filters = { q: string | null; estado: CredentialStatus | null };

type Props = {
    credentials: Paginated<Credential>;
    filters: Filters;
    statusCounts: Record<CredentialStatus, number>;
    statuses: Option<CredentialStatus>[];
    /** null si el usuario no puede crearlas. */
    form: CredentialFormOptions | null;
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function CredentialsIndex({
    credentials,
    filters,
    statusCounts,
    statuses,
    form,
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
                only: ['credentials', 'filters', 'statusCounts', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    return (
        <>
            <Head title="API y credenciales" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Seguridad"
                    title="API y credenciales"
                    description="Con qué se identifica cada instalación de un cliente ante Metaline. Ninguna comparte la suya con otra."
                    actions={
                        form && (
                            <CredentialDialog
                                options={form}
                                trigger={
                                    <Button>
                                        <Plus />
                                        Nueva credencial
                                    </Button>
                                }
                            />
                        )
                    }
                />
                <SecurityNav />

                <StatusFilter
                    options={statuses}
                    counts={statusCounts}
                    value={filters.estado}
                    onChange={(estado) => apply({ estado })}
                />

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
                                placeholder="Buscar por nombre, clave, instalación o cliente"
                                aria-label="Buscar credenciales"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        {hasFilters && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setSearch('');
                                    apply({ q: null, estado: null });
                                }}
                            >
                                <X />
                                Limpiar
                            </Button>
                        )}
                    </div>

                    {credentials.data.length === 0 ? (
                        <div className="p-4">
                            <TabEmptyState
                                icon={KeyRound}
                                title={
                                    hasFilters
                                        ? 'Sin resultados'
                                        : 'Aún no hay credenciales'
                                }
                                text={
                                    hasFilters
                                        ? 'Prueba con otra búsqueda o limpia los filtros.'
                                        : 'Crea una cuando el sistema de un cliente esté listo para comunicarse con Metaline.'
                                }
                            />
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Credencial
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden sm:table-cell ${HEADER}`}
                                        >
                                            Instalación
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Última comunicación
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Vence
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {credentials.data.map((item) => (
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
                                                    <span className="mt-0.5 block font-mono text-xs break-all text-muted-foreground">
                                                        {item.keyId}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 sm:table-cell">
                                                <span className="font-mono text-xs">
                                                    {item.installation}
                                                </span>
                                                <span className="block text-xs text-muted-foreground">
                                                    {item.client}
                                                </span>
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap text-muted-foreground lg:table-cell">
                                                {item.lastUsedAt
                                                    ? formatDateTime(
                                                          item.lastUsedAt,
                                                      )
                                                    : 'Nunca'}
                                            </td>
                                            <td className="hidden px-4 py-3 whitespace-nowrap text-muted-foreground lg:table-cell">
                                                {formatDate(item.expiresAt)}
                                            </td>
                                            <td className="px-4 py-3">
                                                <CredentialBadge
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

                    {credentials.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={credentials} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

CredentialsIndex.layout = {
    breadcrumbs: [{ title: 'API y credenciales', href: index() }],
};
