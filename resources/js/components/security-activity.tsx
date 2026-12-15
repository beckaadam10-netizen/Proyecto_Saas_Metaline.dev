import { CircleAlert, Info, ShieldAlert } from 'lucide-react';
import Heading from '@/components/heading';
import { LOCALE } from '@/lib/format';
import { cn } from '@/lib/utils';

export type SecurityActivityItem = {
    id: number;
    label: string;
    severity: 'info' | 'warning' | 'danger';
    ip: string | null;
    device: string | null;
    at: string;
    ago: string;
};

const severityStyles = {
    info: { icon: Info, className: 'bg-muted text-muted-foreground' },
    warning: {
        icon: CircleAlert,
        className:
            'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
    },
    danger: {
        icon: ShieldAlert,
        className: 'bg-accent text-accent-foreground',
    },
} as const;

/**
 * Últimos eventos de seguridad de la cuenta (inicios de sesión, 2FA,
 * cambios de contraseña...). Sirve para detectar accesos no reconocidos.
 */
export default function SecurityActivity({
    items,
}: {
    items: SecurityActivityItem[];
}) {
    const dateFormat = new Intl.DateTimeFormat(LOCALE, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Actividad reciente de tu cuenta"
                description="Si ves algo que no reconoces, cambia tu contraseña y cierra las demás sesiones."
            />

            {items.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Aún no hay actividad registrada.
                </p>
            ) : (
                <ul className="divide-y divide-border overflow-hidden rounded-lg border border-border">
                    {items.map((item) => {
                        const { icon: Icon, className } =
                            severityStyles[item.severity];

                        return (
                            <li
                                key={item.id}
                                className="flex items-start gap-3 px-4 py-3"
                            >
                                <span
                                    className={cn(
                                        'mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md',
                                        className,
                                    )}
                                >
                                    <Icon className="size-3.5" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="text-sm font-medium">
                                        {item.label}
                                    </p>
                                    <p className="mt-0.5 truncate text-xs text-muted-foreground">
                                        {[item.device, item.ip]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                </div>
                                <time
                                    dateTime={item.at}
                                    title={dateFormat.format(new Date(item.at))}
                                    className="shrink-0 text-xs text-muted-foreground"
                                >
                                    {item.ago}
                                </time>
                            </li>
                        );
                    })}
                </ul>
            )}
        </div>
    );
}
