import type { Auth } from '@/types/auth';
import type { DashboardAlert } from '@/types/dashboard';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            /** Alertas de los últimos 7 días para la campana de la barra superior. */
            notifications?: DashboardAlert[];
            [key: string]: unknown;
        };
    }
}
