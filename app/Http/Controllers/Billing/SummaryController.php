<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportFilterRequest;
use App\Services\Reports\FinancialSummary;
use App\Support\Reports\ReportFilters;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Panel financiero: la primera pantalla de Pagos y facturación.
 */
class SummaryController extends Controller
{
    public function __invoke(ReportFilterRequest $request, FinancialSummary $summary): Response
    {
        $filters = $request->filters();

        return Inertia::render('billing/summary', [
            'summary' => $summary->build($filters),
            'filters' => $filters->toArray(),
            'options' => ReportFilters::options(),
            'canReports' => $request->user()->can('reportes.ver'),
        ]);
    }
}
