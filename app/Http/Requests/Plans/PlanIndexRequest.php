<?php

namespace App\Http\Requests\Plans;

use App\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado (query string): q, producto, estado, publicacion.
 */
class PlanIndexRequest extends FormRequest
{
    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'plans.index';

    public function authorize(): bool
    {
        return true; // La ruta ya exige can:viewAny,App\Models\Plan.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'producto' => ['nullable', 'integer', Rule::exists('saas_products', 'id')->whereNull('deleted_at')],
            'estado' => ['nullable', Rule::enum(PlanStatus::class)],
            'publicacion' => ['nullable', Rule::in(['publicado', 'oculto'])],
        ];
    }

    /**
     * @return array{q: string|null, producto: int|null, estado: string|null, publicacion: string|null}
     */
    public function filters(): array
    {
        $product = $this->validated('producto');

        return [
            'q' => $this->validated('q'),
            'producto' => $product !== null ? (int) $product : null,
            'estado' => $this->validated('estado'),
            'publicacion' => $this->validated('publicacion'),
        ];
    }
}
