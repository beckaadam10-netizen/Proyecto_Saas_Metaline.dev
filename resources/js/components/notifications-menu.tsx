import { Link, usePage } from '@inertiajs/react';
import { Bell, CircleCheck, ShieldAlert, TriangleAlert } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { dashboard } from '@/routes';

/**
 * Campana de notificaciones: alertas de los últimos 7 días que el rol
 * puede ver (las calcula Laravel; ver HandleInertiaRequests).
 */
export function NotificationsMenu() {
    const notifications = usePage().props.notifications ?? [];
    const count = notifications.reduce((sum, item) => sum + item.count, 0);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative size-9 text-muted-foreground"
                    aria-label={
                        count > 0
                            ? `Notificaciones: ${count} sin revisar`
                            : 'Notificaciones'
                    }
                >
                    <Bell />
                    {count > 0 && (
                        <span className="absolute top-1.5 right-1.5 flex min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] leading-4 font-semibold text-primary-foreground">
                            {count > 99 ? '99+' : count}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <DropdownMenuLabel className="flex items-center justify-between">
                    Notificaciones
                    <span className="text-xs font-normal text-muted-foreground">
                        últimos 7 días
                    </span>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                {notifications.length === 0 ? (
                    <div className="flex items-center gap-2 px-2 py-4 text-sm text-muted-foreground">
                        <CircleCheck className="size-4 text-success" />
                        Sin notificaciones pendientes.
                    </div>
                ) : (
                    notifications.map((item) => {
                        const Icon =
                            item.key === 'security'
                                ? ShieldAlert
                                : TriangleAlert;

                        return (
                            <DropdownMenuItem key={item.key} asChild>
                                <Link
                                    href={item.href ?? dashboard()}
                                    className="flex cursor-pointer items-start gap-3 py-2.5"
                                >
                                    <Icon className="mt-0.5 size-4 shrink-0 text-accent-foreground" />
                                    <span className="min-w-0">
                                        <span className="block text-sm font-medium">
                                            {item.title}
                                        </span>
                                        {item.description && (
                                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                                {item.description}
                                            </span>
                                        )}
                                    </span>
                                </Link>
                            </DropdownMenuItem>
                        );
                    })
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
