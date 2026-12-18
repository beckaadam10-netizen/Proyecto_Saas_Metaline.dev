<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\DeploymentEnvironment;
use App\Enums\InstallationKind;
use App\Enums\InstallationStatus;
use App\Enums\ServerMode;
use App\Models\CustomProject;
use App\Models\Installation;
use App\Models\Server;
use App\Models\Subscription;
use App\Rules\WithoutSecrets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos de una instalación. Al editar no cambian ni el cliente ni lo
 * instalado: eso sería otra instalación.
 */
class InstallationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $installation = $this->installation();

        return $installation
            ? $this->user()->can('update', $installation)
            : $this->user()->can('create', Installation::class);
    }

    private function installation(): ?Installation
    {
        $installation = $this->route('installation');

        return $installation instanceof Installation ? $installation : null;
    }

    protected function prepareForValidation(): void
    {
        $installation = $this->installation();

        if ($installation) {
            $this->merge([
                'client_id' => $installation->client_id,
                'kind' => $installation->kind->value,
                'product_id' => $installation->product_id,
                'project_id' => $installation->project_id,
            ]);
        }

        $this->merge(['domain' => $this->filled('domain') ? mb_strtolower(trim((string) $this->input('domain'))) : null]);

        // Cada tipo usa solo sus campos.
        if ($this->input('kind') === InstallationKind::Saas->value) {
            $this->merge(['project_id' => null]);
        } elseif ($this->input('kind') === InstallationKind::Custom->value) {
            $this->merge(['product_id' => null, 'subscription_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $installation = $this->installation();
        $saas = InstallationKind::Saas->value;
        $custom = InstallationKind::Custom->value;
        $text = fn (int $max) => ['nullable', 'string', "max:{$max}", new WithoutSecrets];

        $rules = [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'kind' => ['required', Rule::enum(InstallationKind::class)],
            'product_id' => ['nullable', "required_if:kind,{$saas}", 'integer', Rule::exists('saas_products', 'id')],
            'subscription_id' => ['nullable', 'integer', Rule::exists('subscriptions', 'id')],
            'project_id' => ['nullable', "required_if:kind,{$custom}", 'integer', Rule::exists('custom_projects', 'id')->whereNull('deleted_at')],
            'server_id' => ['nullable', 'integer', Rule::exists('servers', 'id')],
            'environment' => ['required', Rule::enum(DeploymentEnvironment::class)],
            'domain' => [
                'nullable', 'string', 'max:253', 'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)+(:\d{1,5})?$/',
                Rule::unique('installations', 'domain')->ignore($installation)->whereNot('status', InstallationStatus::Retired->value),
            ],
            'database_name' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_$-]+$/'],
            'notes' => $text(3000),
        ];

        if ($installation === null) {
            $rules['status'] = ['required', Rule::in(array_map(fn (InstallationStatus $status) => $status->value, InstallationStatus::initial()))];
            $rules['version'] = ['nullable', 'string', 'max:30', 'regex:/^[\pL\pN._+-]+$/u'];
            $rules['installed_on'] = ['nullable', 'required_with:version', 'date', 'before_or_equal:today'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $installation = $this->installation();
            $clientId = (int) $this->input('client_id');

            if ($this->filled('project_id') && ! CustomProject::query()->whereKey($this->input('project_id'))->where('client_id', $clientId)->exists()) {
                $validator->errors()->add('project_id', 'El proyecto es de otro cliente.');
            }

            if ($this->filled('subscription_id')) {
                $subscription = Subscription::query()->find($this->input('subscription_id'));

                if ($subscription->client_id !== $clientId || $subscription->product_id !== (int) $this->input('product_id')) {
                    $validator->errors()->add('subscription_id', 'La suscripción debe ser del mismo cliente y producto.');
                }
            }

            if ($this->filled('server_id')) {
                $server = Server::query()->find($this->input('server_id'));
                $changed = (int) $this->input('server_id') !== $installation?->server_id;

                if ($changed && ! $server->status->isUsable()) {
                    $validator->errors()->add('server_id', "El servidor está {$server->status->label()}: elige uno activo o en mantenimiento.");
                } elseif ($server->mode === ServerMode::Exclusive && $server->client_id !== $clientId) {
                    $validator->errors()->add('server_id', 'Ese servidor es exclusivo de otro cliente.');
                } elseif ($this->filled('database_name') && Installation::query()
                    ->holdingResources()
                    ->where('server_id', $server->id)
                    ->whereRaw('LOWER(database_name) = ?', [mb_strtolower((string) $this->input('database_name'))])
                    ->when($installation, fn ($query, Installation $current) => $query->whereKeyNot($current->id))
                    ->exists()) {
                    // Cada instalación tiene su propia base: nunca se comparte.
                    $validator->errors()->add('database_name', 'Otra instalación de ese servidor ya usa esa base de datos.');
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required_if' => 'Elige el producto instalado.',
            'project_id.required_if' => 'Elige el proyecto instalado.',
            'domain.regex' => 'Escribe solo el dominio, por ejemplo vidal.metaline.dev, sin https:// ni rutas.',
            'domain.unique' => 'Otra instalación ya usa ese dominio.',
            'database_name.regex' => 'Usa letras, números, guiones o guiones bajos.',
            'version.regex' => 'Escribe la versión sin espacios, por ejemplo 1.4.2.',
            'installed_on.required_with' => 'Indica cuándo se instaló esa versión.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'cliente', 'kind' => 'tipo', 'product_id' => 'producto', 'subscription_id' => 'suscripción',
            'project_id' => 'proyecto', 'server_id' => 'servidor', 'environment' => 'ambiente', 'domain' => 'dominio',
            'database_name' => 'base de datos', 'status' => 'estado', 'version' => 'versión', 'installed_on' => 'fecha de instalación',
            'notes' => 'observaciones',
        ];
    }
}
