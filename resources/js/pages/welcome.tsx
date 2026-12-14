import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Lock } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { AppearanceToggle } from '@/components/appearance-toggle';
import { BrandLines } from '@/components/brand-lines';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

const pillars = [
    {
        code: '01',
        title: 'Gestión comercial',
        text: 'Clientes, productos SaaS, sistemas a la medida, planes, suscripciones y facturación.',
    },
    {
        code: '02',
        title: 'Infraestructura',
        text: 'Servidores, dominios, bases de datos, respaldos y monitoreo en un solo inventario.',
    },
    {
        code: '03',
        title: 'Seguridad y auditoría',
        text: 'Control de accesos, reportes y bitácora completa de cada operación.',
    },
];

export default function Welcome() {
    const { auth } = usePage().props;
    const year = new Date().getFullYear();

    return (
        <>
            <Head title="Bienvenida" />

            <div className="flex min-h-svh flex-col bg-background lg:flex-row">
                {/* Panel de marca */}
                <aside className="relative flex flex-col justify-between overflow-hidden bg-wine-900 px-6 py-8 text-white sm:px-10 lg:min-h-svh lg:w-[44%] lg:px-14 lg:py-12 dark:bg-wine-950">
                    <BrandLines className="absolute inset-x-0 bottom-0 hidden h-[34%] w-full text-white lg:block" />

                    <div className="relative flex items-center gap-3">
                        <div className="flex size-10 items-center justify-center rounded-lg bg-white text-wine-900">
                            <AppLogoIcon className="size-6" />
                        </div>
                        <div>
                            <p className="text-lg leading-tight font-semibold tracking-tight">
                                Metaline<span className="text-steel">.dev</span>
                            </p>
                            <p className="text-[10px] leading-tight font-medium tracking-[0.14em] text-white/60 uppercase">
                                Desarrollo y administración de sistemas
                            </p>
                        </div>
                    </div>

                    <div className="relative mt-16 max-w-md lg:mt-0">
                        <h1 className="text-3xl leading-[1.15] font-semibold tracking-tight sm:text-4xl lg:text-[2.75rem]">
                            Clientes, productos e infraestructura.
                            <span className="text-steel">
                                {' '}
                                Un solo punto de control.
                            </span>
                        </h1>
                    </div>

                    <p className="relative mt-16 font-mono text-[11px] tracking-wider text-white/45 lg:mt-0">
                        © {year} Metaline.dev
                    </p>
                </aside>

                {/* Contenido */}
                <main className="relative flex flex-1 flex-col px-6 py-8 sm:px-10 lg:px-16 lg:py-12">
                    <div className="flex justify-end">
                        <AppearanceToggle />
                    </div>

                    <div className="mx-auto flex w-full max-w-lg flex-1 flex-col justify-center py-12">
                        <p className="inline-flex items-center gap-2 font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            <Lock className="size-3.5" />
                            Acceso restringido
                        </p>

                        <h2 className="mt-4 text-2xl font-semibold tracking-tight sm:text-3xl">
                            Plataforma central de administración
                        </h2>
                        <p className="mt-3 leading-relaxed text-muted-foreground">
                            Panel exclusivo para el equipo de
                            superadministración de Metaline.dev.
                        </p>

                        <ol className="mt-10 flex flex-col border-t border-border">
                            {pillars.map((pillar) => (
                                <li
                                    key={pillar.code}
                                    className="flex gap-5 border-b border-border py-5"
                                >
                                    <span className="pt-0.5 font-mono text-xs font-medium text-primary dark:text-accent-foreground">
                                        {pillar.code}
                                    </span>
                                    <div>
                                        <h3 className="text-sm font-semibold">
                                            {pillar.title}
                                        </h3>
                                        <p className="mt-1 text-sm leading-relaxed text-muted-foreground">
                                            {pillar.text}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ol>

                        <div className="mt-10">
                            <Button asChild size="lg" className="h-11 px-6">
                                {auth.user ? (
                                    <Link href={dashboard()}>
                                        Ir al panel
                                        <ArrowRight />
                                    </Link>
                                ) : (
                                    <Link href={login()}>
                                        Iniciar sesión
                                        <ArrowRight />
                                    </Link>
                                )}
                            </Button>
                        </div>
                    </div>
                </main>
            </div>
        </>
    );
}
