import { Link } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarSeparator,
} from '@/components/ui/sidebar';
import { moduleGroups } from '@/config/modules';
import { dashboard } from '@/routes';

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="pb-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-transparent active:bg-transparent"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarSeparator className="mx-3" />

            <SidebarContent className="py-2">
                <NavMain groups={moduleGroups} />
            </SidebarContent>

            {/* El perfil y las notificaciones están en la barra superior (Topbar). */}
            <SidebarFooter className="px-4 pb-4 group-data-[collapsible=icon]:hidden">
                <p className="font-mono text-[10px] tracking-wider text-sidebar-foreground/40">
                    © {new Date().getFullYear()} Metaline.dev
                </p>
            </SidebarFooter>
        </Sidebar>
    );
}
