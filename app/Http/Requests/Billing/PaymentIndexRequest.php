<?php

namespace App\Http\Requests\Billing;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de los pagos (query string).
 */
class PaymentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'billing.payments.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'cliente' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'estado' => ['nullable', Rule::enum(PaymentStatus::class)],
            'metodo' => ['nullable', 'integer', Rule::exists('payment_methods', 'id')],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }

    /**
     * @return array{q: string|null, cliente: int|null, estado: string|null, metodo: int|null, desde: string|null, hasta: string|null}
     */
    public function filters(): array
    {
        $id = fn (string $key) => $this->validated($key) !== null ? (int) $this->validated($key) : null;

        return [
            'q' => $this->validated('q'),
            'cliente' => $id('cliente'),
            'estado' => $this->validated('estado'),
            'metodo' => $id('metodo'),
            'desde' => $this->validated('desde'),
            'hasta' => $this->validated('hasta'),
        ];
    }
}
