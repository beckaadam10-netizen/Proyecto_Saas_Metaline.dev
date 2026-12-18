import { SectionNav } from '@/components/records/section-nav';
import { usePermissions } from '@/hooks/use-permissions';
import { index as overview } from '@/routes/infrastructure';
import { index as costs } from '@/routes/infrastructure/costs';
import { index as installations } from '@/routes/infrastructure/installations';
import { index as providers } from '@/routes/infrastructure/providers';

/**
 * Secciones de Infraestructura Cloud. Quien solo ve costos no ve las
 * instalaciones, y Soporte no ve los costos.
 */
export function InfrastructureNav() {
    const { can } = usePermissions();

    return (
        <SectionNav
            label="Infraestructura Cloud"
            sections={[
                ...(can('infraestructura.ver')
                    ? [
                          { label: 'Resumen', href: overview(), exact: true },
                          { label: 'Instalaciones', href: installations() },
                      ]
                    : []),
                { label: 'Proveedores', href: providers() },
                ...(can('infraestructura.costos')
                    ? [{ label: 'Costos', href: costs() }]
                    : []),
            ]}
        />
    );
}
