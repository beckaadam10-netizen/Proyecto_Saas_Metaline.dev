import { router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { FilterDate, FilterSelect } from '@/components/records/filter-fields';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { todayIsoDate } from '@/lib/format';
import type {
    ReportFilterKey,
    ReportFilterOptions,
    ReportFilterValues,
} from '@/types';

type Changes = Partial<ReportFilterValues> & { reporte?: string };

/**
 * Recarga la página con otros filtros. Los vacíos no van en la URL; el
 * servidor completa el período y la moneda por defecto.
 */
export function useReportFilters(
    url: (options: { query: Record<string, string> }) => string,
    filters: ReportFilterValues,
    only: string[],
    extra: Record<string, string> = {},
) {
    return (changes: Changes) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...extra, ...changes })
                .filter(([, value]) => value !== null && value !== '')
                .map(([key, value]) => [key, String(value)]),
        );

        router.get(
            url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: [...only, 'filters', 'errors'],
            },
        );
    };
}

/** Atajos de período, calculados con la fecha del navegador. */
function presets(): { label: string; desde: string; hasta: string }[] {
    const today = todayIsoDate();
    const [year, month] = today.split('-');

    return [
        { label: 'Este mes', desde: `${year}-${month}-01`, hasta: today },
        { label: 'Este año', desde: `${year}-01-01`, hasta: today },
        {
            label: 'Año pasado',
            desde: `${Number(year) - 1}-01-01`,
            hasta: `${Number(year) - 1}-12-31`,
        },
    ];
}

/** Barra de filtros del panel financiero y de los reportes. */
export function ReportFilters({
    filters,
    options,
    show,
    onChange,
}: {
    filters: ReportFilterValues;
    options: ReportFilterOptions;
    show: ReportFilterKey[];
    onChange: (changes: Changes) => void;
}) {
    const uses = (key: ReportFilterKey) => show.includes(key);
    const narrowed = Boolean(
        filters.cliente || filters.tipo || filters.producto,
    );

    return (
        <div className="flex flex-col gap-3 rounded-xl border border-border bg-card p-4">
            <div className="flex flex-wrap items-center gap-3">
                {uses('periodo') && (
                    <>
                        {/* Un rango al revés no se envía: se corrige el otro extremo. */}
                        <FilterDate
                            label="Desde"
                            value={filters.desde}
                            onChange={(desde) =>
                                desde &&
                                onChange({
                                    desde,
                                    hasta:
                                        filters.hasta < desde
                                            ? desde
                                            : filters.hasta,
                                })
                            }
                        />
                        <FilterDate
                            label="Hasta"
                            value={filters.hasta}
                            onChange={(hasta) =>
                                hasta &&
                                onChange({
                                    hasta,
                                    desde:
                                        filters.desde > hasta
                                            ? hasta
                                            : filters.desde,
                                })
                            }
                        />
                        <div className="flex flex-wrap gap-1">
                            {presets().map((preset) => (
                                <Button
                                    key={preset.label}
                                    variant={
                                        filters.desde === preset.desde &&
                                        filters.hasta === preset.hasta
                                            ? 'secondary'
                                            : 'ghost'
                                    }
                                    size="sm"
                                    onClick={() =>
                                        onChange({
                                            desde: preset.desde,
                                            hasta: preset.hasta,
                                        })
                                    }
                                >
                                    {preset.label}
                                </Button>
                            ))}
                        </div>
                    </>
                )}
            </div>
            <div className="grid gap-3 sm:grid-cols-2 xl:flex xl:flex-wrap">
                <div className="xl:w-[200px]">
                    <Choice
                        label="Moneda"
                        items={options.currencies}
                        value={filters.moneda}
                        onChange={(moneda) => onChange({ moneda })}
                    />
                </div>
                {uses('agrupar') && (
                    <div className="xl:w-[160px]">
                        <Choice
                            label="Agrupar"
                            items={options.groupings}
                            value={filters.agrupar}
                            onChange={(agrupar) =>
                                onChange({
                                    agrupar:
                                        agrupar as ReportFilterValues['agrupar'],
                                })
                            }
                        />
                    </div>
                )}
                {uses('cliente') && (
                    <FilterSelect
                        all="Todos los clientes"
                        items={options.clients}
                        value={filters.cliente}
                        onChange={(value) =>
                            onChange({ cliente: value ? Number(value) : null })
                        }
                    />
                )}
                {uses('tipo') && (
                    <FilterSelect
                        all="Cualquier tipo de operación"
                        items={options.serviceTypes}
                        value={filters.tipo}
                        onChange={(tipo) => onChange({ tipo })}
                    />
                )}
                {uses('producto') && (
                    <FilterSelect
                        all="Todos los productos"
                        items={options.products}
                        value={filters.producto}
                        onChange={(value) =>
                            onChange({
                                producto: value ? Number(value) : null,
                            })
                        }
                    />
                )}
                {narrowed && (
                    <Button
                        variant="ghost"
                        onClick={() =>
                            onChange({
                                cliente: null,
                                tipo: null,
                                producto: null,
                            })
                        }
                    >
                        <X />
                        Quitar filtros
                    </Button>
                )}
            </div>
        </div>
    );
}

/** Lista sin opción "todos": siempre hay un valor elegido. */
function Choice({
    label,
    items,
    value,
    onChange,
}: {
    label: string;
    items: { value: string; label: string }[];
    value: string;
    onChange: (value: string) => void;
}) {
    return (
        <Select value={value} onValueChange={onChange}>
            <SelectTrigger className="w-full" aria-label={label}>
                <SelectValue />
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
