<?php

namespace App\Http\Requests\Projects;

use App\Enums\Priority;
use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de los proyectos (query string).
 */
class ProjectIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'projects.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'cliente' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'responsable' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'estado' => ['nullable', Rule::enum(ProjectStatus::class)],
            'prioridad' => ['nullable', Rule::enum(Priority::class)],
            'ver' => ['nullable', Rule::in(['activos', 'atrasados', 'archivados'])],
        ];
    }

    /**
     * @return array{q: string|null, cliente: int|null, responsable: int|null, estado: string|null, prioridad: string|null, ver: string|null}
     */
    public function filters(): array
    {
        $id = fn (string $key) => $this->validated($key) !== null ? (int) $this->validated($key) : null;

        return [
            'q' => $this->validated('q'),
            'cliente' => $id('cliente'),
            'responsable' => $id('responsable'),
            'estado' => $this->validated('estado'),
            'prioridad' => $this->validated('prioridad'),
            'ver' => $this->validated('ver'),
        ];
    }
}
