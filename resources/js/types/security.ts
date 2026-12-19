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
