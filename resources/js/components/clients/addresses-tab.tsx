import { Link } from '@inertiajs/react';
import { MapPin, Pencil, Plus, Star, Trash2 } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { Button } from '@/components/ui/button';
import addresses from '@/routes/clients/addresses';
import type { ClientAddress, ClientOptions } from '@/types';
import { AddressFields } from './address-fields';
import { EntityDialog } from '@/components/records/entity-dialog';
import { TabEmptyState } from '@/components/records/tab-empty-state';

/**
 * Pestaña de direcciones: alta, edición, dirección principal y eliminación.
 */
export function AddressesTab({
    clientId,
    items,
    options,
    canManage,
}: {
    clientId: number;
    items: ClientAddress[];
    options: ClientOptions;
    canManage: boolean;
}) {
    const addButton = canManage && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Agregar dirección
                </Button>
            }
            title="Nueva dirección"
            submitLabel="Agregar dirección"
            form={addresses.store.form(clientId)}
            showPrimaryToggle
        >
            {(errors) => <AddressFields options={options} errors={errors} />}
        </EntityDialog>
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={MapPin}
                title="Sin direcciones"
                text="Registra la dirección fiscal, oficinas o sucursales del cliente."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex justify-end">{addButton}</div>

            <ul className="grid gap-4 md:grid-cols-2">
                {items.map((address) => (
                    <li
                        key={address.id}
                        className="flex flex-col gap-3 rounded-xl border border-border bg-card p-5"
                    >
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="rounded-md bg-muted px-2 py-0.5 text-xs font-medium">
                                {address.typeLabel}
                            </span>
                            {address.isPrimary && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-accent px-2 py-0.5 text-[11px] font-medium text-accent-foreground">
                                    <Star className="size-3" />
                                    Principal
                                </span>
                            )}
                        </div>

                        <div className="flex items-start gap-2.5 text-sm">
                            <MapPin className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                            <div>
                                <p>{address.line}</p>
                                <p className="text-muted-foreground">
                                    {[
                                        address.city,
                                        address.department,
                                        address.countryName,
                                    ]
                                        .filter(Boolean)
                                        .join(', ')}
                                </p>
                                {address.reference && (
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Ref.: {address.reference}
                                    </p>
                                )}
                            </div>
                        </div>

                        {canManage && (
                            <div className="mt-auto flex flex-wrap gap-2 border-t border-border pt-4">
                                <EntityDialog
                                    trigger={
                                        <Button variant="outline" size="sm">
                                            <Pencil />
                                            Editar
                                        </Button>
                                    }
                                    title="Editar dirección"
                                    submitLabel="Guardar cambios"
                                    form={addresses.update.form({
                                        client: clientId,
                                        address: address.id,
                                    })}
                                >
                                    {(errors) => (
                                        <AddressFields
                                            values={address}
                                            options={options}
                                            errors={errors}
                                        />
                                    )}
                                </EntityDialog>

                                {!address.isPrimary && (
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link
                                            href={addresses.primary({
                                                client: clientId,
                                                address: address.id,
                                            })}
                                            method="patch"
                                            as="button"
                                            preserveScroll
                                            preserveState
                                        >
                                            <Star />
                                            Hacer principal
                                        </Link>
                                    </Button>
                                )}

                                <ConfirmAction
                                    trigger={
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            className="text-destructive-foreground hover:bg-destructive/10"
                                        >
                                            <Trash2 />
                                            Eliminar
                                        </Button>
                                    }
                                    title="Eliminar dirección"
                                    description={`Se eliminará la dirección "${address.line}".`}
                                    confirmLabel="Eliminar dirección"
                                    form={addresses.destroy.form({
                                        client: clientId,
                                        address: address.id,
                                    })}
                                    destructive
                                />
                            </div>
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}
