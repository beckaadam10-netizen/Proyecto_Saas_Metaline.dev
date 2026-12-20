import { SectionNav } from '@/components/records/section-nav';
import { usePermissions } from '@/hooks/use-permissions';
import { activity } from '@/routes/security';
import { index as api } from '@/routes/security/api';
import { index as events } from '@/routes/security/events';
import { index as incidents } from '@/routes/security/incidents';
import { index as sessions } from '@/routes/security/sessions';
import { index as users } from '@/routes/security/users';

/** Secciones de Seguridad. Se suman con cada entrega. */
export function SecurityNav() {
    const { can } = usePermissions();

    return (
        <SectionNav
            label="Seguridad"
            sections={[
                ...(can('seguridad.usuarios.ver')
                    ? [{ label: 'Usuarios y accesos', href: users() }]
                    : []),
                ...(can('seguridad.sesiones.ver')
                    ? [{ label: 'Sesiones activas', href: sessions() }]
                    : []),
                { label: 'Eventos', href: events() },
                ...(can('seguridad.incidentes.ver')
                    ? [{ label: 'Incidentes', href: incidents() }]
                    : []),
                ...(can('auditoria.ver')
                    ? [{ label: 'Actividades', href: activity() }]
                    : []),
                ...(can('seguridad.api.ver')
                    ? [{ label: 'API', href: api() }]
                    : []),
            ]}
        />
    );
}
