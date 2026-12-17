<?php

namespace App\Http\Requests\Projects;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de los tickets (query string).
 */
class TicketIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'projects.tickets.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(TicketStatus::class)],
            'prioridad' => ['nullable', Rule::enum(Priority::class)],
            'responsable' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ];
    }

    /**
     * @return array{q: string|null, estado: string|null, prioridad: string|null, responsable: int|null}
     */
    public function filters(): array
    {
        $responsible = $this->validated('responsable');

        return [
            'q' => $this->validated('q'),
            'estado' => $this->validated('estado'),
            'prioridad' => $this->validated('prioridad'),
            'responsable' => $responsible !== null ? (int) $responsible : null,
        ];
    }
}
