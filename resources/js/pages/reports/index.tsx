import { Head, Link } from '@inertiajs/react';
import { FileSpreadsheet, FileText, Info, TriangleAlert } from 'lucide-react';
import { PageHeader } from '@/components/records/page-header';
import {
    ReportFilters,
    useReportFilters,
} from '@/components/reports/report-filters';
import { Button } from '@/components/ui/button';
import { formatCurrency, formatDate, formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import { exportMethod, index } from '@/routes/reports';
import type {
    ReportColumn,
    ReportDefinition,
    ReportFilterOptions,
    ReportFilterValues,
    ReportTable,
} from '@/types';

type Props = {
    reports: ReportDefinition[];
    report: string;
    table: ReportTable;
    filters: ReportFilterValues;
    options: ReportFilterOptions;
};

const NUMERIC: ReportColumn['type'][] = ['money', 'number'];

export default function ReportsIndex({
    reports,
    report,
    table,
    filters,
    options,
}: Props) {
    const current = reports.find((item) => item.key === report) ?? reports[0];
    const apply = useReportFilters(index.url, filters, ['table', 'report'], {
        reporte: report,
    });

    // La descarga es un archivo, no una página: enlace normal.
    const query = Object.fromEntries(
        Object.entries({ ...filters, reporte: report })
            .filter(([, value]) => value !== null && value !== '')
            .map(([key, value]) => [key, String(value)]),
    );

    const cell = (
        column: ReportColumn,
        value: string | number | null | undefined,
    ) => {
        if (value === null || value === undefined || value === '') {
            return <span className="text-muted-foreground">—</span>;
        }

        switch (column.type) {
            case 'money':
                return formatCurrency(Number(value), filters.moneda);
            case 'number':
                return formatNumber(Number(value));
            case 'date':
                return formatDate(String(value));
            default:
                return value;
        }
    };

    return (
        <>
            <Head title={`Reportes · ${current.title}`} />

            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Control"
                    title="Reportes"
                    description="Reportes financieros calculados con los registros del sistema. Se exportan con los mismos filtros."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" asChild>
                                <a href={exportMethod.url('pdf', { query })}>
                                    <FileText />
                                    Exportar PDF
                                </a>
                            </Button>
                            <Button variant="outline" asChild>
                                <a href={exportMethod.url('xlsx', { query })}>
                                    <FileSpreadsheet />
                                    Exportar Excel
                                </a>
                            </Button>
                        </div>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
                    <nav
                        aria-label="Reportes disponibles"
                        className="flex gap-1 overflow-x-auto lg:flex-col lg:overflow-visible"
                    >
                        {reports.map((item) => (
                            <Link
                                key={item.key}
                                href={index.url({
                                    query: { ...query, reporte: item.key },
                                })}
                                preserveScroll
                                aria-current={
                                    item.key === report ? 'page' : undefined
                                }
                                className={cn(
                                    'shrink-0 rounded-lg px-3 py-2 text-sm transition-colors lg:shrink',
                                    item.key === report
                                        ? 'bg-accent font-medium text-accent-foreground'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground',
                                )}
                            >
                                {item.title}
                            </Link>
                        ))}
                    </nav>

                    <div className="flex min-w-0 flex-col gap-4">
                        <div>
                            <h2 className="text-lg font-semibold tracking-tight">
                                {current.title}
                            </h2>
                            <p className="text-sm text-muted-foreground">
                                {current.description}
                            </p>
                        </div>

                        <ReportFilters
                            filters={filters}
                            options={options}
                            show={current.filters}
                            onChange={apply}
                        />

                        {table.truncated && (
                            <p className="flex items-start gap-2 rounded-lg border border-amber-300/70 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                                En pantalla se muestran las primeras{' '}
                                {formatNumber(table.rows.length)} filas. Los
                                totales y los archivos exportados incluyen
                                todas.
                            </p>
                        )}

                        <section className="overflow-hidden rounded-xl border border-border bg-card">
                            {table.rows.length === 0 ? (
                                <p className="px-4 py-16 text-center text-sm text-muted-foreground">
                                    No hay registros con estos filtros.
                                </p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="w-full text-sm">
                                        <caption className="sr-only">
                                            {table.title}
                                        </caption>
                                        <thead>
                                            <tr className="border-b border-border text-left text-xs text-muted-foreground">
                                                {table.columns.map((column) => (
                                                    <th
                                                        key={column.key}
                                                        scope="col"
                                                        className={cn(
                                                            'px-4 py-2.5 font-medium whitespace-nowrap',
                                                            NUMERIC.includes(
                                                                column.type,
                                                            ) && 'text-right',
                                                        )}
                                                    >
                                                        {column.label}
                                                    </th>
                                                ))}
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-border">
                                            {table.rows.map((row, rowIndex) => (
                                                <tr
                                                    key={rowIndex}
                                                    className="hover:bg-muted/40"
                                                >
                                                    {table.columns.map(
                                                        (column, index) => (
                                                            <td
                                                                key={column.key}
                                                                className={cn(
                                                                    'px-4 py-2.5',
                                                                    NUMERIC.includes(
                                                                        column.type,
                                                                    ) &&
                                                                        'text-right whitespace-nowrap tabular-nums',
                                                                    column.type ===
                                                                        'date' &&
                                                                        'whitespace-nowrap',
                                                                )}
                                                            >
                                                                {index === 0 &&
                                                                row.href ? (
                                                                    <Link
                                                                        href={
                                                                            row.href
                                                                        }
                                                                        className="font-medium hover:underline"
                                                                    >
                                                                        {cell(
                                                                            column,
                                                                            row[
                                                                                column
                                                                                    .key
                                                                            ],
                                                                        )}
                                                                    </Link>
                                                                ) : (
                                                                    cell(
                                                                        column,
                                                                        row[
                                                                            column
                                                                                .key
                                                                        ],
                                                                    )
                                                                )}
                                                            </td>
                                                        ),
                                                    )}
                                                </tr>
                                            ))}
                                        </tbody>
                                        {table.totals && (
                                            <tfoot>
                                                <tr className="border-t-2 border-border font-semibold">
                                                    {table.columns.map(
                                                        (column, index) => (
                                                            <td
                                                                key={column.key}
                                                                className={cn(
                                                                    'px-4 py-3',
                                                                    NUMERIC.includes(
                                                                        column.type,
                                                                    ) &&
                                                                        'text-right whitespace-nowrap tabular-nums',
                                                                )}
                                                            >
                                                                {table.totals &&
                                                                column.key in
                                                                    table.totals
                                                                    ? formatCurrency(
                                                                          table
                                                                              .totals[
                                                                              column
                                                                                  .key
                                                                          ],
                                                                          filters.moneda,
                                                                      )
                                                                    : index ===
                                                                        0
                                                                      ? 'Total'
                                                                      : ''}
                                                            </td>
                                                        ),
                                                    )}
                                                </tr>
                                            </tfoot>
                                        )}
                                    </table>
                                </div>
                            )}
                        </section>

                        {table.notes.map((note) => (
                            <p
                                key={note}
                                className="flex items-start gap-2 text-xs text-muted-foreground"
                            >
                                <Info className="mt-0.5 size-3.5 shrink-0" />
                                {note}
                            </p>
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}

ReportsIndex.layout = {
    breadcrumbs: [{ title: 'Reportes', href: index() }],
};
