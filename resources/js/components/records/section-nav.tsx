import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';

export type Section = {
    label: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Solo se marca en su página exacta, no en las que cuelgan de ella. */
    exact?: boolean;
};

/** Secciones de un módulo, con aspecto de pestañas. */
export function SectionNav({
    label,
    sections,
}: {
    label: string;
    sections: Section[];
}) {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label={label}
            className="flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border"
        >
            {sections.map((section) => {
                const active = section.exact
                    ? isCurrentUrl(section.href)
                    : isCurrentOrParentUrl(section.href);

                return (
                    <Link
                        key={section.label}
                        href={section.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            '-mb-px shrink-0 border-b-2 px-3 py-2.5 text-sm whitespace-nowrap transition-colors',
                            active
                                ? 'border-primary font-medium dark:border-accent-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {section.label}
                    </Link>
                );
            })}
        </nav>
    );
}
