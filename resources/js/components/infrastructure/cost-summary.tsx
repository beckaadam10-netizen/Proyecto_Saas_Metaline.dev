import { FilterSelect } from '@/components/records/filter-fields';
import type { CostReport } from '@/types';
import { moneyText } from './cost-badges';

const MONTHS = [
    'Enero',
    'Febrero',
    'Marzo',
    'Abril',
    'Mayo',
    'Junio',
    'Julio',
    'Agosto',
    'Septiembre',
    'Octubre',
    'Noviembre',
    'Diciembre',
];

const HEADER = 'px-4 py-2.5 font-medium';

/** Pagado por mes y reparto por proveedor, servidor, producto e instalación. */
export function CostSummary({
    report,
    years,
    onYear,
}: {
    report: CostReport;
    years: number[];
    onYear: (year: string | null) => void;
}) {
    const current = String(years[0]);

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="max-w-2xl text-sm text-muted-foreground">
                    Lo estimado sale de los costos activos de hoy. Lo pagado, de
                    los pagos registrados en {report.year}. Un gasto compartido
                    no se reparte: aparece como "Sin asignar".
                </p>
                {years.length > 1 && (
                    <FilterSelect
                        all={`Año ${current}`}
                        items={years.slice(1).map((year) => ({
                            value: String(year),
                            label: `Año ${year}`,
                        }))}
                        value={
                            String(report.year) === current ? null : report.year
                        }
                        onChange={onYear}
                    />
                )}
            </div>

            <div className="grid gap-4 xl:grid-cols-2">
                {report.breakdowns.map((group) => (
                    <section
                        key={group.title}
                        className="overflow-hidden rounded-xl border border-border bg-card"
                    >
                        <h3 className="border-b border-border px-4 py-3 text-sm font-semibold">
                            {group.title}
                        </h3>
                        {group.rows.length === 0 ? (
                            <p className="px-4 py-6 text-sm text-muted-foreground">
                                Sin costos registrados.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                            <th scope="col" className={HEADER}>
                                                Nombre
                                            </th>
                                            <th
                                                scope="col"
                                                className={`text-right ${HEADER}`}
                                            >
                                                Estimado al mes
                                            </th>
                                            <th
                                                scope="col"
                                                className={`text-right ${HEADER}`}
                                            >
                                                Pagado en {report.year}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {group.rows.map((row) => (
                                            <tr key={row.name ?? ''}>
                                                <td
                                                    className={
                                                        row.name
                                                            ? 'px-4 py-2.5'
                                                            : 'px-4 py-2.5 text-muted-foreground'
                                                    }
                                                >
                                                    {row.name ?? 'Sin asignar'}
                                                </td>
                                                <td className="px-4 py-2.5 text-right tabular-nums">
                                                    {moneyText(
                                                        row.estimatedMonthly,
                                                    ) ?? '—'}
                                                </td>
                                                <td className="px-4 py-2.5 text-right tabular-nums">
                                                    {moneyText(row.paidYear) ??
                                                        '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </section>
                ))}
            </div>

            <section className="overflow-hidden rounded-xl border border-border bg-card">
                <h3 className="border-b border-border px-4 py-3 text-sm font-semibold">
                    Pagado cada mes de {report.year}
                </h3>
                <dl className="grid sm:grid-cols-2 xl:grid-cols-4">
                    {report.months.map((item) => (
                        <div
                            key={item.month}
                            className="flex justify-between gap-3 px-4 py-2.5 text-sm"
                        >
                            <dt className="text-muted-foreground">
                                {MONTHS[item.month - 1]}
                            </dt>
                            <dd className="text-right tabular-nums">
                                {moneyText(item.paid) ?? '—'}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>
        </div>
    );
}
