<?php

namespace App\Http\Requests\Billing;

use App\Services\Billing\PaymentAttachmentService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Comprobante de un pago ya registrado.
 */
class AttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payment'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['file' => ['required', ...PaymentAttachmentService::rules()]];
    }

    public function attributes(): array
    {
        return ['file' => 'comprobante'];
    }

    public function messages(): array
    {
        return PaymentAttachmentService::messages('file');
    }
}
