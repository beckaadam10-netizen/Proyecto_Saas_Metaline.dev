import { SectionNav } from '@/components/records/section-nav';
import { usePermissions } from '@/hooks/use-permissions';
import { index as projects } from '@/routes/projects';
import { index as maintenance } from '@/routes/projects/maintenance';
import { index as quotations } from '@/routes/projects/quotations';
import { index as tickets } from '@/routes/projects/tickets';

/** Secciones de Sistemas a la medida. Soporte no ve cotizaciones. */
export function ProjectNav() {
    const { can } = usePermissions();

    return (
        <SectionNav
            label="Sistemas a la medida"
            sections={[
                { label: 'Proyectos', href: projects(), exact: true },
                ...(can('proyectos.importes')
                    ? [{ label: 'Cotizaciones', href: quotations() }]
                    : []),
                { label: 'Mantenimiento', href: maintenance() },
                { label: 'Soporte', href: tickets() },
            ]}
        />
    );
}
