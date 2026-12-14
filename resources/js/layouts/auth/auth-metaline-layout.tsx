import { Link } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { AppearanceToggle } from '@/components/appearance-toggle';
import { BrandLines } from '@/components/brand-lines';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

const safeguards = [
    'Verificación anti-bots',
    'Autenticación en dos pasos',
    'Sesiones y accesos auditados',
];

function Wordmark({ compact = false }: { compact?: boolean }) {
    return (
        <Link href={home()} className="flex items-center gap-3">
            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-white text-wine-900">
                <AppLogoIcon className="size-6" />
            </span>
            <span>
                <span className="block text-lg leading-tight font-semibold tracking-tight">
                    Metaline<span className="text-steel">.dev</span>
                </span>
                {!compact && (
                    <span className="block text-[10px] leading-tight font-medium tracking-[0.14em] text-white/60 uppercase">
                        Desarrollo y administración de sistemas
                    </span>
                )}
            </span>
        </Link>
    );
}

/**
 * Layout corporativo de las pantallas de acceso: panel de marca en vino a
 * la izquierda y formulario a la derecha. En móvil, el panel de marca se
 * reduce a un encabezado compacto.
 */
export default function AuthMetalineLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const year = new Date().getFullYear();

    return (
        <div className="flex min-h-svh flex-col bg-background lg:flex-row">
            {/* Panel de marca (escritorio) */}
            <aside className="relative hidden flex-col justify-between overflow-hidden bg-wine-900 px-14 py-12 text-white lg:flex lg:w-[42%] dark:bg-wine-950">
                <BrandLines className="absolute inset-x-0 bottom-0 h-[34%] w-full text-white" />

                <div className="relative">
                    <Wordmark />
                </div>

                <div className="relative max-w-sm">
                    <h2 className="text-[2.25rem] leading-[1.15] font-semibold tracking-tight">
                        Plataforma central de administración.
                    </h2>
                    <ul className="mt-8 space-y-2.5">
                        {safeguards.map((item) => (
                            <li
                                key={item}
                                className="flex items-center gap-3 font-mono text-xs tracking-wide text-white/70"
                            >
                                <span className="h-px w-5 bg-steel" />
                                {item}
                            </li>
                        ))}
                    </ul>
                </div>

                <p className="relative font-mono text-[11px] tracking-wider text-white/45">
                    © {year} Metaline.dev
                </p>
            </aside>

            {/* Encabezado de marca (móvil) */}
            <header className="flex items-center justify-between bg-wine-900 px-5 py-4 text-white lg:hidden dark:bg-wine-950">
                <Wordmark compact />
            </header>

            {/* Formulario */}
            <main className="relative flex flex-1 flex-col px-5 py-8 sm:px-10 lg:px-16 lg:py-12">
                <div className="flex justify-end">
                    <AppearanceToggle />
                </div>

                <div className="mx-auto flex w-full max-w-[400px] flex-1 flex-col justify-center py-10">
                    <div className="mb-8">
                        <p className="inline-flex items-center gap-2 font-mono text-[11px] font-medium tracking-[0.16em] text-muted-foreground uppercase">
                            <Lock className="size-3.5" />
                            Acceso restringido
                        </p>
                        {title && (
                            <h1 className="mt-3 text-2xl font-semibold tracking-tight">
                                {title}
                            </h1>
                        )}
                        {description && (
                            <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>

                    {children}
                </div>
            </main>
        </div>
    );
}
