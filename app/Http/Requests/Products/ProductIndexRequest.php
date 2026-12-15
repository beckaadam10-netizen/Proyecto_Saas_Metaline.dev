<?php

namespace App\Http\Requests\Products;

use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado (query string): q, categoria, estado, disponibilidad, orden.
 */
class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public const SORTS = ['recientes', 'nombre', 'codigo'];

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'products.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'integer', Rule::exists('product_categories', 'id')],
            'estado' => ['nullable', Rule::enum(ProductStatus::class)],
            'disponibilidad' => ['nullable', Rule::enum(ProductAvailability::class)],
            'orden' => ['nullable', Rule::in(self::SORTS)],
        ];
    }

    /**
     * @return array{q: string|null, categoria: int|null, estado: string|null, disponibilidad: string|null, orden: string}
     */
    public function filters(): array
    {
        $category = $this->validated('categoria');

        return [
            'q' => $this->validated('q'),
            'categoria' => $category !== null ? (int) $category : null,
            'estado' => $this->validated('estado'),
            'disponibilidad' => $this->validated('disponibilidad'),
            'orden' => $this->validated('orden') ?? 'recientes',
        ];
    }
}
