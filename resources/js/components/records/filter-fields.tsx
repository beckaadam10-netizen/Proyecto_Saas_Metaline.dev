import { useState } from 'react';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Option } from '@/types';

const ALL = 'todos';

/** Filtro de un listado; la primera opción lo quita. */
export function FilterSelect({
    all,
    items,
    value,
    onChange,
}: {
    all: string;
    items: Option[];
    value: string | number | null;
    onChange: (value: string | null) => void;
}) {
    return (
        <Select
            value={value ? String(value) : ALL}
            onValueChange={(next) => onChange(next === ALL ? null : next)}
        >
            <SelectTrigger className="w-full xl:w-[220px]" aria-label={all}>
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value={ALL}>{all}</SelectItem>
                {items.map((item) => (
                    <SelectItem key={item.value} value={item.value}>
                        {item.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

/**
 * Filtro por fecha. Al escribir el año a mano el navegador pasa por fechas
 * como 0002-12-01: se espera a que el año esté completo.
 */
export function FilterDate({
    label,
    value,
    onChange,
}: {
    label: string;
    value: string | null;
    onChange: (value: string | null) => void;
}) {
    const [draft, setDraft] = useState(value ?? '');
    const [previous, setPrevious] = useState(value);

    if (value !== previous) {
        setPrevious(value);
        setDraft(value ?? '');
    }

    return (
        <label className="flex items-center gap-2 text-sm text-muted-foreground">
            {label}
            <Input
                type="date"
                value={draft}
                onChange={(event) => {
                    const next = event.target.value;
                    setDraft(next);

                    if (next === '' || next >= '2000') {
                        onChange(next || null);
                    }
                }}
                className="w-full text-foreground xl:w-[160px]"
            />
        </label>
    );
}
