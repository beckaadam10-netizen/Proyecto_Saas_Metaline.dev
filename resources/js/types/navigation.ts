import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};

/**
 * Entrada del menú de módulos del panel.
 * Si no tiene `href`, el módulo aún no está disponible y se muestra
 * como "Próximamente" (sin enlace, para no apuntar a rutas inexistentes).
 */
export type ModuleNavItem = {
    title: string;
    description: string;
    icon: LucideIcon;
    href?: NonNullable<InertiaLinkProps['href']>;
};

export type ModuleNavGroup = {
    label: string;
    items: ModuleNavItem[];
};
