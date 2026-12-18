<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\DomainKind;
use App\Enums\ProviderStatus;
use App\Models\Domain;
use App\Models\Installation;
use App\Rules\WithoutSecrets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos de un dominio o subdominio. Al editar no cambian el nombre ni de
 * qué dominio cuelga: eso sería otro registro.
 */
class DomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        $domain = $this->domain();

        return $domain
            ? $this->user()->can('update', $domain)
            : $this->user()->can('create', Domain::class);
    }

    private function domain(): ?Domain
    {
        $domain = $this->route('domain');

        return $domain instanceof Domain ? $domain : null;
    }

    protected function prepareForValidation(): void
    {
        $domain = $this->domain();

        $this->merge([
            'name' => $domain->name ?? mb_strtolower(rtrim(trim((string) $this->input('name')), '.')),
            'kind' => $domain?->kind->value ?? $this->input('kind'),
            'parent_id' => $domain ? $domain->parent_id : $this->input('parent_id'),
            'auto_renew' => $this->boolean('auto_renew'),
        ]);

        // El registro y el vencimiento son del dominio, no de sus subdominios.
        if ($this->input('kind') === DomainKind::Subdomain->value) {
            $this->merge(['registrar_id' => null, 'registered_on' => null, 'expires_on' => null, 'auto_renew' => false]);
        } else {
            $this->merge(['parent_id' => null]);
        }

        // Una instalación ya dice de qué cliente es.
        if ($this->filled('installation_id') && ! $this->filled('client_id') && ctype_digit((string) $this->input('installation_id'))) {
            $this->merge(['client_id' => Installation::query()->whereKey($this->input('installation_id'))->value('client_id')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $domain = $this->domain();

        return [
            'name' => ['required', 'string', 'max:253', 'regex:/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', Rule::unique('domains', 'name')->ignore($domain)],
            'kind' => ['required', Rule::enum(DomainKind::class)],
            'parent_id' => ['nullable', 'required_if:kind,'.DomainKind::Subdomain->value, 'integer', Rule::exists('domains', 'id')->where('kind', DomainKind::Domain->value)],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'installation_id' => ['nullable', 'integer', Rule::exists('installations', 'id')],
            'server_id' => ['nullable', 'integer', Rule::exists('servers', 'id')],
            // Un proveedor inactivo no se elige, salvo que ya fuera el suyo.
            'registrar_id' => ['nullable', 'integer', Rule::exists('infrastructure_providers', 'id')->where(fn ($query) => $query
                ->where(fn ($inner) => $inner
                    ->where('status', ProviderStatus::Active->value)
                    ->when($domain?->registrar_id, fn ($inner, int $current) => $inner->orWhere('id', $current))))],
            'registered_on' => ['nullable', 'date', 'before_or_equal:today'],
            'expires_on' => ['nullable', 'date', Rule::when($this->filled('registered_on'), 'after:registered_on')],
            'auto_renew' => ['boolean'],
            'ssl_issuer' => ['nullable', 'string', 'max:80', new WithoutSecrets],
            'ssl_expires_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000', new WithoutSecrets],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->filled('parent_id') && ! str_ends_with((string) $this->input('name'), '.'.Domain::query()->whereKey($this->input('parent_id'))->value('name'))) {
                $validator->errors()->add('name', 'El subdominio debe terminar con el nombre de su dominio.');
            }

            if ($this->filled('installation_id') && Installation::query()->whereKey($this->input('installation_id'))->value('client_id') !== (int) $this->input('client_id')) {
                $validator->errors()->add('installation_id', 'La instalación es de otro cliente.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Escribe solo el dominio, por ejemplo metaline.dev, sin https:// ni rutas.',
            'name.unique' => 'Ese dominio ya está registrado.',
            'parent_id.required_if' => 'Elige de qué dominio cuelga.',
            'registrar_id.exists' => 'Elige un proveedor activo.',
            'expires_on.after' => 'El vencimiento debe ser posterior al registro.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'dominio', 'kind' => 'tipo', 'parent_id' => 'dominio principal', 'client_id' => 'cliente',
            'installation_id' => 'instalación', 'server_id' => 'servidor', 'registrar_id' => 'registrador',
            'registered_on' => 'fecha de registro', 'expires_on' => 'vencimiento', 'ssl_issuer' => 'emisor del certificado',
            'ssl_expires_on' => 'vencimiento del certificado', 'notes' => 'observaciones',
        ];
    }
}
