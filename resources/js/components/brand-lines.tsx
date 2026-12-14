import { cn } from '@/lib/utils';

/**
 * Motivo gráfico de la marca: líneas horizontales finas con una línea
 * de acento. Decorativo; se coloca sobre superficies en vino.
 */
export function BrandLines({
    className,
    accent = true,
}: {
    className?: string;
    accent?: boolean;
}) {
    const lines = Array.from({ length: 14 }, (_, i) => i);

    return (
        <svg
            aria-hidden="true"
            className={cn('pointer-events-none', className)}
            viewBox="0 0 400 280"
            preserveAspectRatio="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            {lines.map((i) => (
                <line
                    key={i}
                    x1={120 - i * 8}
                    x2="400"
                    y1={20 + i * 18}
                    y2={20 + i * 18}
                    stroke="currentColor"
                    strokeWidth="1"
                    opacity={0.05 + (i % 5) * 0.025}
                />
            ))}
            {accent && (
                <>
                    <line
                        x1="40"
                        x2="400"
                        y1={20 + 9 * 18}
                        y2={20 + 9 * 18}
                        stroke="#AEB0B3"
                        strokeWidth="1.5"
                        opacity="0.6"
                    />
                    <circle
                        cx="40"
                        cy={20 + 9 * 18}
                        r="3"
                        fill="#AEB0B3"
                        opacity="0.8"
                    />
                </>
            )}
        </svg>
    );
}
