import { Gauge, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { ConfirmAction } from '@/components/confirm-action';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { TabEmptyState } from '@/components/records/tab-empty-state';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatNumber } from '@/lib/format';
import { limits as adjustLimits } from '@/routes/subscriptions';
import { confirm } from '@/routes/subscriptions/limits';
import type { SubscriptionLimit } from '@/types';
import { RecordError } from '@/components/records/record-error';

export function limitText(limit: SubscriptionLimit): string {
    return limit.isUnlimited || limit.value === null
        ? 'Ilimitado'
        : `${formatNumber(limit.value)} ${limit.unit}`;
}

/**
 * Límites que se aplican hoy. Una reducción espera hasta comprobar que el
 * consumo del cliente cabe: nunca se eliminan sus datos.
 */
export function LimitsTab({
    subscriptionId,
    items,
    canManage,
    canAdjust,
}: {
    subscriptionId: number;
    items: SubscriptionLimit[];
    canManage: boolean;
    canAdjust: boolean;
}) {
    if (items.length === 0) {
        return (
            <TabEmptyState
                icon={Gauge}
                title="Sin límites"
                text="El plan contratado no tiene límites de uso."
            />
        );
    }

    return (
        <div className="space-y-4">
            {canManage && canAdjust && (
                <div className="flex justify-end">
                    <EntityDialog
                        trigger={
                            <Button size="sm">
                                <SlidersHorizontal />
                                Ajustar límites
                            </Button>
                        }
                        title="Ajustar límites"
                        description="Solo para esta suscripción. Los aumentos se aplican ya; las reducciones quedan pendientes de comprobar el consumo."
                        submitLabel="Guardar límites"
                        form={adjustLimits.form(subscriptionId)}
                    >
                        {(errors) => (
                            <div className="space-y-5">
                                {items.map((limit) => (
                                    <LimitField
                                        key={limit.id}
                                        limit={limit}
                                        error={
                                            errors[`limits.${limit.key}.value`]
                                        }
                                    />
                                ))}
                                <FormField
                                    id="limits-reason"
                                    label="Motivo"
                                    required
                                    error={errors.reason}
                                >
                                    <Input
                                        id="limits-reason"
                                        name="reason"
                                        maxLength={200}
                                        required
                                    />
                                </FormField>
                                {errors.limits && (
                                    <p
                                        role="alert"
                                        className="text-sm text-destructive-foreground"
                                    >
                                        {errors.limits}
                                    </p>
                                )}
                                <RecordError errors={errors} />
                            </div>
                        )}
                    </EntityDialog>
                </div>
            )}

            <ul className="divide-y divide-border rounded-xl border border-border bg-card">
                {items.map((limit) => (
                    <li
                        key={limit.id}
                        className="flex flex-col gap-3 px-5 py-4 text-sm sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <p>{limit.name}</p>
                            {limit.pendingValue !== null && (
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Reducción pendiente a{' '}
                                    <span className="font-medium text-foreground">
                                        {formatNumber(limit.pendingValue)}{' '}
                                        {limit.unit}
                                    </span>
                                    {limit.pendingSince &&
                                        ` desde el ${formatDate(limit.pendingSince)}`}
                                </p>
                            )}
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <span className="font-medium tabular-nums">
                                {limitText(limit)}
                            </span>
                            {canManage && limit.pendingValue !== null && (
                                <ConfirmAction
                                    trigger={
                                        <Button variant="outline" size="sm">
                                            Comprobar y aplicar
                                        </Button>
                                    }
                                    title={`Reducir ${limit.name.toLowerCase()}`}
                                    description={`Indica cuánto usa hoy el cliente. Si cabe en ${formatNumber(limit.pendingValue)} ${limit.unit}, la reducción se aplica; si no, seguirá pendiente.`}
                                    confirmLabel="Aplicar reducción"
                                    form={confirm.form({
                                        subscription: subscriptionId,
                                        limit: limit.id,
                                    })}
                                >
                                    {(errors) => (
                                        <FormField
                                            id="usage"
                                            label={`Consumo actual (${limit.unit})`}
                                            required
                                            error={errors.usage}
                                        >
                                            <Input
                                                id="usage"
                                                name="usage"
                                                type="number"
                                                min={0}
                                                step="any"
                                                required
                                            />
                                        </FormField>
                                    )}
                                </ConfirmAction>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function LimitField({
    limit,
    error,
}: {
    limit: SubscriptionLimit;
    error?: string;
}) {
    const [unlimited, setUnlimited] = useState(limit.isUnlimited);
    const id = `adjust-${limit.key}`;

    return (
        <FormField id={id} label={limit.name} error={error}>
            <div className="flex flex-wrap items-center gap-3">
                <input
                    type="hidden"
                    name={`limits[${limit.key}][is_unlimited]`}
                    value={unlimited ? '1' : '0'}
                />
                <Input
                    id={id}
                    name={`limits[${limit.key}][value]`}
                    type="number"
                    min={0}
                    step={limit.valueType === 'entero' ? 1 : 0.01}
                    defaultValue={limit.pendingValue ?? limit.value ?? ''}
                    disabled={unlimited}
                    required={!unlimited}
                    className="w-40"
                />
                <span className="text-sm text-muted-foreground">
                    {limit.unit}
                </span>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={unlimited}
                        onChange={(event) => setUnlimited(event.target.checked)}
                        className="size-4 rounded border-input accent-primary"
                    />
                    Ilimitado
                </label>
            </div>
        </FormField>
    );
}
