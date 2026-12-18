import { SectionNav } from '@/components/records/section-nav';
import { index as providers } from '@/routes/infrastructure/providers';

/**
 * Secciones de Infraestructura Cloud. Resumen, instalaciones y costos se
 * suman en sus entregas.
 */
export function InfrastructureNav() {
    return (
        <SectionNav
            label="Infraestructura Cloud"
            sections={[{ label: 'Proveedores', href: providers() }]}
        />
    );
}
