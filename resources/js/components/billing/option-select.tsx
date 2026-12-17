import type { ComponentProps } from 'react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Option } from '@/types';

/** Lista desplegable de un formulario; el id del campo es su nombre. */
export function OptionSelect({
    name,
    items,
    placeholder,
    ...props
}: {
    name: string;
    items: Option[];
    placeholder?: string;
} & Omit<ComponentProps<typeof Select>, 'children' | 'name'>) {
    return (
        <Select name={name} {...props}>
            <SelectTrigger id={name} className="w-full">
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
