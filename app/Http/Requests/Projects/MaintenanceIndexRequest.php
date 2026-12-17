<?php

namespace App\Http\Requests\Projects;

use App\Enums\MaintenanceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de los contratos de mantenimiento (query string).
 */
class MaintenanceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'projects.maintenance.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(MaintenanceStatus::class)],
            'vencen' => ['nullable', Rule::in(['pronto'])],
        ];
    }

    /**
     * @return array{q: string|null, estado: string|null, vencen: string|null}
     */
    public function filters(): array
    {
        return ['q' => $this->validated('q'), 'estado' => $this->validated('estado'), 'vencen' => $this->validated('vencen')];
    }
}
