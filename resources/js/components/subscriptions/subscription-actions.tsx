import { Link } from '@inertiajs/react';
import {
    Ban,
    CalendarCheck,
    PauseCircle,
    Pencil,
    PlayCircle,
    Power,
    Repeat,
} from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import PasswordInput from '@/components/password-input';
import { ActionButton } from '@/components/records/action-button';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency, formatDate, todayIsoDate } from '@/lib/format';
import {
    activate,
    cancel,
    reactivate,
    renew,
    suspend,
    update,
} from '@/routes/subscriptions';
import { edit as editPlan } from '@/routes/subscriptions/plan';
import type { SubscriptionDetail } from '@/types';
import { BackingFields } from './backing-fields';

/**
 * Operaciones disponibles según el estado. Laravel vuelve a validarlas.
 */
export function SubscriptionActions({
    subscription,
    maxGraceDays,
}: {
    subscription: SubscriptionDetail;
    maxGraceDays: number;
}) {
    const { actions } = subscription;
    // La renovación cobra ya las condiciones programadas, si las hay.
    const next = subscription.scheduled ?? subscription;
    const amount = formatCurrency(next.price, next.currency);

    return (
        <div className="flex shrink-0 flex-wrap gap-2">
            {actions.activate && (
                <EntityDialog
                    trigger={
                        <Button>
                            <Power />
                            Activar
                        </Button>
                    }
                    title="Activar suscripción"
                    description={`Registra el primer período ${subscription.billingPeriodLabel.toLowerCase()} por ${amount}.`}
                    submitLabel="Activar suscripción"
                    form={activate.form(subscription.id)}
                >
                    {(errors) => (
                        <div className="space-y-5">
                            <FormField
                                id="starts_on"
                                label="Inicio del servicio"
                                required
                                error={errors.starts_on}
                            >
                                <Input
                                    id="starts_on"
                                    name="starts_on"
                                    type="date"
                                    defaultValue={todayIsoDate()}
                                    max={todayIsoDate()}
                                    required
                                />
                            </FormField>
                            <BackingFields errors={errors} />
                            <RecordError errors={errors} />
                        </div>
                    )}
                </EntityDialog>
            )}

            {actions.renew && subscription.periodEndsOn && (
                <EntityDialog
                    trigger={
                        <Button>
                            <CalendarCheck />
                            Renovar
                        </Button>
                    }
                    title="Renovar suscripción"
                    description={
                        actions.resumes
                            ? `El servicio se retoma en la fecha que indiques, por ${amount}.`
                            : `El nuevo período empieza el ${formatDate(subscription.nextPeriodStartsOn!)}, sin interrupción, por ${amount}.`
                    }
                    submitLabel="Registrar renovación"
                    form={renew.form(subscription.id)}
                >
                    {(errors) => (
                        <div className="space-y-5">
                            <input
                                type="hidden"
                                name="expected_end"
                                value={subscription.periodEndsOn!}
                            />
                            {actions.resumes && (
                                <FormField
                                    id="starts_on"
                                    label="Se retoma desde"
                                    required
                                    error={errors.starts_on}
                                >
                                    <Input
                                        id="starts_on"
                                        name="starts_on"
                                        type="date"
                                        defaultValue={todayIsoDate()}
                                        min={subscription.nextPeriodStartsOn!}
                                        max={todayIsoDate()}
                                        required
                                    />
                                </FormField>
                            )}
                            {subscription.scheduled && (
                                <p className="rounded-lg border border-border bg-muted/50 p-3 text-sm">
                                    Con esta renovación entra en vigor el cambio
                                    programado: {next.billingPeriodLabel},{' '}
                                    {subscription.scheduled.planName}.
                                </p>
                            )}
                            <BackingFields errors={errors} />
                            {!actions.resumes && errors.starts_on && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive-foreground"
                                >
                                    {errors.starts_on} Recarga la página.
                                </p>
                            )}
                            <RecordError errors={errors} />
                        </div>
                    )}
                </EntityDialog>
            )}

            {actions.reactivate && (
                <ActionButton
                    variant="default"
                    size="default"
                    action={reactivate(subscription.id)}
                >
                    <PlayCircle />
                    Reactivar
                </ActionButton>
            )}

            {actions.change && (
                <Button variant="outline" asChild>
                    <Link href={editPlan(subscription.id)}>
                        <Repeat />
                        Cambiar plan
                    </Link>
                </Button>
            )}

            {actions.edit && (
                <EntityDialog
                    trigger={
                        <Button variant="outline">
                            <Pencil />
                            Editar
                        </Button>
                    }
                    title="Editar datos"
                    description="No cambia lo contratado: para eso usa Cambiar plan."
                    submitLabel="Guardar cambios"
                    form={update.form(subscription.id)}
                >
                    {(errors) => (
                        <div className="space-y-5">
                            <FormField
                                id="tenant_name"
                                label="Empresa que usa el producto"
                                required
                                error={errors.tenant_name}
                            >
                                <Input
                                    id="tenant_name"
                                    name="tenant_name"
                                    defaultValue={subscription.tenantName}
                                    maxLength={120}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="grace_days"
                                label="Días de gracia"
                                required
                                error={errors.grace_days}
                                hint={`De 0 a ${maxGraceDays}. Si está en gracia, la fecha límite se recalcula.`}
                            >
                                <Input
                                    id="grace_days"
                                    name="grace_days"
                                    type="number"
                                    min={0}
                                    max={maxGraceDays}
                                    defaultValue={subscription.graceDays}
                                    required
                                />
                            </FormField>
                            <FormField
                                id="notes"
                                label="Observaciones"
                                error={errors.notes}
                            >
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    defaultValue={subscription.notes ?? ''}
                                    rows={3}
                                    maxLength={2000}
                                />
                            </FormField>
                            <RecordError errors={errors} />
                        </div>
                    )}
                </EntityDialog>
            )}

            {actions.suspend && (
                <ConfirmAction
                    trigger={
                        <Button variant="outline">
                            <PauseCircle />
                            Suspender
                        </Button>
                    }
                    title="Suspender suscripción"
                    description="El cliente dejará de tener acceso. El período pagado sigue corriendo y no se elimina ningún dato."
                    confirmLabel="Suspender"
                    form={suspend.form(subscription.id)}
                >
                    {(errors) => <ReasonField errors={errors} />}
                </ConfirmAction>
            )}

            {actions.cancel && (
                <ConfirmAction
                    trigger={
                        <Button
                            variant="ghost"
                            className="text-destructive-foreground hover:bg-destructive/10"
                        >
                            <Ban />
                            Cancelar suscripción
                        </Button>
                    }
                    title="Cancelar suscripción"
                    description="Es definitivo y tiene efecto inmediato: no se podrá reactivar, habrá que contratar de nuevo. El historial se conserva."
                    confirmLabel="Cancelar definitivamente"
                    form={cancel.form(subscription.id)}
                    destructive
                >
                    {(errors) => (
                        <div className="space-y-4">
                            <ReasonField errors={errors} />
                            <FormField
                                id="cancel-password"
                                label="Tu contraseña"
                                required
                                error={errors.password}
                            >
                                <PasswordInput
                                    id="cancel-password"
                                    name="password"
                                    autoComplete="current-password"
                                    required
                                />
                            </FormField>
                        </div>
                    )}
                </ConfirmAction>
            )}
        </div>
    );
}

function ReasonField({ errors }: { errors: Record<string, string> }) {
    return (
        <FormField id="reason" label="Motivo" required error={errors.reason}>
            <Textarea
                id="reason"
                name="reason"
                rows={3}
                maxLength={230}
                required
            />
        </FormField>
    );
}

/** Error de la operación completa, no de un campo. */
export function RecordError({ errors }: { errors: Record<string, string> }) {
    return errors.record ? (
        <p role="alert" className="text-sm text-destructive-foreground">
            {errors.record}
        </p>
    ) : null;
}
