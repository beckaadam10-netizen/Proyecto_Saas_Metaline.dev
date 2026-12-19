/**
 * Módulo de seguridad (App\Support\SecurityPresenter).
 */
export type AccountStatus = 'activa' | 'pendiente' | 'desactivada';

export type AdminAccount = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    roleLabel: string;
    /** "pendiente": todavía no configuró su verificación en dos pasos. */
    status: AccountStatus;
    statusLabel: string;
    lastLoginAt: string | null;
    createdAt: string | null;
};

export type AdminSession = {
    /** Huella: no es el identificador real de la sesión. */
    key: string;
    user: {
        id: number;
        name: string;
        email: string;
        roleLabel: string | null;
    } | null;
    device: string;
    mobile: boolean;
    ip: string | null;
    isCurrent: boolean;
    /** Con actividad en los últimos 5 minutos. */
    inUse: boolean;
    /** null en las abiertas antes de que se registrara este dato. */
    startedAt: string | null;
    lastActiveAt: string;
    lastActiveAgo: string;
    canRevoke: boolean;
};
