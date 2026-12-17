import type { ComponentProps } from 'react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Option } from '@/types';

/** Lista desplegable de un formulario; su id es el nombre del campo. */
export function OptionSelect({
    id,
    name,
    items,
    placeholder,
    ...props
}: {
    /** Solo si el campo se envía aparte y no tiene nombre. */
    id?: string;
    items: Option[];
    placeholder?: string;
} & Omit<ComponentProps<typeof Select>, 'children'>) {
    return (
        <Select name={name} {...props}>
            <SelectTrigger id={id ?? name} className="w-full">
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                {items.map((item) => (
                    <SelectItem key={item.value} value={item.value}>
                        {item.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
