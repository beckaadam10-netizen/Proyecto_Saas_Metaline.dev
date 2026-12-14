<?php

namespace App\Http\Requests;

use App\Services\Dashboard\DashboardPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Filtros del dashboard (query string):
 *  - periodo: 7d | 30d | 90d | 12m | personalizado
 *  - desde / hasta (Y-m-d): obligatorios con "personalizado", sin fechas
 *    futuras y con un rango máximo de 2 años.
 */
class DashboardFilterRequest extends FormRequest
{
    public const MAX_RANGE_DAYS = 731;

    /**
     * Ante filtros inválidos se vuelve al dashboard sin filtros (evita
     * redirecciones en bucle hacia la misma URL inválida).
     */
    protected $redirectRoute = 'dashboard';

    public function authorize(): bool
    {
        return true; // La ruta ya exige can:panel.ver.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'periodo' => ['nullable', Rule::in([...DashboardPeriod::PRESETS, DashboardPeriod::CUSTOM])],
            'desde' => ['nullable', 'required_if:periodo,'.DashboardPeriod::CUSTOM, 'date_format:Y-m-d', 'before_or_equal:today'],
            'hasta' => ['nullable', 'required_if:periodo,'.DashboardPeriod::CUSTOM, 'date_format:Y-m-d', 'after_or_equal:desde', 'before_or_equal:today'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->input('periodo') !== DashboardPeriod::CUSTOM) {
                    return;
                }

                $from = CarbonImmutable::createFromFormat('Y-m-d', $this->input('desde'));
                $to = CarbonImmutable::createFromFormat('Y-m-d', $this->input('hasta'));

                if ($from->diffInDays($to) > self::MAX_RANGE_DAYS) {
                    $validator->errors()->add('hasta', __('El rango de fechas no puede superar 2 años.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'periodo' => 'período',
            'desde' => 'fecha inicial',
            'hasta' => 'fecha final',
        ];
    }

    public function period(): DashboardPeriod
    {
        if ($this->input('periodo') === DashboardPeriod::CUSTOM) {
            return DashboardPeriod::custom(
                CarbonImmutable::createFromFormat('Y-m-d', $this->input('desde')),
                CarbonImmutable::createFromFormat('Y-m-d', $this->input('hasta')),
            );
        }

        return DashboardPeriod::preset($this->input('periodo') ?? DashboardPeriod::DEFAULT_PRESET);
    }
}
