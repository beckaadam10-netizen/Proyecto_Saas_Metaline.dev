<?php

namespace App\Http\Requests\Projects;

use App\Enums\Currency;
use App\Enums\SystemType;
use App\Http\Requests\Billing\ObligationRequest;
use App\Models\ProjectQuotation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Borrador de una cotización. El cliente y el proyecto solo se eligen al
 * crearla; los totales los calcula QuotationService.
 */
class QuotationRequest extends FormRequest
{
    public const MAX_ITEMS = 100;

    public function authorize(): bool
    {
        return $this->route('quotation')
            ? $this->user()->can('update', $this->route('quotation'))
            : $this->user()->can('create', ProjectQuotation::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $money = ['numeric', 'decimal:0,2', 'min:0', 'max:'.ObligationRequest::MAX_AMOUNT];

        return [
            ...($this->route('quotation') ? [] : [
                'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
                'project_id' => ['nullable', 'integer', Rule::exists('custom_projects', 'id')->whereNull('deleted_at')],
            ]),
            'project_name' => ['required', 'string', 'max:150'],
            'system_type' => ['required', Rule::enum(SystemType::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'discount' => ['nullable', ...$money],
            'tax_rate' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.module' => ['nullable', 'string', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.quantity' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999'],
            'items.*.unit_price' => ['required', ...$money],
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'cliente', 'project_id' => 'proyecto', 'project_name' => 'nombre del proyecto', 'system_type' => 'tipo de sistema',
            'description' => 'descripción', 'currency' => 'moneda', 'valid_until' => 'validez', 'discount' => 'descuento', 'tax_rate' => 'impuestos',
            'terms' => 'condiciones', 'notes' => 'observaciones', 'items' => 'renglones', 'items.*.module' => 'módulo',
            'items.*.description' => 'descripción', 'items.*.quantity' => 'cantidad', 'items.*.unit_price' => 'precio',
        ];
    }

    public function messages(): array
    {
        return ['valid_until.after_or_equal' => 'La validez no puede terminar antes de hoy.'];
    }
}
