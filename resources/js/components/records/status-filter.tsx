import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

/**
 * Filtros rápidos por estado, con el total de registros de cada uno.
 */
export function StatusFilter<T extends string>({
    options,
    counts,
    value,
    onChange,
}: {
    options: Option<T>[];
    counts: Record<T, number>;
    value: T | null;
    onChange: (value: T | null) => void;
}) {
    const total = options.reduce((sum, { value }) => sum + counts[value], 0);
    const chips: { value: T | null; label: string; count: number }[] = [
        { value: null, label: 'Todos', count: total },
        ...options.map((option) => ({
            ...option,
            count: counts[option.value],
        })),
    ];

    return (
        <div
            className="flex flex-wrap gap-2"
            role="group"
            aria-label="Filtrar por estado"
        >
            {chips.map((chip) => {
                const active = value === chip.value;

                return (
                    <button
                        key={chip.label}
                        type="button"
                        onClick={() => onChange(chip.value)}
                        aria-pressed={active}
                        className={cn(
                            'inline-flex items-center gap-2 rounded-full border px-3 py-1 text-sm transition-colors',
                            active
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border bg-card hover:bg-muted',
                        )}
                    >
                        {chip.label}
                        <span
                            className={cn(
                                'text-xs tabular-nums',
                                active
                                    ? 'text-primary-foreground/80'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {formatNumber(chip.count)}
                        </span>
                    </button>
                );
            })}
        </div>
    );
}
