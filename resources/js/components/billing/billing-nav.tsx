import { SectionNav } from '@/components/records/section-nav';
import { index as summary } from '@/routes/billing';
import { index as documents } from '@/routes/billing/documents';
import { index as methods } from '@/routes/billing/methods';
import { index as obligations } from '@/routes/billing/obligations';
import { index as payments } from '@/routes/billing/payments';

/** Secciones del módulo financiero. */
export function BillingNav() {
    return (
        <SectionNav
            label="Pagos y facturación"
            sections={[
                { label: 'Resumen', href: summary(), exact: true },
                { label: 'Cuentas por cobrar', href: obligations() },
                { label: 'Pagos', href: payments() },
                { label: 'Documentos', href: documents() },
                { label: 'Métodos de pago', href: methods() },
            ]}
        />
    );
}
