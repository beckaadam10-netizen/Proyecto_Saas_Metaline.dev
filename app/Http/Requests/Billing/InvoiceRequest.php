<?php

namespace App\Http\Requests\Billing;

use App\Enums\Currency;
use App\Models\BillingDocument;
use App\Services\AttachmentStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro de una factura ya emitida fuera del sistema.
 */
class InvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', BillingDocument::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $optional = ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.ObligationRequest::MAX_AMOUNT];

        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'obligation_id' => ['nullable', 'integer', Rule::exists('financial_obligations', 'id')],
            'payment_id' => ['nullable', 'integer', Rule::exists('payments', 'id')],
            'fiscal_series' => ['nullable', 'string', 'max:20'],
            'fiscal_number' => ['required', 'string', 'max:40'],
            'concept' => ['required', 'string', 'max:150'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'subtotal' => ObligationRequest::amount(),
            'discount' => $optional,
            'tax' => $optional,
            'issued_on' => ['required', 'date', 'before_or_equal:today'],
            'due_on' => ['nullable', 'date', 'after_or_equal:issued_on'],
            'notes' => ['nullable', 'string', 'max:500'],
            'file' => ['nullable', ...AttachmentStorage::rules('pdf')],
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'cliente', 'fiscal_series' => 'serie', 'fiscal_number' => 'número de factura', 'concept' => 'concepto',
            'currency' => 'moneda', 'subtotal' => 'subtotal', 'discount' => 'descuento', 'tax' => 'impuestos',
            'issued_on' => 'fecha de emisión', 'due_on' => 'fecha de vencimiento', 'notes' => 'observaciones', 'file' => 'archivo',
        ];
    }

    public function messages(): array
    {
        return [
            ...AttachmentStorage::messages('file', 'PDF'),
            'due_on.after_or_equal' => 'El vencimiento no puede ser anterior a la emisión.',
        ];
    }
}
