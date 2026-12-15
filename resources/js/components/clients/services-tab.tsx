import { Blocks, Boxes, Receipt, Repeat } from 'lucide-react';

const UPCOMING = [
    {
        icon: Boxes,
        title: 'Productos SaaS',
        text: 'Instancias multi-tenant contratadas por el cliente.',
    },
    {
        icon: Blocks,
        title: 'Sistemas a la medida',
        text: 'Sistemas independientes desarrollados para el cliente.',
    },
    {
        icon: Repeat,
        title: 'Suscripciones',
        text: 'Planes vigentes, renovaciones y límites de usuarios.',
    },
    {
        icon: Receipt,
        title: 'Pagos y facturación',
        text: 'Historial de cobros y facturas del cliente.',
    },
];

/**
 * Servicios contratados: preparada para los módulos futuros. Cuando existan,
 * se conectarán aquí mediante el client_id (y Client::hasContractedServices()
 * empezará a proteger la eliminación).
 */
export function ServicesTab() {
    return (
        <div className="space-y-4">
            <p className="text-sm text-muted-foreground">
                Esta sección mostrará los servicios del cliente cuando se
                activen los módulos correspondientes.
            </p>
            <ul className="grid gap-4 sm:grid-cols-2">
                {UPCOMING.map((item) => (
                    <li
                        key={item.title}
                        className="flex items-start gap-3 rounded-xl border border-dashed border-border p-5"
                    >
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                            <item.icon className="size-4" />
                        </span>
                        <div>
                            <p className="flex items-center gap-2 text-sm font-medium">
                                {item.title}
                                <span className="rounded-sm border border-border px-1.5 font-mono text-[10px] tracking-wider text-muted-foreground uppercase">
                                    Pronto
                                </span>
                            </p>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {item.text}
                            </p>
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}
