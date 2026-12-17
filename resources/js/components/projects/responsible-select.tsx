import { useState } from 'react';
import { OptionSelect } from '@/components/records/option-select';
import type { Option } from '@/types';

/** Radix no admite una opción vacía: se traduce al enviar. */
const NOBODY = 'nadie';

/** Responsable opcional. Se envía como `responsible_id`. */
export function ResponsibleSelect({
    items,
    defaultValue,
}: {
    items: Option[];
    defaultValue?: string | null;
}) {
    const [value, setValue] = useState(defaultValue || NOBODY);

    return (
        <>
            <OptionSelect
                id="responsible"
                items={[{ value: NOBODY, label: 'Sin asignar' }, ...items]}
                value={value}
                onValueChange={setValue}
            />
            <input
                type="hidden"
                name="responsible_id"
                value={value === NOBODY ? '' : value}
            />
        </>
    );
}
