import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { usePermissions } from '@/hooks/use-permissions';
import type { ModuleNavGroup } from '@/types';

/**
 * Menú lateral agrupado por módulos.
 * Solo muestra los módulos que el rol del usuario puede ver.
 * Los módulos sin `href` se muestran atenuados, con un indicador y el
 * tooltip "Próximamente".
 */
export function NavMain({ groups }: { groups: ModuleNavGroup[] }) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { visibleGroups } = usePermissions();

    return (
        <>
            {visibleGroups(groups).map((group) => (
                <SidebarGroup key={group.label} className="px-2 py-1">
                    <SidebarGroupLabel className="text-[10.5px] font-semibold tracking-[0.14em] text-sidebar-foreground/55 uppercase">
                        {group.label}
                    </SidebarGroupLabel>
                    <SidebarMenu>
                        {group.items.map((item) => (
                            <SidebarMenuItem key={item.title}>
                                {item.href ? (
                                    <SidebarMenuButton
                                        asChild
                                        isActive={isCurrentOrParentUrl(
                                            item.href,
                                        )}
                                        tooltip={{ children: item.title }}
                                    >
                                        <Link href={item.href} prefetch>
                                            <item.icon />
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                ) : (
                                    <SidebarMenuButton
                                        aria-disabled="true"
                                        tooltip={{
                                            children: `${item.title} · Próximamente`,
                                        }}
                                        className="cursor-default text-sidebar-foreground/60 hover:bg-transparent hover:text-sidebar-foreground/60 active:bg-transparent active:text-sidebar-foreground/60"
                                    >
                                        <item.icon />
                                        <span className="truncate">
                                            {item.title}
                                        </span>
                                        <span
                                            aria-label="Próximamente"
                                            className="ml-auto size-1.5 shrink-0 rounded-full bg-sidebar-foreground/25"
                                        />
                                    </SidebarMenuButton>
                                )}
                            </SidebarMenuItem>
                        ))}
                    </SidebarMenu>
                </SidebarGroup>
            ))}
        </>
    );
}
