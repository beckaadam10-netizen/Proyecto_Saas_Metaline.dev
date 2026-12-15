import { Banknote } from 'lucide-react';
import { ConfirmAction } from '@/components/confirm-action';
import { EntityDialog } from '@/components/records/entity-dialog';
import { FormField } from '@/components/records/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCurrency, formatDateTime } from '@/lib/format';
import priceRoutes from '@/routes/plans/prices';
import type { Option, PlanDetail, PlanPrice } from '@/types';

/**
 * Precios vigentes y anteriores. Un precio no se edita: al cambiarlo se
 * registra otro y el anterior queda en la lista.
 */
export function PricesTab({
    plan,
    prices,
    periods,
    canManage,
}: {
    plan: PlanDetail;
    prices: PlanPrice[];
    periods: Option[];
    canManage: boolean;
}) {
    return (
        <div className="space-y-6">
            <div className="grid gap-4 md:grid-cols-2">
                {periods.map((period) => {
                    const current = prices.find(
                        (price) =>
                            price.period === period.value &&
                            price.validUntil === null,
                    );
                    const needsReason =
                        current !== undefined && plan.status !== 'borrador';

                    return (
                        <section
                            key={period.value}
                            aria-label={`Precio ${period.label.toLowerCase()}`}
                            className="flex flex-col gap-4 rounded-xl border border-border bg-card p-5"
                        >
                            <div>
                                <h2 className="text-xs text-muted-foreground">
                                    Precio {period.label.toLowerCase()}
                                </h2>
                                <p className="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums">
                                    {current ? (
                                        formatCurrency(
                                            current.amount,
                                            current.currency,
                                        )
                                    ) : (
                                        <span className="text-base font-normal text-muted-foreground">
                                            Sin definir
                                        </span>
                                    )}
                                </p>
                                {current && (
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Desde el{' '}
                                        {formatDateTime(current.validFrom)}
                                    </p>
                                )}
                            </div>

                            {canManage && (
                                <div className="mt-auto flex flex-wrap gap-2">
                                    <EntityDialog
                                        trigger={
                                            <Button variant="outline" size="sm">
                                                <Banknote />
                                                {current
                                                    ? 'Cambiar precio'
                                                    : 'Definir precio'}
                                            </Button>
                                        }
                                        title={`Precio ${period.label.toLowerCase()}`}
                                        description="El precio anterior se conserva. Los contratos ya firmados mantendrán el suyo."
                                        submitLabel="Registrar precio"
                                        form={priceRoutes.store.form(plan.id)}
                                    >
                                        {(errors) => (
                                            <div className="space-y-5">
                                                <input
                                                    type="hidden"
                                                    name="billing_period"
                                                    value={period.value}
                                                />
                                                <FormField
                                                    id="price-amount"
                                                    label={`Importe (${plan.currency === 'BOB' ? 'Bs' : plan.currency})`}
                                                    required
                                                    error={errors.amount}
                                                >
                                                    <Input
                                                        id="price-amount"
                                                        name="amount"
                                                        type="number"
                                                        inputMode="decimal"
                                                        min={0}
                                                        step="0.01"
                                                        defaultValue={
                                                            current?.amount
                                                        }
                                                        required
                                                    />
                                                </FormField>
                                                <FormField
                                                    id="price-reason"
                                                    label="Motivo"
                                                    required={needsReason}
                                                    error={errors.reason}
                                                >
                                                    <Input
                                                        id="price-reason"
                                                        name="reason"
                                                        maxLength={200}
                                                        required={needsReason}
                                                        placeholder={
                                                            needsReason
                                                                ? 'Obligatorio al cambiar un precio.'
                                                                : 'Opcional.'
                                                        }
                                                    />
                                                </FormField>
                                            </div>
                                        )}
                                    </EntityDialog>
                                    {current && (
                                        <ConfirmAction
                                            trigger={
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                >
                                                    Retirar
                                                </Button>
                                            }
                                            title={`Retirar precio ${period.label.toLowerCase()}`}
                                            description="El plan dejará de ofrecerse en este período. El precio queda en el historial."
                                            confirmLabel="Retirar precio"
                                            form={priceRoutes.retire.form({
                                                plan: plan.id,
                                                price: current.id,
                                            })}
                                        />
                                    )}
                                </div>
                            )}
                        </section>
                    );
                })}
            </div>

            {prices.length > 0 && (
                <section className="overflow-hidden rounded-xl border border-border bg-card">
                    <h2 className="border-b border-border px-5 py-3 text-sm font-semibold">
                        Historial de precios
                    </h2>
                    <ul className="divide-y divide-border">
                        {prices.map((price) => (
                            <li
                                key={price.id}
                                className="flex flex-col gap-1 px-5 py-3.5 text-sm sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div>
                                    <p className="font-medium">
                                        <span className="tabular-nums">
                                            {formatCurrency(
                                                price.amount,
                                                price.currency,
                                            )}
                                        </span>{' '}
                                        <span className="font-normal text-muted-foreground">
                                            {price.periodLabel.toLowerCase()}
                                        </span>
                                    </p>
                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                        {price.author ?? 'Sistema'}
                                        {price.reason && ` · ${price.reason}`}
                                    </p>
                                </div>
                                <p className="text-xs text-muted-foreground sm:text-right">
                                    {formatDateTime(price.validFrom)}
                                    <span className="block">
                                        {price.validUntil
                                            ? `hasta ${formatDateTime(price.validUntil)}`
                                            : 'Vigente'}
                                    </span>
                                </p>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </div>
    );
}
