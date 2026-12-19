import { SectionNav } from '@/components/records/section-nav';
import { usePermissions } from '@/hooks/use-permissions';
import { index as users } from '@/routes/security/users';

/** Secciones de Seguridad. Se suman con cada entrega. */
export function SecurityNav() {
    const { can } = usePermissions();

    return (
        <SectionNav
            label="Seguridad"
            sections={
                can('seguridad.usuarios.ver')
                    ? [{ label: 'Usuarios y accesos', href: users() }]
                    : []
            }
        />
    );
}
