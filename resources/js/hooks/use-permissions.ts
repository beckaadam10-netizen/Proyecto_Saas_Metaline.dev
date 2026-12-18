import { usePage } from '@inertiajs/react';
import type { ModuleNavGroup, Permission } from '@/types';

/**
 * Permisos del usuario actual, para mostrar u ocultar elementos.
 *
 * Importante: esto es solo presentación. Laravel valida cada permiso en
 * las rutas y Policies; ocultar un botón no protege nada por sí mismo.
 */
export function usePermissions() {
    const { auth } = usePage().props;
    const permissions = auth.permissions ?? [];

    const can = (permission: Permission): boolean =>
        permissions.includes(permission);

    /** Grupos de módulos filtrados a los que el usuario puede ver. */
    const visibleGroups = (groups: ModuleNavGroup[]): ModuleNavGroup[] =>
        groups
            .map((group) => ({
                ...group,
                // Con varios permisos, basta cualquiera de ellos.
                items: group.items.filter((item) =>
                    [item.permission].flat().some(can),
                ),
            }))
            .filter((group) => group.items.length > 0);

    return { permissions, can, visibleGroups };
}
