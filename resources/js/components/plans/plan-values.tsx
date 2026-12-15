import { Check, Minus } from 'lucide-react';
import { formatCurrency, formatNumber } from '@/lib/format';
import type {
    PlanFeatureSetting,
    PlanLimitMap,
    PlanListItem,
    ProductLimit,
} from '@/types';

/** Importe de un período, o "—" si el plan no se ofrece en él. */
export function PlanAmount({
    amount,
    currency,
}: {
    amount: number | null;
    currency: string;
}) {
    if (amount === null) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <span className="tabular-nums">{formatCurrency(amount, currency)}</span>
    );
}

export function AnnualSaving({ plan }: { plan: PlanListItem }) {
    if (plan.annualSaving === null) {
        return null;
    }

    return (
        <span className="block text-xs text-muted-foreground">
            Ahorra {plan.annualSaving} % al año
        </span>
    );
}

/** Cantidad de un límite en un plan, con su unidad. */
export function LimitValue({
    limit,
    values,
}: {
    limit: ProductLimit;
    values: PlanLimitMap;
}) {
    const item = values[limit.id];

    if (!item) {
        return <span className="text-muted-foreground">Sin definir</span>;
    }

    if (item.isUnlimited || item.value === null) {
        return <span className="font-medium">Ilimitado</span>;
    }

    return (
        <span className="font-medium tabular-nums">
            {formatNumber(item.value)} {limit.unit}
        </span>
    );
}

/** Cómo ofrece el plan una funcionalidad, con sus detalles. */
export function FeatureValue({
    setting,
    centered = false,
}: {
    setting?: PlanFeatureSetting;
    centered?: boolean;
}) {
    if (!setting) {
        return (
            <span className="inline-flex items-center gap-1.5 text-muted-foreground">
                <Minus className="size-4" aria-hidden="true" />
                <span className={centered ? 'sr-only' : 'text-xs'}>
                    No incluida
                </span>
            </span>
        );
    }

    return (
        <span className="inline-flex flex-col gap-1">
            <span
                className={`inline-flex items-center gap-1.5 ${centered ? 'justify-center' : ''}`}
            >
                {setting.mode === 'incluida' ? (
                    <>
                        <Check
                            className="size-4 text-success"
                            aria-hidden="true"
                        />
                        <span className={centered ? 'sr-only' : 'text-xs'}>
                            Incluida
                        </span>
                    </>
                ) : (
                    <span className="rounded-full border border-border px-2 py-0.5 text-[11px] font-medium">
                        Opcional
                    </span>
                )}
            </span>
            {setting.values.map((value) => (
                <span
                    key={value.name}
                    className="block text-xs text-muted-foreground"
                >
                    {value.name}: {value.value}
                </span>
            ))}
        </span>
    );
}
