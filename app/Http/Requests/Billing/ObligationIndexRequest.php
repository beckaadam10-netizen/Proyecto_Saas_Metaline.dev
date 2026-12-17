<?php

namespace App\Http\Requests\Billing;

use App\Enums\ObligationStatus;
use App\Enums\ServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de las cuentas por cobrar (query string).
 */
class ObligationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'billing.obligations.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'cliente' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'estado' => ['nullable', Rule::enum(ObligationStatus::class)],
            'tipo' => ['nullable', Rule::enum(ServiceType::class)],
        ];
    }

    /**
     * @return array{q: string|null, cliente: int|null, estado: string|null, tipo: string|null}
     */
    public function filters(): array
    {
        $client = $this->validated('cliente');

        return [
            'q' => $this->validated('q'),
            'cliente' => $client !== null ? (int) $client : null,
            'estado' => $this->validated('estado'),
            'tipo' => $this->validated('tipo'),
        ];
    }
}
