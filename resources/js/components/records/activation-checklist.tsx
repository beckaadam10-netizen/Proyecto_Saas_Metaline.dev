import { CircleCheck, CircleDashed } from 'lucide-react';

/** Lo que falta para poder activar un borrador (lo comprueba Laravel). */
export function ActivationChecklist({
    requirements,
}: {
    requirements: { key: string; label: string; met: boolean }[];
}) {
    const ready = requirements.every((requirement) => requirement.met);

    return (
        <section
            aria-labelledby="activation-title"
            className="rounded-xl border border-border bg-card p-5"
        >
            <h2 id="activation-title" className="text-sm font-semibold">
                {ready ? 'Listo para activar' : 'Requisitos para activar'}
            </h2>
            <ul className="mt-3 grid gap-2 text-sm sm:grid-cols-2 xl:grid-cols-4">
                {requirements.map((requirement) => (
                    <li
                        key={requirement.key}
                        className="flex items-center gap-2"
                    >
                        {requirement.met ? (
                            <CircleCheck className="size-4 shrink-0 text-success" />
                        ) : (
                            <CircleDashed className="size-4 shrink-0 text-muted-foreground" />
                        )}
                        <span
                            className={
                                requirement.met ? '' : 'text-muted-foreground'
                            }
                        >
                            {requirement.label}
                            <span className="sr-only">
                                {requirement.met ? ': cumplido' : ': pendiente'}
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
        </section>
    );
}
