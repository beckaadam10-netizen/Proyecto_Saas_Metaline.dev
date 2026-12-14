import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, LogOut } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { BrandLines } from '@/components/brand-lines';
import { Button } from '@/components/ui/button';
import { dashboard, home, logout } from '@/routes';

type Props = {
    status: 403 | 404 | 429 | 500 | 503;
};

const messages: Record<Props['status'], { title: string; text: string }> = {
    403: {
        title: 'Acceso no autorizado',
        text: 'Tu cuenta no tiene permiso para ver esta sección.',
    },
    404: {
        title: 'Página no encontrada',
        text: 'La dirección no existe o fue movida.',
    },
    429: {
        title: 'Demasiadas solicitudes',
        text: 'Espera un momento antes de volver a intentarlo.',
    },
    500: {
        title: 'Error del servidor',
        text: 'Ocurrió un problema inesperado. Ya quedó registrado; inténtalo más tarde.',
    },
    503: {
        title: 'En mantenimiento',
        text: 'La plataforma está en mantenimiento. Vuelve en unos minutos.',
    },
};

/**
 * Página de error de Metaline.dev (403, 404, 429, 500, 503).
 * Siempre ofrece una salida: volver o cerrar sesión.
 */
export default function ErrorPage({ status }: Props) {
    const { auth } = usePage().props;
    const user = auth?.user ?? null;
    const withoutRole = status === 403 && user !== null && !auth.role;

    const { title, text } = withoutRole
        ? {
              title: 'Tu cuenta no tiene un rol asignado',
              text: 'Para acceder al panel, un superadministrador debe asignarte un rol. Si crees que es un error, contacta al equipo de Metaline.dev.',
          }
        : (messages[status] ?? messages[500]);

    const canGoToPanel = user !== null && Boolean(auth.role);

    return (
        <>
            <Head title={title} />

            <div className="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-wine-900 px-6 text-white dark:bg-wine-950">
                <BrandLines className="absolute inset-x-0 bottom-0 h-1/3 w-full text-white" />

                <div className="relative w-full max-w-md text-center">
                    <span className="mx-auto flex size-12 items-center justify-center rounded-xl bg-white text-wine-900">
                        <AppLogoIcon className="size-7" />
                    </span>

                    <p className="mt-8 font-mono text-sm tracking-[0.2em] text-steel">
                        ERROR {status}
                    </p>
                    <h1 className="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">
                        {title}
                    </h1>
                    <p className="mt-3 leading-relaxed text-white/70">{text}</p>

                    <div className="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                        <Button
                            asChild
                            className="bg-white text-wine-900 hover:bg-white/90"
                        >
                            <Link href={canGoToPanel ? dashboard() : home()}>
                                <ArrowLeft />
                                {canGoToPanel
                                    ? 'Volver al panel'
                                    : 'Ir al inicio'}
                            </Link>
                        </Button>

                        {user && (
                            <Button
                                asChild
                                variant="outline"
                                className="border-white/30 bg-transparent text-white hover:bg-white/10 hover:text-white"
                            >
                                <Link href={logout()} as="button">
                                    <LogOut />
                                    Cerrar sesión
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
