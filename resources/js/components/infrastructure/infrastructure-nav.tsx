import { SectionNav } from '@/components/records/section-nav';
import { usePermissions } from '@/hooks/use-permissions';
import { index as installations } from '@/routes/infrastructure/installations';
import { index as providers } from '@/routes/infrastructure/providers';

/**
 * Secciones de Infraestructura Cloud. Quien solo ve costos no ve las
 * instalaciones. El resumen y los costos se suman en sus entregas.
 */
export function InfrastructureNav() {
    const { can } = usePermissions();

    return (
        <SectionNav
            label="Infraestructura Cloud"
            sections={[
                ...(can('infraestructura.ver')
                    ? [{ label: 'Instalaciones', href: installations() }]
                    : []),
                { label: 'Proveedores', href: providers() },
            ]}
        />
    );
}
