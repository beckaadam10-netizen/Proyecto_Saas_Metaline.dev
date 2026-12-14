import AppLogoIcon from '@/components/app-logo-icon';

/**
 * Logotipo completo para la barra lateral: monograma + nombre + descriptor.
 * Cuando la barra se contrae a iconos, solo queda visible el monograma.
 */
export default function AppLogo() {
    return (
        <>
            <div className="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                <AppLogoIcon className="size-5" />
            </div>
            <div className="ml-1 grid flex-1 text-left">
                <span className="truncate text-[15px] leading-tight font-semibold tracking-tight text-sidebar-primary">
                    Metaline<span className="text-steel">.dev</span>
                </span>
                <span className="mt-0.5 text-[8.5px] leading-[1.35] font-medium tracking-[0.12em] text-sidebar-foreground/70 uppercase">
                    Desarrollo y administración de sistemas
                </span>
            </div>
        </>
    );
}
