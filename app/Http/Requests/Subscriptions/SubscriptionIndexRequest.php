<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\SubscriptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado (query string).
 */
class SubscriptionIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Ante filtros inválidos se vuelve al listado sin filtros. */
    protected $redirectRoute = 'subscriptions.index';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'cliente' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'producto' => ['nullable', 'integer', Rule::exists('saas_products', 'id')],
            'plan' => ['nullable', 'integer', Rule::exists('plans', 'id')],
            'estado' => ['nullable', Rule::enum(SubscriptionStatus::class)],
            // proximas: vencen pronto. atencion: en gracia o vencidas. pagadas: falta registrar el período.
            'vencimiento' => ['nullable', Rule::in(['proximas', 'atencion', 'pagadas'])],
        ];
    }

    /**
     * @return array{q: string|null, cliente: int|null, producto: int|null, plan: int|null, estado: string|null, vencimiento: string|null}
     */
    public function filters(): array
    {
        $id = fn (string $key) => $this->validated($key) !== null ? (int) $this->validated($key) : null;

        return [
            'q' => $this->validated('q'),
            'cliente' => $id('cliente'),
            'producto' => $id('producto'),
            'plan' => $id('plan'),
            'estado' => $this->validated('estado'),
            'vencimiento' => $this->validated('vencimiento'),
        ];
    }
}
