<?php

namespace App\Http\Requests\Billing;

use App\Enums\Currency;
use App\Enums\ServiceType;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\Billing\PaymentAttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro y corrección de un pago pendiente, con su distribución.
 */
class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('payment')
            ? $this->user()->can('update', $this->route('payment'))
            : $this->user()->can('create', Payment::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Payment|null $payment */
        $payment = $this->route('payment');
        $method = is_scalar($this->input('payment_method_id')) ? PaymentMethod::find($this->input('payment_method_id')) : null;

        return [
            ...($payment ? [] : [
                'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
                'submission_id' => ['required', 'uuid'],
                'file' => ['nullable', ...PaymentAttachmentService::rules()],
            ]),
            'payment_method_id' => [
                'required', 'integer',
                // Los activos, o el que el pago ya tenía.
                Rule::exists('payment_methods', 'id')->where(fn ($query) => $query
                    ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $payment?->payment_method_id))),
            ],
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'concept' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'amount' => ObligationRequest::amount(),
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => [$method?->requires_reference ? 'required' : 'nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...self::allocationRules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function allocationRules(): array
    {
        return [
            'allocations' => ['nullable', 'array', 'max:100'],
            'allocations.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:'.ObligationRequest::MAX_AMOUNT],
        ];
    }

    /**
     * @return array<int, string|null>
     */
    public function allocations(): array
    {
        return $this->validated('allocations') ?? [];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'cliente',
            'payment_method_id' => 'método de pago',
            'service_type' => 'tipo de servicio',
            'concept' => 'concepto',
            'description' => 'descripción',
            'currency' => 'moneda',
            'amount' => 'monto',
            'paid_on' => 'fecha de pago',
            'reference' => 'referencia',
            'notes' => 'observaciones',
            'allocations.*' => 'importe aplicado',
            'file' => 'comprobante',
        ];
    }

    public function messages(): array
    {
        return [
            ...PaymentAttachmentService::messages('file'),
            'reference.required' => 'Este método exige el número de operación o referencia.',
            'payment_method_id.exists' => 'Selecciona un método de pago activo.',
        ];
    }
}
