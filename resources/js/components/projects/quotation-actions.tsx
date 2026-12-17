import { Link } from '@inertiajs/react';
import {
    Blocks,
    CircleCheck,
    CircleX,
    Eye,
    FilePlus2,
    Pencil,
    Send,
    Trash2,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { ActionButton } from '@/components/records/action-button';
import { FormField } from '@/components/records/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency, formatDate, todayIsoDate } from '@/lib/format';
import {
    approve,
    convert,
    destroy,
    edit,
    file,
    reject,
    revise,
    send,
} from '@/routes/projects/quotations';
import type { QuotationDetail } from '@/types';

export type QuotationAbilities = {
    edit: boolean;
    revise: boolean;
    approve: boolean;
    reject: boolean;
    convert: boolean;
};

/** Operaciones según el estado y el rol. Laravel vuelve a validarlas. */
export function QuotationActions({
    quotation,
    can,
}: {
    quotation: QuotationDetail;
    can: QuotationAbilities;
}) {
    const draft = quotation.status === 'borrador';

    return (
        <div className="flex shrink-0 flex-wrap gap-2">
            {can.convert && (
                <ActionButton
                    variant="default"
                    size="default"
                    action={convert(quotation.id)}
                >
                    <Blocks />
                    Convertir en proyecto
                </ActionButton>
            )}
            {can.edit && (
                <ConfirmAction
                    trigger={
                        <Button>
                            <Send />
                            Marcar como enviada
                        </Button>
                    }
                    title="Marcar como enviada"
                    description={`Se guarda el PDF definitivo, válido hasta el ${formatDate(quotation.validUntil)}. Después ya no se puede editar: los cambios se hacen con una revisión. El sistema no envía correos; descarga el PDF y hazlo llegar al cliente.`}
                    confirmLabel="Marcar como enviada"
                    form={send.form(quotation.id)}
                />
            )}
            {can.approve && <ApproveAction quotation={quotation} />}
            <Button variant="outline" asChild>
                <a
                    href={file.url(quotation.id)}
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <Eye />
                    {draft ? 'Vista previa' : 'Ver PDF'}
                </a>
            </Button>
            {can.edit && (
                <Button variant="outline" asChild>
                    <Link href={edit(quotation.id)}>
                        <Pencil />
                        Editar
                    </Link>
                </Button>
            )}
            {can.revise && (
                <ActionButton
                    variant="outline"
                    size="default"
                    action={revise(quotation.id)}
                >
                    <FilePlus2 />
                    Crear revisión
                </ActionButton>
            )}
            {can.reject && (
                <ConfirmAction
                    trigger={
                        <Button
                            variant="ghost"
                            className="text-destructive-foreground hover:bg-destructive/10"
                        >
                            <CircleX />
                            Registrar rechazo
                        </Button>
                    }
                    title="Registrar rechazo"
                    description="El cliente no aceptó la propuesta. Podrás crear una revisión con otras condiciones."
                    confirmLabel="Registrar rechazo"
                    form={reject.form(quotation.id)}
                    destructive
                >
                    {(errors) => (
                        <DecisionFields
                            quotation={quotation}
                            errors={errors}
                            noteLabel="Motivo"
                            noteRequired
                        />
                    )}
                </ConfirmAction>
            )}
            {can.edit && (
                <ConfirmAction
                    trigger={
                        <Button
                            variant="ghost"
                            className="text-destructive-foreground hover:bg-destructive/10"
                        >
                            <Trash2 />
                            Descartar
                        </Button>
                    }
                    title="Descartar borrador"
                    description="Dejará de aparecer en el listado. Solo se puede descartar lo que nunca se envió."
                    confirmLabel="Descartar borrador"
                    form={destroy.form(quotation.id)}
                    destructive
                />
            )}
        </div>
    );
}

function ApproveAction({ quotation }: { quotation: QuotationDetail }) {
    const { project } = quotation;
    // Sumar solo tiene sentido si ya había un presupuesto en la misma moneda.
    const canAdd =
        project !== null &&
        project.budget !== null &&
        project.currency === quotation.currency;

    return (
        <ConfirmAction
            trigger={
                <Button>
                    <CircleCheck />
                    Registrar aprobación
                </Button>
            }
            title="Registrar aprobación"
            description={
                project
                    ? `El cliente aceptó ${formatCurrency(quotation.total, quotation.currency)}. Se actualizará el presupuesto de ${project.code}. No genera cobros.`
                    : `El cliente aceptó ${formatCurrency(quotation.total, quotation.currency)}. Después podrás convertirla en proyecto. No genera cobros.`
            }
            confirmLabel="Registrar aprobación"
            form={approve.form(quotation.id)}
        >
            {(errors) => (
                <div className="space-y-4">
                    {canAdd && (
                        <fieldset className="space-y-2 text-sm">
                            <legend className="mb-2 font-medium">
                                El proyecto ya tiene un presupuesto de{' '}
                                {formatCurrency(
                                    project.budget ?? 0,
                                    project.currency,
                                )}
                            </legend>
                            <label className="flex items-center gap-2.5">
                                <input
                                    type="radio"
                                    name="budget_mode"
                                    value="reemplazar"
                                    required
                                    className="size-4 accent-primary"
                                />
                                Reemplazarlo por{' '}
                                {formatCurrency(
                                    quotation.total,
                                    quotation.currency,
                                )}
                            </label>
                            <label className="flex items-center gap-2.5">
                                <input
                                    type="radio"
                                    name="budget_mode"
                                    value="sumar"
                                    className="size-4 accent-primary"
                                />
                                Sumarlo, porque es trabajo adicional
                            </label>
                        </fieldset>
                    )}
                    <DecisionFields
                        quotation={quotation}
                        errors={errors}
                        noteLabel="Observación"
                        noteHint="Por ejemplo, cómo lo confirmó el cliente."
                    />
                </div>
            )}
        </ConfirmAction>
    );
}

function DecisionFields({
    quotation,
    errors,
    noteLabel,
    noteHint,
    noteRequired = false,
}: {
    quotation: QuotationDetail;
    errors: Record<string, string>;
    noteLabel: string;
    noteHint?: string;
    noteRequired?: boolean;
}) {
    return (
        <div className="space-y-4">
            <FormField
                id="decided_on"
                label="Fecha de la respuesta"
                required
                error={errors.decided_on}
            >
                <Input
                    id="decided_on"
                    name="decided_on"
                    type="date"
                    min={quotation.issuedOn ?? undefined}
                    max={todayIsoDate()}
                    defaultValue={todayIsoDate()}
                    required
                />
            </FormField>
            <FormField
                id="note"
                label={noteLabel}
                required={noteRequired}
                error={errors.note}
                hint={noteHint}
            >
                <Textarea
                    id="note"
                    name="note"
                    rows={3}
                    maxLength={230}
                    required={noteRequired}
                />
            </FormField>
        </div>
    );
}
