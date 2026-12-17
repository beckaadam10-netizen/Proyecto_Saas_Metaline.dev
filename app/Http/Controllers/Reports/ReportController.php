<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportFilterRequest;
use App\Services\AuditLogger;
use App\Services\Reports\FinancialReports;
use App\Services\Reports\ReportExporter;
use App\Support\Reports\ReportFilters;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as FileResponse;

/**
 * Reportes financieros: se ven en pantalla y se exportan a PDF o Excel.
 */
class ReportController extends Controller
{
    public function __construct(private FinancialReports $reports) {}

    public function index(ReportFilterRequest $request): Response
    {
        $filters = $request->filters();
        $key = $request->validated('reporte') ?? 'ingresos';

        return Inertia::render('reports/index', [
            'reports' => collect(FinancialReports::REPORTS)
                ->map(fn (array $report, string $key) => ['key' => $key, ...$report])
                ->values(),
            'report' => $key,
            'table' => $this->reports->build($key, $filters)->toArray(),
            'filters' => $filters->toArray(),
            'options' => ReportFilters::options(),
        ]);
    }

    public function export(ReportFilterRequest $request, string $format, ReportExporter $exporter, AuditLogger $audit): FileResponse
    {
        $filters = $request->filters();
        $key = $request->validated('reporte') ?? 'ingresos';
        $table = $this->reports->build($key, $filters, FinancialReports::EXPORT_LIMIT);

        // Sacar datos financieros del sistema queda registrado.
        $audit->record(
            $request->user(),
            'report_exported',
            "Reporte «{$table->title}» exportado a ".strtoupper($format),
            new: ['report' => $key, 'format' => $format, ...$filters->toArray()],
        );

        return $format === 'pdf'
            ? $exporter->pdf($table, $filters, $request->user())
            : $exporter->excel($table, $filters, $request->user());
    }
}
