import { Head, usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';
import { BrandLines } from '@/components/brand-lines';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { moduleGroups } from '@/config/modules';
import { usePermissions } from '@/hooks/use-permissions';
import { dashboard } from '@/routes';

type EnvironmentInfo = {
    app: string;
    env: string;
    debug: boolean;
    laravel: string;
    php: string;
    database: {
        connected: boolean;
        driver: string;
        version: string | null;
    };
};

export default function Dashboard({
    environment,
}: {
    environment: EnvironmentInfo;
}) {
    const { auth } = usePage().props;
    const { visibleGroups } = usePermissions();
    const firstName = auth.user.name.split(' ')[0];
    const today = new Intl.DateTimeFormat('es-MX', {
        dateStyle: 'full',
    }).format(new Date());

    // Los módulos de "General" ya están en uso; aquí se muestran los pendientes.
    const plannedGroups = visibleGroups(moduleGroups).filter(
        (group) => group.label !== 'General',
    );

    return (
        <>
            <Head title="Panel principal" />

            <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
                {/* Encabezado de bienvenida */}
                <section className="relative overflow-hidden rounded-xl bg-wine-900 px-6 py-8 text-white md:px-10 md:py-10 dark:bg-wine-950 dark:ring-1 dark:ring-sidebar-border">
                    <BrandLines
                        accent={false}
                        className="absolute inset-y-0 right-0 hidden h-full w-[34%] text-white xl:block"
                    />
                    <div className="relative max-w-2xl">
                        <p className="font-mono text-[11px] font-medium tracking-[0.18em] text-steel uppercase">
                            Panel de administración
                            {auth.role ? ` · ${auth.role.label}` : ''}
                        </p>
                        <h1 className="mt-3 text-3xl font-semibold tracking-tight md:text-4xl">
                            Hola, {firstName}
                        </h1>
                        <p className="mt-3 text-[15px] leading-relaxed text-white/75">
                            Esta es la base de la plataforma central de
                            Metaline.dev. Los módulos de gestión se habilitarán
                            por etapas desde este panel.
                        </p>
                        <p className="mt-6 text-sm text-white/55 first-letter:uppercase">
                            {today}
                        </p>
                    </div>
                </section>

                {/* Estado del entorno */}
                <section aria-labelledby="env-title">
                    <div className="mb-3 flex items-baseline justify-between gap-4">
                        <h2
                            id="env-title"
                            className="text-sm font-semibold tracking-tight"
                        >
                            Estado del entorno
                        </h2>
                        <p className="text-xs text-muted-foreground">
                            Verificación técnica de la instalación
                        </p>
                    </div>
                    <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-border bg-border sm:grid-cols-3 xl:grid-cols-6">
                        <EnvStat label="Base de datos">
                            {environment.database.connected ? (
                                <span className="inline-flex items-center gap-1.5 text-success">
                                    <CircleCheck className="size-4" />
                                    Conectada
                                </span>
                            ) : (
                                <span className="inline-flex items-center gap-1.5 text-destructive-foreground">
                                    <CircleAlert className="size-4" />
                                    Sin conexión
                                </span>
                            )}
                        </EnvStat>
                        <EnvStat label="Motor">
                            <Mono>
                                {environment.database.driver}
                                {environment.database.version
                                    ? ` ${environment.database.version}`
                                    : ''}
                            </Mono>
                        </EnvStat>
                        <EnvStat label="Laravel">
                            <Mono>{environment.laravel}</Mono>
                        </EnvStat>
                        <EnvStat label="PHP">
                            <Mono>{environment.php}</Mono>
                        </EnvStat>
                        <EnvStat label="Entorno">
                            <Mono>{environment.env}</Mono>
                        </EnvStat>
                        <EnvStat label="Depuración">
                            <Mono>
                                {environment.debug ? 'activa' : 'inactiva'}
                            </Mono>
                        </EnvStat>
                    </dl>
                </section>

                <div>
                    {/* Mapa de módulos */}
                    <Card className="gap-0 py-0">
                        <CardHeader className="border-b border-border py-5">
                            <CardTitle className="text-base">
                                Mapa de módulos
                            </CardTitle>
                            <CardDescription>
                                Estructura de la plataforma. Cada módulo se
                                activará al completar su etapa de desarrollo.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-px overflow-hidden rounded-b-xl bg-border p-0 sm:grid-cols-2 lg:grid-cols-3">
                            {plannedGroups.map((group) => (
                                <div
                                    key={group.label}
                                    className="flex flex-col gap-4 bg-card p-5"
                                >
                                    <p className="font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                                        {group.label}
                                    </p>
                                    <ul className="flex flex-col gap-3.5">
                                        {group.items.map((item) => (
                                            <li
                                                key={item.title}
                                                className="flex items-start gap-3"
                                            >
                                                <span className="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-accent text-accent-foreground">
                                                    <item.icon className="size-3.5" />
                                                </span>
                                                <span className="min-w-0">
                                                    <span className="block text-sm leading-tight font-medium">
                                                        {item.title}
                                                    </span>
                                                    <span className="mt-0.5 block text-xs leading-snug text-muted-foreground">
                                                        {item.description}
                                                    </span>
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

function EnvStat({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex flex-col gap-1.5 bg-card px-5 py-4">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium">{children}</dd>
        </div>
    );
}

function Mono({ children }: { children: React.ReactNode }) {
    return <span className="font-mono text-[13px]">{children}</span>;
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Panel principal',
            href: dashboard(),
        },
    ],
};
