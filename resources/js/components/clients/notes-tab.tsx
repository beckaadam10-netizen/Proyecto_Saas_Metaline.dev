import { Form } from '@inertiajs/react';
import { MessageSquareText, Trash2 } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';
import notes from '@/routes/clients/notes';
import type { ClientNote } from '@/types';
import { TabEmptyState } from '@/components/records/tab-empty-state';

/**
 * Observaciones comerciales: se agregan (no se reescriben). Solo su autor
 * o un superadministrador puede eliminarlas.
 */
export function NotesTab({
    clientId,
    items,
    canManage,
}: {
    clientId: number;
    items: ClientNote[];
    canManage: boolean;
}) {
    return (
        <div className="grid gap-6 lg:grid-cols-[1fr_380px]">
            <div className="order-2 lg:order-1">
                {items.length === 0 ? (
                    <TabEmptyState
                        icon={MessageSquareText}
                        title="Sin observaciones"
                        text="Registra acuerdos, intereses o seguimientos comerciales."
                    />
                ) : (
                    <ol className="space-y-4">
                        {items.map((note) => (
                            <li
                                key={note.id}
                                className="rounded-xl border border-border bg-card p-5"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <p className="text-sm">
                                        <span className="font-medium">
                                            {note.author}
                                        </span>
                                        <time
                                            dateTime={note.createdAt}
                                            title={formatDateTime(
                                                note.createdAt,
                                            )}
                                            className="ml-2 text-xs text-muted-foreground"
                                        >
                                            {note.createdAgo}
                                        </time>
                                    </p>
                                    {note.canDelete && (
                                        <ConfirmAction
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    className="-mt-1 size-8 text-muted-foreground"
                                                    aria-label="Eliminar observación"
                                                >
                                                    <Trash2 />
                                                </Button>
                                            }
                                            title="Eliminar observación"
                                            description="La observación se eliminará; su contenido quedará en el historial del cliente."
                                            confirmLabel="Eliminar"
                                            form={notes.destroy.form({
                                                client: clientId,
                                                note: note.id,
                                            })}
                                            destructive
                                        />
                                    )}
                                </div>
                                <p className="mt-2 text-sm leading-relaxed whitespace-pre-line">
                                    {note.body}
                                </p>
                            </li>
                        ))}
                    </ol>
                )}
            </div>

            {canManage && (
                <Form
                    {...notes.store.form(clientId)}
                    options={{ preserveScroll: true, preserveState: true }}
                    resetOnSuccess
                    className="order-1 h-fit space-y-3 rounded-xl border border-border bg-card p-5 lg:order-2"
                >
                    {({ processing, errors }) => (
                        <>
                            <Label htmlFor="note-body">Nueva observación</Label>
                            <Textarea
                                id="note-body"
                                name="body"
                                rows={5}
                                required
                                minLength={3}
                                maxLength={5000}
                                placeholder="Ej.: interesado en el plan anual; volver a contactar en enero."
                            />
                            <InputError message={errors.body} />
                            <Button
                                type="submit"
                                size="sm"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Agregar observación
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </div>
    );
}
