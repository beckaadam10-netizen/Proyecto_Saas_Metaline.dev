import { Link } from '@inertiajs/react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { index as documents } from '@/routes/billing/documents';
import { index as methods } from '@/routes/billing/methods';
import { index as obligations } from '@/routes/billing/obligations';
import { index as payments } from '@/routes/billing/payments';

const SECTIONS = [
    { label: 'Cuentas por cobrar', href: obligations() },
    { label: 'Pagos', href: payments() },
    { label: 'Documentos', href: documents() },
    { label: 'Métodos de pago', href: methods() },
];

/** Secciones del módulo financiero. */
export function BillingNav() {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <nav
            aria-label="Pagos y facturación"
            className="flex gap-1 overflow-x-auto overflow-y-hidden border-b border-border"
        >
            {SECTIONS.map((section) => {
                const active = isCurrentOrParentUrl(section.href);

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
