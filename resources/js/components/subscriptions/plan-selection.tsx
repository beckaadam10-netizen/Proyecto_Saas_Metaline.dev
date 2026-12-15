import { useState } from 'react';
import { FormField } from '@/components/records/form-field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatCurrency } from '@/lib/format';
import type { OfferedPlan } from '@/types';

/**
 * Plan, período y precio elegidos. Al cambiar de plan o de período propone
 * el precio de lista; si se acuerda otro, pide el motivo.
 */
export function usePlanSelection(
    plans: OfferedPlan[],
    initial: { planId?: number; period?: string } = {},
) {
    const firstPlan = plans.find((item) => item.id === initial.planId);
    const firstPrice =
        firstPlan?.prices.find((item) => item.period === initial.period) ??
        firstPlan?.prices[0];

    const [planId, setPlanId] = useState(firstPlan ? String(firstPlan.id) : '');
    const [period, setPeriod] = useState(firstPrice?.period ?? '');
    const [price, setPrice] = useState(firstPrice?.amount.toString() ?? '');

    const plan = plans.find((item) => String(item.id) === planId);
    const listPrice = plan?.prices.find((item) => item.period === period);

    return {
        plan,
        planId,
        period,
        price,
        listPrice,
        isCustomPrice:
            listPrice !== undefined &&
            price !== '' &&
            Number(price) !== listPrice.amount,
        setPrice,
        selectPlan: (id: string) => {
            const next = plans.find((item) => String(item.id) === id);
            const nextPrice =
                next?.prices.find((item) => item.period === period) ??
                next?.prices[0];

            setPlanId(id);
            setPeriod(nextPrice?.period ?? '');
            setPrice(nextPrice?.amount.toString() ?? '');
        },
        selectPeriod: (value: string) => {
            setPeriod(value);
            setPrice(
                plan?.prices
                    .find((item) => item.period === value)
                    ?.amount.toString() ?? '',
            );
        },
    };
}

export type PlanSelection = ReturnType<typeof usePlanSelection>;

export function PlanSelectionFields({
    plans,
    selection,
    errors,
    showProduct = false,
}: {
    plans: OfferedPlan[];
    selection: PlanSelection;
    errors: Record<string, string>;
    /** Muestra el producto junto al plan. */
    showProduct?: boolean;
}) {
    const { plan, listPrice } = selection;

    return (
        <div className="grid gap-5 sm:grid-cols-2">
            <FormField
                id="plan_id"
                label="Plan"
                required
                error={errors.plan_id}
                className="sm:col-span-2"
            >
                <Select
                    name="plan_id"
                    value={selection.planId || undefined}
                    onValueChange={selection.selectPlan}
                >
                    <SelectTrigger id="plan_id" className="w-full">
                        <SelectValue placeholder="Selecciona un plan" />
                    </SelectTrigger>
                    <SelectContent>
                        {plans.map((item) => (
                            <SelectItem key={item.id} value={String(item.id)}>
                                {showProduct
                                    ? `${item.productName} · ${item.name}`
                                    : item.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                {plan && plan.limits.length > 0 && (
                    <p className="text-xs text-muted-foreground">
                        {plan.limits
                            .map((limit) => `${limit.name}: ${limit.value}`)
                            .join(' · ')}
                    </p>
                )}
            </FormField>

            <FormField
                id="billing_period"
                label="Período de facturación"
                required
                error={errors.billing_period}
            >
                <Select
                    name="billing_period"
                    value={selection.period || undefined}
                    onValueChange={selection.selectPeriod}
                    disabled={!plan}
                >
                    <SelectTrigger id="billing_period" className="w-full">
                        <SelectValue placeholder="Primero elige un plan" />
                    </SelectTrigger>
                    <SelectContent>
                        {(plan?.prices ?? []).map((item) => (
                            <SelectItem key={item.period} value={item.period}>
                                {item.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </FormField>

            <FormField
                id="price"
                label={`Precio acordado${plan ? ` (${plan.currency === 'BOB' ? 'Bs' : plan.currency})` : ''}`}
                required
                error={errors.price}
                hint={
                    plan && listPrice
                        ? `Precio de lista: ${formatCurrency(listPrice.amount, plan.currency)}`
                        : undefined
                }
            >
                <Input
                    id="price"
                    name="price"
                    type="number"
                    inputMode="decimal"
                    min={0}
                    step="0.01"
                    value={selection.price}
                    onChange={(event) => selection.setPrice(event.target.value)}
                    required
                />
            </FormField>

            {(selection.isCustomPrice || errors.price_reason) && (
                <FormField
                    id="price_reason"
                    label="Motivo del precio distinto"
                    required
                    error={errors.price_reason}
                    className="sm:col-span-2"
                >
                    <Input
                        id="price_reason"
                        name="price_reason"
                        maxLength={255}
                        required
                        placeholder="Ej.: descuento por contrato fundador"
                    />
                </FormField>
            )}
        </div>
    );
}
