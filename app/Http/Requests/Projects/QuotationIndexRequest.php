<?php

namespace App\Http\Requests\Projects;

use App\Enums\QuotationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de las cotizaciones (query string).
 */
class QuotationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'projects.quotations.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'cliente' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'estado' => ['nullable', Rule::enum(QuotationStatus::class)],
        ];
    }

    /**
     * @return array{q: string|null, cliente: int|null, estado: string|null}
     */
    public function filters(): array
    {
        $client = $this->validated('cliente');

        return [
            'q' => $this->validated('q'),
            'cliente' => $client !== null ? (int) $client : null,
            'estado' => $this->validated('estado'),
        ];
    }
}
