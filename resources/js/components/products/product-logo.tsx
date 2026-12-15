import { Boxes } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * Logo del producto o, si no tiene, un icono. El fondo blanco asegura que
 * cualquier logo se lea también en modo oscuro.
 */
export function ProductLogo({
    url,
    className,
}: {
    url: string | null;
    className?: string;
}) {
    if (url) {
        return (
            <span
                className={cn(
                    'flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-white p-0.5',
                    className,
                )}
            >
                <img src={url} alt="" className="size-full object-contain" />
            </span>
        );
    }

    return (
        <span
            className={cn(
                'flex size-8 shrink-0 items-center justify-center rounded-md bg-accent text-accent-foreground',
                className,
            )}
        >
            <Boxes className="size-1/2" />
        </span>
    );
}
