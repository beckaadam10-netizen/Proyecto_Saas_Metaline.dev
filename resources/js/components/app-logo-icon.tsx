import type { SVGAttributes } from 'react';

/**
 * Monograma de Metaline.dev: una "M" trazada con una sola línea
 * continua sobre una línea base (Meta + line).
 * Hereda el color del texto (currentColor).
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            viewBox="0 0 32 32"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            {...props}
        >
            <path
                d="M6.5 23.5V8.5L16 18L25.5 8.5V23.5"
                fill="none"
                stroke="currentColor"
                strokeWidth="2.75"
                strokeLinecap="square"
                strokeLinejoin="miter"
            />
            <path
                d="M6.5 27.75H25.5"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.5"
                strokeLinecap="square"
                opacity="0.55"
            />
        </svg>
    );
}
