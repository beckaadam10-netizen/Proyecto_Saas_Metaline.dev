import { ArrowDown, ArrowUp, Copy, Plus, Trash2 } from 'lucide-react';
import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatCurrency } from '@/lib/format';
import type { QuotationLine } from '@/types';

/** Igual que QuotationRequest::MAX_ITEMS. */
const MAX_LINES = 100;

const cents = (value: string | number) => Math.round(Number(value || 0) * 100);

/** Importe de un renglón, redondeado igual que en Laravel. */
export const lineCents = (line: QuotationLine) =>
    Math.round((cents(line.quantity) * cents(line.unit_price)) / 100);

/** Renglón con una clave estable para React. */
export type EditableLine = QuotationLine & { key: number };

let nextKey = 0;

export const toEditable = (line: QuotationLine): EditableLine => ({
    ...line,
    key: nextKey++,
});

export const emptyLine = (module = ''): EditableLine =>
    toEditable({ module, description: '', quantity: '1', unit_price: '' });

/** Módulos y funcionalidades que se cotizan, con su cantidad y precio. */
export function QuotationLines({
    lines,
    onChange,
    currency,
    errors,
}: {
    lines: EditableLine[];
    onChange: (lines: EditableLine[]) => void;
    currency: string;
    errors: Record<string, string>;
}) {
    const set = (index: number, changes: Partial<QuotationLine>) =>
        onChange(
            lines.map((line, position) =>
                position === index ? { ...line, ...changes } : line,
            ),
        );

    const move = (index: number, offset: number) => {
        const next = [...lines];
        [next[index], next[index + offset]] = [
            next[index + offset],
            next[index],
        ];
        onChange(next);
    };

    return (
        <div className="space-y-3">
            {errors.items && <InputError message={errors.items} />}
            <ol className="space-y-3">
                {lines.map((line, index) => {
                    const id = (field: string) => `item-${index}-${field}`;
                    const name = (field: string) => `items[${index}][${field}]`;
                    const error = (field: string) =>
                        errors[`items.${index}.${field}`];
                    const number = index + 1;

                    return (
                        <li
                            key={line.key}
                            className="rounded-lg border border-border p-4"
                        >
                            <div className="mb-3 flex items-center justify-between gap-2">
                                <span className="text-xs font-medium text-muted-foreground">
                                    Renglón {number}
                                </span>
                                <div className="flex gap-0.5">
                                    <LineButton
                                        label={`Subir el renglón ${number}`}
                                        disabled={index === 0}
                                        onClick={() => move(index, -1)}
                                    >
                                        <ArrowUp />
                                    </LineButton>
                                    <LineButton
                                        label={`Bajar el renglón ${number}`}
                                        disabled={index === lines.length - 1}
                                        onClick={() => move(index, 1)}
                                    >
                                        <ArrowDown />
                                    </LineButton>
                                    <LineButton
                                        label={`Duplicar el renglón ${number}`}
                                        disabled={lines.length >= MAX_LINES}
                                        onClick={() =>
                                            onChange(
                                                lines.toSpliced(
                                                    index + 1,
                                                    0,
                                                    toEditable(line),
                                                ),
                                            )
                                        }
                                    >
                                        <Copy />
                                    </LineButton>
                                    <LineButton
                                        label={`Quitar el renglón ${number}`}
                                        disabled={lines.length === 1}
                                        onClick={() =>
                                            onChange(lines.toSpliced(index, 1))
                                        }
                                    >
                                        <Trash2 />
                                    </LineButton>
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-6">
                                <div className="grid content-start gap-1.5 sm:col-span-2">
                                    <Label htmlFor={id('module')}>Módulo</Label>
                                    <Input
                                        id={id('module')}
                                        name={name('module')}
                                        value={line.module}
                                        onChange={(event) =>
                                            set(index, {
                                                module: event.target.value,
                                            })
                                        }
                                        maxLength={100}
                                        placeholder="Opcional"
                                    />
                                    <InputError message={error('module')} />
                                </div>
                                <div className="grid content-start gap-1.5 sm:col-span-4">
                                    <Label htmlFor={id('description')}>
                                        Descripción
                                    </Label>
                                    <Textarea
                                        id={id('description')}
                                        name={name('description')}
                                        value={line.description}
                                        onChange={(event) =>
                                            set(index, {
                                                description: event.target.value,
                                            })
                                        }
                                        rows={1}
                                        maxLength={500}
                                        required
                                        className="min-h-9"
                                    />
                                    <InputError
                                        message={error('description')}
                                    />
                                </div>
                                <div className="grid content-start gap-1.5 sm:col-span-2">
                                    <Label htmlFor={id('quantity')}>
                                        Cantidad
                                    </Label>
                                    <Input
                                        id={id('quantity')}
                                        name={name('quantity')}
                                        type="number"
                                        inputMode="decimal"
                                        min="0.01"
                                        step="0.01"
                                        value={line.quantity}
                                        onChange={(event) =>
                                            set(index, {
                                                quantity: event.target.value,
                                            })
                                        }
                                        required
                                    />
                                    <InputError message={error('quantity')} />
                                </div>
                                <div className="grid content-start gap-1.5 sm:col-span-2">
                                    <Label htmlFor={id('unit_price')}>
                                        Precio unitario
                                    </Label>
                                    <Input
                                        id={id('unit_price')}
                                        name={name('unit_price')}
                                        type="number"
                                        inputMode="decimal"
                                        min="0"
                                        step="0.01"
                                        value={line.unit_price}
                                        onChange={(event) =>
                                            set(index, {
                                                unit_price: event.target.value,
                                            })
                                        }
                                        required
                                    />
                                    <InputError message={error('unit_price')} />
                                </div>
                                <div className="grid content-start gap-1.5 sm:col-span-2 sm:text-right">
                                    <span className="text-sm font-medium">
                                        Importe
                                    </span>
                                    <span className="text-sm leading-9 tabular-nums">
                                        {formatCurrency(
                                            lineCents(line) / 100,
                                            currency,
                                        )}
                                    </span>
                                </div>
                            </div>
                        </li>
                    );
                })}
            </ol>
            <Button
                type="button"
                variant="outline"
                size="sm"
                disabled={lines.length >= MAX_LINES}
                // Lo habitual es seguir en el mismo módulo.
                onClick={() =>
                    onChange([...lines, emptyLine(lines.at(-1)?.module)])
                }
            >
                <Plus />
                Agregar renglón
            </Button>
        </div>
    );
}

function LineButton({
    label,
    ...props
}: { label: string } & ComponentProps<typeof Button>) {
    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className="size-8"
            aria-label={label}
            title={label}
            {...props}
        />
    );
}
