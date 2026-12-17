import { SectionNav } from '@/components/records/section-nav';
import { usePermissions } from '@/hooks/use-permissions';
import { index as projects } from '@/routes/projects';
import { index as quotations } from '@/routes/projects/quotations';

/** Secciones de Sistemas a la medida. Soporte no ve cotizaciones. */
export function ProjectNav() {
    const { can } = usePermissions();

    if (!can('proyectos.importes')) {
        return null;
    }

    return (
        <SectionNav
            label="Sistemas a la medida"
            sections={[
                { label: 'Proyectos', href: projects(), exact: true },
                { label: 'Cotizaciones', href: quotations() },
            ]}
        />
    );
}
