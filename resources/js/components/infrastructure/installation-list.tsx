import { Link } from '@inertiajs/react';
import { Boxes, Plus } from 'lucide-react';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/infrastructure/installations';
import type { Installation, InstallationFormOptions } from '@/types';
import { InstallationBadge } from './installation-badge';
import { InstallationDialog } from './installation-dialog';
import type { InstallationFixed } from './installation-dialog';

/**
 * Instalaciones de un proyecto o de un servidor, con su botón de alta
 * cuando corresponde.
 */
export function InstallationList({
    items,
    form,
    fixed,
    emptyText,
    showTarget = false,
}: {
    items: Installation[];
    /** null si el usuario no puede registrar instalaciones. */
    form: InstallationFormOptions | null;
    fixed?: InstallationFixed;
    emptyText: string;
    /** Mostrar qué está instalado (en la ficha de un servidor). */
    showTarget?: boolean;
}) {
    const addButton = form && fixed && (
        <InstallationDialog
            options={form}
            fixed={fixed}
            trigger={
                <Button size="sm">
                    <Plus />
                    Registrar instalación
                </Button>
            }
        />
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Boxes}
                title="Sin instalaciones"
                text={emptyText}
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            {addButton && <div className="flex justify-end">{addButton}</div>}
            <ul className="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card">
                {items.map((item) => (
                    <li
                        key={item.id}
                        className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-sm"
                    >
                        <div className="min-w-0">
                            <Link
                                href={show(item.id)}
                                className="font-medium hover:underline"
                            >
                                {showTarget
                                    ? `${item.target.name} · ${item.client.name}`
                                    : (item.domain ?? item.code)}
                            </Link>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {[
                                    item.code,
                                    item.environmentLabel,
                                    item.version && `versión ${item.version}`,
                                    showTarget
                                        ? item.domain
                                        : (item.server?.name ?? 'Sin servidor'),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </div>
                        <InstallationBadge
                            status={item.status}
                            label={item.statusLabel}
                        />
                    </li>
                ))}
            </ul>
        </div>
    );
}
