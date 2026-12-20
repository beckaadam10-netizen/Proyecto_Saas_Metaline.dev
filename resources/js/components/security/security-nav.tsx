import { SectionNav } from '@/components/records/section-nav';
import { usePermissions } from '@/hooks/use-permissions';
import {
    activity,
    index as overview,
    policies,
    settings,
} from '@/routes/security';
import { index as api } from '@/routes/security/api';
import { index as events } from '@/routes/security/events';
import { index as incidents } from '@/routes/security/incidents';
import { index as sessions } from '@/routes/security/sessions';
import { index as users } from '@/routes/security/users';

/** Secciones de Seguridad. */
export function SecurityNav() {
    const { can } = usePermissions();

    return (
        <SectionNav
            label="Seguridad"
            sections={[
                { label: 'Resumen', href: overview(), exact: true },
                ...(can('seguridad.usuarios.ver')
                    ? [{ label: 'Usuarios', href: users() }]
                    : []),
                ...(can('seguridad.sesiones.ver')
                    ? [{ label: 'Sesiones', href: sessions() }]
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
                ...(can('seguridad.politicas.ver')
                    ? [{ label: 'Políticas', href: policies() }]
                    : []),
                ...(can('seguridad.configurar')
                    ? [{ label: 'Configuración', href: settings() }]
                    : []),
            ]}
        />
    );
}
