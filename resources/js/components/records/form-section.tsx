import type { ReactNode } from 'react';

/**
 * Sección de un formulario largo: título y descripción a la izquierda,
 * campos a la derecha (apilado en móvil).
 */
export function FormSection({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="grid gap-6 border-b border-border py-8 first:pt-0 last:border-b-0 lg:grid-cols-[260px_1fr]">
            <div>
                <h2 className="text-sm font-semibold tracking-tight">
                    {title}
                </h2>
                {description && (
                    <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            <div>{children}</div>
        </section>
    );
}
