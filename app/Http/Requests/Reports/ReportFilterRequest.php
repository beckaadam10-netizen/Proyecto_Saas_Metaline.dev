<?php

namespace App\Http\Requests\Reports;

use App\Enums\Currency;
use App\Enums\ServiceType;
use App\Services\Reports\FinancialReports;
use App\Support\Reports\ReportFilters;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Filtros del panel financiero y de los reportes (query string). Ante
 * filtros inválidos se vuelve a la misma pantalla sin filtros.
 */
class ReportFilterRequest extends FormRequest
{
    /** Hasta 5 años: lo suficiente para comparar y sin consultas enormes. */
    private const MAX_DAYS = 1830;

    public function authorize(): bool
    {
        return true;
    }

    protected function getRedirectUrl(): string
    {
        return url()->current();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'moneda' => ['nullable', Rule::enum(Currency::class)],
            'cliente' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'tipo' => ['nullable', Rule::enum(ServiceType::class)],
            'producto' => ['nullable', 'integer', Rule::exists('saas_products', 'id')],
            'agrupar' => ['nullable', Rule::in(ReportFilters::GROUPINGS)],
            'reporte' => ['nullable', Rule::in(array_keys(FinancialReports::REPORTS))],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->hasAny(['desde', 'hasta'])) {
                return;
            }

            [$from, $to] = [$this->date('desde'), $this->date('hasta')];

            if ($from && $to && $from->greaterThan($to)) {
                $validator->errors()->add('desde', 'La fecha inicial es posterior a la final.');
            } elseif ($from && $to && $from->diffInDays($to) > self::MAX_DAYS) {
                $validator->errors()->add('desde', 'El período puede ser de hasta 5 años.');
            }
        }];
    }

    public function filters(): ReportFilters
    {
        $defaults = ReportFilters::defaults();
        $from = $this->validated('desde');
        $to = $this->validated('hasta');

        return new ReportFilters(
            $from ? CarbonImmutable::parse($from) : ($to ? CarbonImmutable::parse($to)->startOfYear() : $defaults->from),
            $to ? CarbonImmutable::parse($to) : max($defaults->to, $from ? CarbonImmutable::parse($from) : $defaults->to),
            Currency::tryFrom((string) $this->validated('moneda')) ?? $defaults->currency,
            $this->validated('cliente') ? (int) $this->validated('cliente') : null,
            ServiceType::tryFrom((string) $this->validated('tipo')),
            $this->validated('producto') ? (int) $this->validated('producto') : null,
            $this->validated('agrupar') ?? 'mes',
        );
    }
}
