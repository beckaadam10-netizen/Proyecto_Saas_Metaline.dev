import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

/**
 * Paginación del servidor (Laravel LengthAwarePaginator).
 * Conserva los filtros: Laravel genera los enlaces con withQueryString().
 */
export function Pagination<T>({ paginator }: { paginator: Paginated<T> }) {
    if (paginator.last_page <= 1) {
        return null;
    }

    const [previous, ...rest] = paginator.links;
    const next = rest.pop();
    const pages = rest;

    const linkClass =
        'inline-flex h-8 min-w-8 items-center justify-center rounded-md px-2 text-sm transition-colors';

    return (
        <nav
            aria-label="Paginación"
            className="flex flex-wrap items-center justify-between gap-3"
        >
            <p className="text-xs text-muted-foreground">
                {paginator.from}–{paginator.to} de {paginator.total}
            </p>
            <div className="flex items-center gap-1">
                {previous?.url ? (
                    <Link
                        href={previous.url}
                        preserveScroll
                        className={cn(linkClass, 'hover:bg-muted')}
                        aria-label="Página anterior"
                    >
                        <ChevronLeft className="size-4" />
                    </Link>
                ) : (
                    <span
                        className={cn(linkClass, 'opacity-40')}
                        aria-hidden="true"
                    >
                        <ChevronLeft className="size-4" />
                    </span>
                )}

                {pages.map((link, index) =>
                    link.url ? (
                        <Link
                            key={`${link.label}-${index}`}
                            href={link.url}
                            preserveScroll
                            aria-current={link.active ? 'page' : undefined}
                            className={cn(
                                linkClass,
                                link.active
                                    ? 'bg-primary font-medium text-primary-foreground'
                                    : 'hover:bg-muted',
                            )}
                        >
                            {link.label}
                        </Link>
                    ) : (
                        <span
                            key={`${link.label}-${index}`}
                            className={cn(linkClass, 'text-muted-foreground')}
                        >
                            {link.label}
                        </span>
                    ),
                )}

                {next?.url ? (
                    <Link
                        href={next.url}
                        preserveScroll
                        className={cn(linkClass, 'hover:bg-muted')}
                        aria-label="Página siguiente"
                    >
                        <ChevronRight className="size-4" />
                    </Link>
                ) : (
                    <span
                        className={cn(linkClass, 'opacity-40')}
                        aria-hidden="true"
                    >
                        <ChevronRight className="size-4" />
                    </span>
                )}
            </div>
        </nav>
    );
}
