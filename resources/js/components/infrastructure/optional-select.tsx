import { useState } from 'react';
import { OptionSelect } from '@/components/records/option-select';
import type { Option } from '@/types';

/** Radix no admite una opción vacía: se traduce al enviar. */
const NONE = 'ninguno';

/** Lista con una primera opción "ninguno", que se envía vacía. */
export function OptionalSelect({
    name,
    items,
    emptyLabel,
    defaultValue,
    onChange,
}: {
    name: string;
    items: Option[];
    emptyLabel: string;
    defaultValue?: string | number | null;
    onChange?: (value: string | null) => void;
}) {
    const [value, setValue] = useState(
        defaultValue ? String(defaultValue) : NONE,
    );

    return (
        <>
            <OptionSelect
                id={name}
                items={[{ value: NONE, label: emptyLabel }, ...items]}
                value={value}
                onValueChange={(next) => {
                    setValue(next);
                    onChange?.(next === NONE ? null : next);
                }}
            />
            <input
                type="hidden"
                name={name}
                value={value === NONE ? '' : value}
            />
        </>
    );
}
