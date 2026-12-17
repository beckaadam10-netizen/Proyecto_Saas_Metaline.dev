import { FileText, Paperclip, Plus, Trash2 } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { EntityDialog } from '@/components/records/entity-dialog';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { formatBytes, formatDateTime } from '@/lib/format';
import { destroy, show, store } from '@/routes/billing/payments/attachments';
import type { PaymentAttachment } from '@/types';
import { ReceiptField } from './receipt-field';

/** Comprobantes de un pago: se abren en otra pestaña, con sesión. */
export function ReceiptsTab({
    paymentId,
    items,
    canAttach,
    canRemove,
}: {
    paymentId: number;
    items: PaymentAttachment[];
    canAttach: boolean;
    canRemove: boolean;
}) {
    const addButton = canAttach && (
        <EntityDialog
            trigger={
                <Button size="sm">
                    <Plus />
                    Adjuntar comprobante
                </Button>
            }
            title="Adjuntar comprobante"
            description={
                canRemove
                    ? undefined
                    : 'El pago ya está confirmado: el comprobante no se podrá quitar.'
            }
            submitLabel="Adjuntar"
            form={store.form(paymentId)}
        >
            {(errors) => <ReceiptField error={errors.file} required />}
        </EntityDialog>
    );

    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Paperclip}
                title="Sin comprobantes"
                text="Adjunta la transferencia, el depósito o el recibo que respalda este pago."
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
                        className="flex items-center justify-between gap-3 px-5 py-4 text-sm"
                    >
                        <div className="flex min-w-0 items-start gap-3">
                            <FileText className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                            <div className="min-w-0">
                                <a
                                    href={show.url([paymentId, item.id])}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="font-medium break-all hover:underline"
                                >
                                    {item.name}
                                </a>
                                <p className="mt-0.5 text-xs text-muted-foreground">
                                    {formatBytes(item.size)}
                                    {item.uploadedBy && ` · ${item.uploadedBy}`}
                                    {item.createdAt &&
                                        `, ${formatDateTime(item.createdAt)}`}
                                </p>
                            </div>
                        </div>
                        {canRemove && (
                            <ConfirmAction
                                trigger={
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        aria-label={`Quitar ${item.name}`}
                                    >
                                        <Trash2 />
                                    </Button>
                                }
                                title="Quitar comprobante"
                                description={`Se borrará el archivo ${item.name}. En el historial quedará que se quitó.`}
                                confirmLabel="Quitar"
                                form={destroy.form([paymentId, item.id])}
                                destructive
                            />
                        )}
                    </li>
                ))}
            </ul>
        </div>
    );
}
