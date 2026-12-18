<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\Currency;
use App\Enums\ProviderType;
use App\Models\InfrastructureProvider;
use App\Rules\WithoutSecrets;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $provider = $this->route('provider');

        return $provider instanceof InfrastructureProvider
            ? $this->user()->can('update', $provider)
            : $this->user()->can('create', InfrastructureProvider::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $text = fn (int $max) => ['nullable', 'string', "max:{$max}", new WithoutSecrets];

        return [
            'name' => ['required', 'string', 'max:80', function (string $attribute, mixed $value, Closure $fail) {
                // Sin distinguir mayúsculas, sea cual sea la base de datos.
                $taken = InfrastructureProvider::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $value)])
                    ->when($this->route('provider'), fn ($query, InfrastructureProvider $provider) => $query->whereKeyNot($provider->id))
                    ->exists();

                if ($taken) {
                    $fail('Ya hay un proveedor con ese nombre.');
                }
            }],
            'type' => ['required', Rule::enum(ProviderType::class)],
            'website' => ['nullable', 'url:https,http', 'max:190'],
            'contact_name' => $text(120),
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\s.-]+$/'],
            'account_reference' => $text(120),
            'services' => $text(2000),
            'currency' => ['required', Rule::enum(Currency::class)],
            'notes' => $text(3000),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_phone.regex' => 'Escribe solo números y los signos + ( ) -.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'type' => 'tipo', 'website' => 'página web', 'contact_name' => 'contacto',
            'contact_email' => 'correo', 'contact_phone' => 'teléfono', 'account_reference' => 'referencia de la cuenta',
            'services' => 'servicios contratados', 'currency' => 'moneda', 'notes' => 'observaciones',
        ];
    }
}
