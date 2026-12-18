<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\Currency;
use App\Enums\ProviderStatus;
use App\Enums\ServerMode;
use App\Enums\ServerType;
use App\Enums\StorageType;
use App\Models\Server;
use App\Rules\WithoutSecrets;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $server = $this->route('server');

        return $server instanceof Server
            ? $this->user()->can('update', $server)
            : $this->user()->can('create', Server::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);

        // Un servidor compartido no es de ningún cliente.
        if ($this->input('mode') === ServerMode::Shared->value) {
            $this->merge(['client_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $server = $this->route('server');
        $text = fn (int $max) => ['nullable', 'string', "max:{$max}", new WithoutSecrets];

        $rules = [
            'name' => ['required', 'string', 'max:80', 'regex:/^[\pL\pN ._-]+$/u', function (string $attribute, mixed $value, Closure $fail) use ($server) {
                $taken = Server::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                    ->when($server, fn ($query, Server $server) => $query->whereKeyNot($server->id))
                    ->exists();

                if ($taken) {
                    $fail('Ya hay un servidor con ese nombre.');
                }
            }],
            // Un proveedor inactivo no se elige para servidores nuevos.
            'provider_id' => ['nullable', 'integer', Rule::exists('infrastructure_providers', 'id')->where(fn ($query) => $query
                ->where(fn ($inner) => $inner
                    ->where('status', ProviderStatus::Active->value)
                    ->when($server?->provider_id, fn ($inner, int $current) => $inner->orWhere('id', $current))))],
            'type' => ['required', Rule::enum(ServerType::class)],
            'mode' => ['required', Rule::enum(ServerMode::class)],
            'client_id' => ['nullable', 'required_if:mode,'.ServerMode::Exclusive->value, 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'operating_system' => $text(80),
            'public_ip' => ['nullable', 'ip', Rule::unique('servers', 'public_ip')->ignore($server)],
            'region' => $text(60),
            'location' => $text(120),
            'cpu_cores' => ['nullable', 'integer', 'min:1', 'max:1024'],
            'ram_gb' => ['nullable', 'numeric', 'min:0.25', 'max:65536', 'decimal:0,2'],
            'storage_gb' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'storage_type' => ['nullable', Rule::enum(StorageType::class)],
            'contracted_on' => ['nullable', 'date', 'before_or_equal:today'],
            'renews_on' => ['nullable', 'date', 'after_or_equal:contracted_on'],
            'secret_reference' => $text(150),
            'notes' => $text(3000),
        ];

        // Solo quien ve los costos puede registrarlos.
        if ($this->user()->can('viewCosts', Server::class)) {
            $rules['monthly_cost'] = ['nullable', 'numeric', 'min:0', 'max:9999999999', 'decimal:0,2'];
            $rules['currency'] = ['nullable', 'required_with:monthly_cost', Rule::enum(Currency::class)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Usa letras, números, espacios, puntos, guiones o guiones bajos.',
            'provider_id.exists' => 'Elige un proveedor activo.',
            'client_id.required_if' => 'Un servidor exclusivo debe tener su cliente.',
            'public_ip.unique' => 'Otro servidor ya tiene esa IP.',
            'renews_on.after_or_equal' => 'La renovación no puede ser anterior a la contratación.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'provider_id' => 'proveedor', 'type' => 'tipo', 'mode' => 'modalidad', 'client_id' => 'cliente',
            'operating_system' => 'sistema operativo', 'public_ip' => 'IP pública', 'region' => 'región', 'location' => 'ubicación',
            'cpu_cores' => 'CPU', 'ram_gb' => 'RAM', 'storage_gb' => 'almacenamiento', 'storage_type' => 'tipo de almacenamiento',
            'contracted_on' => 'fecha de contratación', 'renews_on' => 'fecha de renovación', 'monthly_cost' => 'costo mensual',
            'currency' => 'moneda', 'secret_reference' => 'referencia de acceso', 'notes' => 'observaciones',
        ];
    }
}
