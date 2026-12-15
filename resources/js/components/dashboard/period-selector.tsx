import { router, usePage } from '@inertiajs/react';
import { CalendarRange } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { todayIsoDate } from '@/lib/format';
import { dashboard } from '@/routes';
import type { DashboardPeriod, DashboardPeriodPreset } from '@/types';

const PRESETS: { value: DashboardPeriodPreset; label: string }[] = [
    { value: '7d', label: 'Últimos 7 días' },
    { value: '30d', label: 'Últimos 30 días' },
    { value: '90d', label: 'Últimos 90 días' },
    { value: '12m', label: 'Últimos 12 meses' },
    { value: 'personalizado', label: 'Personalizado…' },
];

/**
 * Selector de período del dashboard. Los filtros viajan en la URL
 * (?periodo=…&desde=…&hasta=…) y Laravel los valida.
 */
export function PeriodSelector({ period }: { period: DashboardPeriod }) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const [preset, setPreset] = useState<DashboardPeriodPreset>(period.preset);
    const [from, setFrom] = useState(period.from);
    const [to, setTo] = useState(period.to);
    const today = todayIsoDate();

    const visit = (query: Record<string, string>) =>
        router.get(
            dashboard.url({ query }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                only: ['dashboard', 'errors'],
            },
        );

    const onPresetChange = (value: string) => {
        const next = value as DashboardPeriodPreset;
        setPreset(next);

        if (next !== 'personalizado') {
            visit({ periodo: next });
        }
    };

    return (
        <div className="flex flex-col items-stretch gap-2 sm:items-end">
            <Select value={preset} onValueChange={onPresetChange}>
                <SelectTrigger
                    className="w-full bg-card sm:w-[200px]"
                    aria-label="Período del dashboard"
                >
                    <CalendarRange className="size-4 text-muted-foreground" />
                    <SelectValue />
                </SelectTrigger>
                <SelectContent align="end">
                    {PRESETS.map((item) => (
                        <SelectItem key={item.value} value={item.value}>
                            {item.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>

            {preset === 'personalizado' && (
                <form
                    className="flex flex-wrap items-end gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        visit({
                            periodo: 'personalizado',
                            desde: from,
                            hasta: to,
                        });
                    }}
                >
                    <div className="grid gap-1">
                        <Label htmlFor="periodo-desde" className="text-xs">
                            Desde
                        </Label>
                        <Input
                            id="periodo-desde"
                            type="date"
                            value={from}
                            max={to || today}
                            onChange={(event) => setFrom(event.target.value)}
                            className="h-9 bg-card"
                            required
                        />
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="periodo-hasta" className="text-xs">
                            Hasta
                        </Label>
                        <Input
                            id="periodo-hasta"
                            type="date"
                            value={to}
                            min={from}
                            max={today}
                            onChange={(event) => setTo(event.target.value)}
                            className="h-9 bg-card"
                            required
                        />
                    </div>
                    <Button type="submit" size="sm" className="h-9">
                        Aplicar
                    </Button>
                </form>
            )}

            <InputError
                message={errors.periodo ?? errors.desde ?? errors.hasta}
            />
        </div>
    );
}
