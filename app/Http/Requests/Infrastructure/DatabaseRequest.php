<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\DatabaseEngine;
use App\Enums\DatabaseStatus;
use App\Enums\ServerMode;
use App\Models\DatabaseInstance;
use App\Models\Installation;
use App\Models\Server;
use App\Rules\WithoutSecrets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Datos de una base del inventario. No hay campos de usuario, contraseña
 * ni conexión: solo la referencia al gestor de secretos.
 */
class DatabaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $database = $this->database();

        return $database
            ? $this->user()->can('update', $database)
            : $this->user()->can('create', DatabaseInstance::class);
    }

    private function database(): ?DatabaseInstance
    {
        $database = $this->route('database');

        return $database instanceof DatabaseInstance ? $database : null;
    }

    protected function prepareForValidation(): void
    {
        // Una instalación ya dice de qué cliente es y en qué servidor está.
        if ($this->filled('installation_id') && ctype_digit((string) $this->input('installation_id'))) {
            $installation = Installation::query()->find($this->input('installation_id'));

            $this->merge([
                'client_id' => $this->input('client_id') ?: $installation?->client_id,
                'server_id' => $this->input('server_id') ?: $installation?->server_id,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_$-]+$/'],
            'engine' => ['required', Rule::enum(DatabaseEngine::class)],
            'version' => ['nullable', 'string', 'max:30', 'regex:/^[\pL\pN ._+-]+$/u'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')],
            'installation_id' => ['nullable', 'integer', Rule::exists('installations', 'id')],
            'server_id' => ['nullable', 'integer', Rule::exists('servers', 'id')],
            'created_on' => ['nullable', 'date', 'before_or_equal:today'],
            'secret_reference' => ['nullable', 'string', 'max:150', new WithoutSecrets],
            'notes' => ['nullable', 'string', 'max:3000', new WithoutSecrets],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $database = $this->database();
            $clientId = $this->filled('client_id') ? (int) $this->input('client_id') : null;

            if ($this->filled('installation_id') && Installation::query()->whereKey($this->input('installation_id'))->value('client_id') !== $clientId) {
                $validator->errors()->add('installation_id', 'La instalación es de otro cliente.');
            }

            if (! $this->filled('server_id')) {
                return;
            }

            $server = Server::query()->find($this->input('server_id'));

            if ($server->id !== $database?->server_id && ! $server->status->isUsable()) {
                $validator->errors()->add('server_id', "El servidor está {$server->status->label()}: elige uno activo o en mantenimiento.");
            } elseif ($server->mode === ServerMode::Exclusive && $server->client_id !== $clientId) {
                $validator->errors()->add('server_id', 'Ese servidor es exclusivo de otro cliente.');
            }

            if ($database?->status !== DatabaseStatus::Retired && DatabaseInstance::nameTaken((string) $this->input('name'), $server->id, $database?->id)) {
                $validator->errors()->add('name', 'Ese servidor ya tiene una base de datos con ese nombre.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Usa letras, números, guiones o guiones bajos.',
            'version.regex' => 'Escribe solo la versión, por ejemplo 10.11.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'engine' => 'motor', 'version' => 'versión', 'client_id' => 'cliente',
            'installation_id' => 'instalación', 'server_id' => 'servidor', 'created_on' => 'fecha de creación',
            'secret_reference' => 'referencia de acceso', 'notes' => 'observaciones',
        ];
    }
}
