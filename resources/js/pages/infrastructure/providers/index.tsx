import { Head, Link, router } from '@inertiajs/react';
import { Cloud, ExternalLink, Plus, Search, X } from 'lucide-react';
import { InfrastructureNav } from '@/components/infrastructure/infrastructure-nav';
import { ProviderBadge } from '@/components/infrastructure/provider-badge';
import { ProviderDialog } from '@/components/infrastructure/provider-dialog';
import { Pagination } from '@/components/pagination';
import { ActionButton } from '@/components/records/action-button';
import { FilterSelect } from '@/components/records/filter-fields';
import { PageHeader } from '@/components/records/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useDebouncedSearch } from '@/hooks/use-debounced-search';
import { index as infrastructure } from '@/routes/infrastructure';
import { common, index, show } from '@/routes/infrastructure/providers';
import type {
    InfrastructureProvider,
    Paginated,
    ProviderOptions,
    ProviderStatus,
} from '@/types';

type Filters = {
    q: string | null;
    tipo: string | null;
    estado: ProviderStatus | null;
};

type Props = {
    providers: Paginated<InfrastructureProvider>;
    filters: Filters;
    options: ProviderOptions;
    can: { manage: boolean; addCommon: boolean };
};

const HEADER = 'px-4 py-2.5 font-medium';

export default function ProvidersIndex({
    providers,
    filters,
    options,
    can,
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
                only: ['providers', 'filters', 'errors'],
            },
        );
    };

    const [search, setSearch] = useDebouncedSearch(filters.q, (q) =>
        apply({ q }),
    );

    const createButton = can.manage && (
        <ProviderDialog
            options={options}
            trigger={
                <Button>
                    <Plus />
                    Nuevo proveedor
                </Button>
            }
        />
    );

    const commonButton = can.addCommon && (
        <ActionButton variant="outline" action={common()}>
            Agregar los habituales
        </ActionButton>
    );

    return (
        <>
            <Head title="Proveedores de infraestructura" />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Infraestructura Cloud"
                    title="Proveedores"
                    description="Empresas que proveen servidores, nube, dominios y almacenamiento. Solo se registran: no hay conexión automática con ellas."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {commonButton}
                            {createButton}
                        </div>
                    }
                />
                <InfrastructureNav />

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
                                placeholder="Buscar por código, nombre, servicio o cuenta"
                                aria-label="Buscar proveedores"
                                maxLength={100}
                                className="pl-9"
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2 xl:flex">
                            <FilterSelect
                                all="Todos los tipos"
                                items={options.types}
                                value={filters.tipo}
                                onChange={(tipo) => apply({ tipo })}
                            />
                            <FilterSelect
                                all="Cualquier estado"
                                items={options.statuses}
                                value={filters.estado}
                                onChange={(estado) =>
                                    apply({
                                        estado: estado as ProviderStatus | null,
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
                                            tipo: null,
                                            estado: null,
                                        });
                                    }}
                                >
                                    <X />
                                    Limpiar
                                </Button>
                            )}
                        </div>
                    </div>

                    {providers.data.length === 0 ? (
                        <div className="flex flex-col items-center gap-2 px-4 py-16 text-center">
                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                <Cloud className="size-5" />
                            </span>
                            <p className="font-medium">
                                {hasFilters
                                    ? 'Sin resultados'
                                    : 'Aún no hay proveedores'}
                            </p>
                            <p className="max-w-sm text-sm text-muted-foreground">
                                {hasFilters
                                    ? 'Prueba con otra búsqueda o limpia los filtros.'
                                    : 'Registra con quién contratas servidores, dominios o almacenamiento. Puedes empezar con los habituales.'}
                            </p>
                            {!hasFilters && (
                                <div className="mt-2 flex flex-wrap justify-center gap-2">
                                    {commonButton}
                                    {createButton}
                                </div>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                        <th scope="col" className={HEADER}>
                                            Proveedor
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden md:table-cell ${HEADER}`}
                                        >
                                            Tipo
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Página web
                                        </th>
                                        <th
                                            scope="col"
                                            className={`hidden lg:table-cell ${HEADER}`}
                                        >
                                            Integración
                                        </th>
                                        <th scope="col" className={HEADER}>
                                            Estado
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {providers.data.map((item) => (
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
                                                    <span className="mt-0.5 block font-mono text-xs text-muted-foreground">
                                                        {item.code}
                                                    </span>
                                                </Link>
                                            </td>
                                            <td className="hidden px-4 py-3 md:table-cell">
                                                {item.typeLabel}
                                            </td>
                                            <td className="hidden px-4 py-3 lg:table-cell">
                                                {item.website ? (
                                                    <a
                                                        href={item.website}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="inline-flex items-center gap-1 break-all hover:underline"
                                                    >
                                                        {item.website.replace(
                                                            /^https?:\/\//,
                                                            '',
                                                        )}
                                                        <ExternalLink className="size-3.5 shrink-0" />
                                                    </a>
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        —
                                                    </span>
                                                )}
                                            </td>
                                            <td className="hidden px-4 py-3 text-muted-foreground lg:table-cell">
                                                {item.integrationLabel}
                                            </td>
                                            <td className="px-4 py-3">
                                                <ProviderBadge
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

                    {providers.last_page > 1 && (
                        <div className="border-t border-border px-4 py-3">
                            <Pagination paginator={providers} />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ProvidersIndex.layout = {
    breadcrumbs: [
        { title: 'Infraestructura Cloud', href: infrastructure() },
        { title: 'Proveedores', href: index() },
    ],
};
