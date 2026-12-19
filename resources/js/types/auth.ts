export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Role = {
    value: 'superadmin' | 'admin' | 'soporte' | 'facturacion';
    label: string;
};

/**
 * Permisos del usuario (App\Enums\Permission).
 * Solo para la interfaz: la autorización real ocurre en Laravel.
 */
export type Permission =
    | 'panel.ver'
    | 'clientes.ver'
    | 'clientes.gestionar'
    | 'productos.ver'
    | 'productos.gestionar'
    | 'proyectos.ver'
    | 'proyectos.crear'
    | 'proyectos.editar'
    | 'proyectos.archivar'
    | 'proyectos.importes'
    | 'proyectos.cobros'
    | 'proyectos.requerimientos'
    | 'proyectos.tareas'
    | 'proyectos.entregables'
    | 'tickets.gestionar'
    | 'mantenimiento.gestionar'
    | 'cotizaciones.gestionar'
    | 'cotizaciones.aprobar'
    | 'suscripciones.ver'
    | 'suscripciones.gestionar'
    | 'suscripciones.autorizar'
    | 'facturacion.ver'
    | 'facturacion.gestionar'
    | 'pagos.confirmar'
    | 'pagos.anular'
    | 'pagos.metodos'
    | 'documentos.gestionar'
    | 'documentos.anular'
    | 'documentos.emisor'
    | 'infraestructura.ver'
    | 'infraestructura.gestionar'
    | 'infraestructura.costos'
    | 'infraestructura.restaurar'
    | 'reportes.ver'
    | 'auditoria.ver'
    | 'seguridad.ver'
    | 'usuarios.gestionar'
    | 'seguridad.usuarios.ver'
    | 'seguridad.sesiones.ver'
    | 'seguridad.sesiones.revocar'
    | 'seguridad.eventos.revisar'
    | 'seguridad.incidentes.ver'
    | 'seguridad.incidentes.gestionar'
    | 'seguridad.api.ver'
    | 'seguridad.api.gestionar'
    | 'seguridad.politicas.ver'
    | 'seguridad.configurar';

/** Configuración pública de Cloudflare Turnstile (nunca incluye la clave secreta). */
export type TurnstileConfig = {
    enabled: boolean;
    siteKey: string | null;
};

export type Auth = {
    user: User;
    role: Role | null;
    permissions: Permission[];
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
