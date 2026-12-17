import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCurrency, formatDate } from '@/lib/format';
import type { ObligationItem } from '@/types';

/** Importe escrito por id de cuenta. */
export type Allocations = Record<number, string>;

const cents = (value: string | number | undefined) =>
    Math.round(Number(value || 0) * 100);

export function allocatedTotal(
    values: Allocations,
    obligations: ObligationItem[],
): number {
    return (
        obligations.reduce((sum, item) => sum + cents(values[item.id]), 0) / 100
    );
}

/**
 * Reparte un importe entre las cuentas con saldo. Lo que no se aplique
 * queda como saldo a favor del cliente.
 */
export function AllocationFields({
    obligations,
    values,
    onChange,
    available,
    currency,
    errors,
}: {
    obligations: ObligationItem[];
    values: Allocations;
    onChange: (values: Allocations) => void;
    available: number;
    currency: string;
    errors: Record<string, string>;
}) {
    const remaining =
        (cents(available) - cents(allocatedTotal(values, obligations))) / 100;

    /** Llena primero las cuentas más antiguas. */
    const distribute = () => {
        let left = cents(available);
        const next: Allocations = {};

        for (const item of obligations) {
            const part = Math.min(left, cents(item.balance));

            if (part > 0) {
                next[item.id] = (part / 100).toFixed(2);
                left -= part;
            }
        }

        onChange(next);
    };

    return (
        <div className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p role="status" className="text-sm">
                    {remaining < 0 ? (
                        <span className="text-destructive-foreground">
                            Te pasaste por{' '}
                            {formatCurrency(-remaining, currency)}
                        </span>
                    ) : (
                        <span className="text-muted-foreground">
                            Sin aplicar:{' '}
                            <span className="font-medium text-foreground tabular-nums">
                                {formatCurrency(remaining, currency)}
                            </span>
                            {remaining > 0 && ' (quedará como saldo a favor)'}
                        </span>
                    )}
                </p>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={distribute}
                    disabled={cents(available) <= 0}
                >
                    Repartir desde la más antigua
                </Button>
            </div>

            <ul className="divide-y divide-border rounded-lg border border-border">
                {obligations.map((item) => (
                    <li
                        key={item.id}
                        className="grid gap-2 p-3.5 text-sm sm:grid-cols-[1fr_180px] sm:items-center sm:gap-4"
                    >
                        <label
                            htmlFor={`allocation-${item.id}`}
                            className="min-w-0"
                        >
                            <span className="block">{item.concept}</span>
                            <span className="block text-xs text-muted-foreground">
                                <span className="font-mono">{item.code}</span>
                                {` · Saldo ${formatCurrency(item.balance, item.currency)} · ${item.status === 'vencida' ? 'Venció' : 'Vence'} el ${formatDate(item.dueOn)}`}
                            </span>
                        </label>
                        <div>
                            <Input
                                id={`allocation-${item.id}`}
                                name={`allocations[${item.id}]`}
                                type="number"
                                inputMode="decimal"
                                min={0}
                                max={item.balance}
                                step="0.01"
                                placeholder="0"
                                value={values[item.id] ?? ''}
                                onChange={(event) =>
                                    onChange({
                                        ...values,
                                        [item.id]: event.target.value,
                                    })
                                }
                                className="text-right"
                            />
                            {errors[`allocations.${item.id}`] && (
                                <p
                                    role="alert"
                                    className="mt-1 text-xs text-destructive-foreground"
                                >
                                    {errors[`allocations.${item.id}`]}
                                </p>
                            )}
                        </div>
                    </li>
                ))}
            </ul>
            {errors.allocations && (
                <p role="alert" className="text-sm text-destructive-foreground">
                    {errors.allocations}
                </p>
            )}
        </div>
    );
}
