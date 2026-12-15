import type { ReactNode } from 'react';

/** Dato clave destacado en la cabecera de una ficha. */
export function KeyFact({
    label,
    value,
    hint,
    mono = false,
}: {
    label: string;
    value?: string | null;
    hint?: string;
    mono?: boolean;
}) {
    return (
        <div className="min-w-0 rounded-xl border border-border bg-card p-4">
            <p className="text-xs text-muted-foreground">{label}</p>
            <p
                className={`mt-1.5 truncate text-sm font-medium ${mono ? 'font-mono' : ''}`}
            >
                {value || (
                    <span className="font-normal text-muted-foreground">
                        Sin registrar
                    </span>
                )}
            </p>
            {hint && (
                <p className="mt-0.5 truncate text-xs text-muted-foreground">
                    {hint}
                </p>
            )}
        </div>
    );
}

/** Lista de datos de una ficha, en dos columnas. */
export function DefinitionList({ rows }: { rows: [string, ReactNode][] }) {
    return (
        <dl className="grid overflow-hidden rounded-xl border border-border bg-card sm:grid-cols-2">
            {rows.map(([label, value]) => (
                <div
                    key={label}
                    className="flex min-w-0 flex-col gap-1 border-b border-border px-5 py-3.5 sm:[&:nth-last-child(-n+2)]:border-b-0"
                >
                    <dt className="text-xs text-muted-foreground">{label}</dt>
                    <dd className="text-sm break-words">
                        {value || (
                            <span className="text-muted-foreground">—</span>
                        )}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
