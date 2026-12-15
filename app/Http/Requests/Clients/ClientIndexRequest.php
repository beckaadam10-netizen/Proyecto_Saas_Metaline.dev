<?php

namespace App\Http\Requests\Clients;

use App\Enums\ClientStatus;
use App\Enums\ClientType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado (query string): q, tipo, estado, orden.
 */
class ClientIndexRequest extends FormRequest
{
    public const SORTS = ['recientes', 'nombre', 'codigo'];

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'clients.index';

    public function authorize(): bool
    {
        return true; // La ruta ya exige can:viewAny,App\Models\Client.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::enum(ClientType::class)],
            'estado' => ['nullable', Rule::enum(ClientStatus::class)],
            'orden' => ['nullable', Rule::in(self::SORTS)],
        ];
    }

    /**
     * @return array{q: string|null, tipo: string|null, estado: string|null, orden: string}
     */
    public function filters(): array
    {
        return [
            'q' => $this->validated('q'),
            'tipo' => $this->validated('tipo'),
            'estado' => $this->validated('estado'),
            'orden' => $this->validated('orden') ?? 'recientes',
        ];
    }
}
