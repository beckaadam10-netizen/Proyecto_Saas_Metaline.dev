<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\CostCategory;
use App\Enums\CostCycle;
use App\Enums\Currency;
use App\Models\InfrastructureCost;
use App\Models\Installation;
use App\Models\Server;
use App\Rules\WithoutSecrets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CostRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cost = $this->route('cost');

        return $cost instanceof InfrastructureCost
            ? $this->user()->can('update', $cost)
            : $this->user()->can('create', InfrastructureCost::class);
    }

    protected function prepareForValidation(): void
    {
        // Lo que ya dicen la instalación y el servidor no se pregunta dos veces.
        if (ctype_digit((string) $this->input('installation_id'))) {
            $this->merge(['product_id' => Installation::query()->whereKey($this->input('installation_id'))->value('product_id')]);
        }

        if (! $this->filled('provider_id') && ctype_digit((string) $this->input('server_id'))) {
            $this->merge(['provider_id' => Server::query()->whereKey($this->input('server_id'))->value('provider_id')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', new WithoutSecrets],
            'category' => ['required', Rule::enum(CostCategory::class)],
            'provider_id' => ['nullable', 'integer', Rule::exists('infrastructure_providers', 'id')],
            'server_id' => ['nullable', 'integer', Rule::exists('servers', 'id')],
            'installation_id' => ['nullable', 'integer', Rule::exists('installations', 'id')],
            'product_id' => ['nullable', 'integer', Rule::exists('saas_products', 'id')],
            'cycle' => ['required', Rule::enum(CostCycle::class)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999', 'decimal:0,2'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'next_due_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000', new WithoutSecrets],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'category' => 'servicio', 'provider_id' => 'proveedor', 'server_id' => 'servidor',
            'installation_id' => 'instalación', 'product_id' => 'producto', 'cycle' => 'frecuencia', 'amount' => 'importe',
            'currency' => 'moneda', 'next_due_on' => 'próximo vencimiento', 'notes' => 'observaciones',
        ];
    }
}
