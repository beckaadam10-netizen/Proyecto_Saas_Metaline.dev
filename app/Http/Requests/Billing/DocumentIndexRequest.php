<?php

namespace App\Http\Requests\Billing;

use App\Enums\DocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de los documentos (query string).
 */
class DocumentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'billing.documents.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'cliente' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'tipo' => ['nullable', Rule::enum(DocumentType::class)],
            'estado' => ['nullable', Rule::in(['vigentes', 'anulados'])],
        ];
    }

    /**
     * @return array{q: string|null, cliente: int|null, tipo: string|null, estado: string|null}
     */
    public function filters(): array
    {
        $client = $this->validated('cliente');

        return [
            'q' => $this->validated('q'),
            'cliente' => $client !== null ? (int) $client : null,
            'tipo' => $this->validated('tipo'),
            'estado' => $this->validated('estado'),
        ];
    }
}
