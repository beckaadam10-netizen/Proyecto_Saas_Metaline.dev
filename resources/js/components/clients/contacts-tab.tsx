import { Link } from '@inertiajs/react';
import {
    Mail,
    MessageCircle,
    Pencil,
    Phone,
    Plus,
    Star,
    Trash2,
    UserRound,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { Button } from '@/components/ui/button';
import contacts from '@/routes/clients/contacts';
import type { ClientContact } from '@/types';
import { ContactFields } from './contact-fields';
import { EntityDialog } from '@/components/records/entity-dialog';
import { TabEmptyState } from '@/components/records/tab-empty-state';

/**
 * Pestaña de contactos: alta, edición, contacto principal y eliminación.
 */
export function ContactsTab({
    clientId,
    items,
    canManage,
}: {
    clientId: number;
    items: ClientContact[];
    canManage: boolean;
}) {
    const addButton = canManage && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Agregar contacto
                </Button>
            }
            title="Nuevo contacto"
            submitLabel="Agregar contacto"
            form={contacts.store.form(clientId)}
            showPrimaryToggle
        >
            {(errors) => <ContactFields errors={errors} />}
        </EntityDialog>
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={UserRound}
                title="Sin contactos"
                text="Agrega a las personas con las que se coordina el servicio."
                action={addButton}
            />
        );
    }

    return (
        <div className="space-y-4">
            <div className="flex justify-end">{addButton}</div>

            <ul className="grid gap-4 md:grid-cols-2">
                {items.map((contact) => (
                    <li
                        key={contact.id}
                        className="flex flex-col gap-4 rounded-xl border border-border bg-card p-5"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <div className="min-w-0">
                                <p className="flex items-center gap-2 font-medium">
                                    {contact.fullName}
                                    {contact.isPrimary && (
                                        <span className="inline-flex items-center gap-1 rounded-full bg-accent px-2 py-0.5 text-[11px] font-medium text-accent-foreground">
                                            <Star className="size-3" />
                                            Principal
                                        </span>
                                    )}
                                </p>
                                {contact.position && (
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {contact.position}
                                    </p>
                                )}
                            </div>
                        </div>

                        <dl className="grid gap-2 text-sm">
                            <ContactLine
                                icon={Mail}
                                label="Correo"
                                value={contact.email}
                                href={
                                    contact.email
                                        ? `mailto:${contact.email}`
                                        : undefined
                                }
                            />
                            <ContactLine
                                icon={Phone}
                                label="Teléfono"
                                value={contact.phone}
                                href={
                                    contact.phone
                                        ? `tel:${contact.phone.replace(/\s/g, '')}`
                                        : undefined
                                }
                            />
                            <ContactLine
                                icon={MessageCircle}
                                label="WhatsApp"
                                value={contact.whatsapp}
                                href={
                                    contact.whatsapp
                                        ? `https://wa.me/${contact.whatsapp.replace(/[^0-9]/g, '')}`
                                        : undefined
                                }
                                external
                            />
                        </dl>

                        {canManage && (
                            <div className="mt-auto flex flex-wrap gap-2 border-t border-border pt-4">
                                <EntityDialog
                                    trigger={
                                        <Button variant="outline" size="sm">
                                            <Pencil />
                                            Editar
                                        </Button>
                                    }
                                    title="Editar contacto"
                                    submitLabel="Guardar cambios"
                                    form={contacts.update.form({
                                        client: clientId,
                                        contact: contact.id,
                                    })}
                                >
                                    {(errors) => (
                                        <ContactFields
                                            values={contact}
                                            errors={errors}
                                        />
                                    )}
                                </EntityDialog>

                                {!contact.isPrimary && (
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link
                                            href={contacts.primary({
                                                client: clientId,
                                                contact: contact.id,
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
                                    title="Eliminar contacto"
                                    description={
                                        contact.isPrimary && items.length > 1
                                            ? `${contact.fullName} es el contacto principal: otro contacto pasará a serlo.`
                                            : `Se eliminará a ${contact.fullName} de los contactos del cliente.`
                                    }
                                    confirmLabel="Eliminar contacto"
                                    form={contacts.destroy.form({
                                        client: clientId,
                                        contact: contact.id,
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

function ContactLine({
    icon: Icon,
    label,
    value,
    href,
    external = false,
}: {
    icon: typeof Mail;
    label: string;
    value: string | null;
    href?: string;
    external?: boolean;
}) {
    return (
        <div className="flex items-center gap-2.5">
            <dt className="sr-only">{label}</dt>
            <Icon
                className="size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <dd className="min-w-0 truncate">
                {value && href ? (
                    <a
                        href={href}
                        className="hover:underline"
                        {...(external
                            ? { target: '_blank', rel: 'noopener noreferrer' }
                            : {})}
                    >
                        {value}
                    </a>
                ) : (
                    <span className="text-muted-foreground">
                        {value ?? '—'}
                    </span>
                )}
            </dd>
        </div>
    );
}
