<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\BackupStorage;
use App\Enums\BackupType;
use App\Models\DatabaseInstance;
use App\Models\Installation;
use App\Rules\WithoutSecrets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lo común a un respaldo y a una política: qué se copia, cómo y dónde. Se
 * elige un solo destino y de él salen su instalación y su servidor.
 */
abstract class BackupTargetRequest extends FormRequest
{
    private const TABLES = ['base' => 'database_instances', 'instalacion' => 'installations', 'servidor' => 'servers'];

    /**
     * @return array<string, mixed>
     */
    protected function commonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', new WithoutSecrets],
            'type' => ['required', Rule::enum(BackupType::class), function (string $attribute, mixed $value, \Closure $fail) {
                if ($this->input('target_kind') === 'base' && $value === BackupType::Files->value) {
                    $fail('Una base de datos no se respalda como archivos.');
                }
            }],
            'target_kind' => ['required', Rule::in(array_keys(self::TABLES))],
            'target_id' => ['required', 'integer', Rule::exists(self::TABLES[$this->input('target_kind')] ?? 'servers', 'id')],
            'storage' => ['required', Rule::enum(BackupStorage::class)],
            'location' => ['nullable', 'string', 'max:255', new WithoutSecrets],
            'notes' => ['nullable', 'string', 'max:3000', new WithoutSecrets],
        ];
    }

    /**
     * Datos listos para guardar, con el destino resuelto.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = $this->validated();
        $id = (int) $data['target_id'];
        $source = match ($data['target_kind']) {
            'base' => DatabaseInstance::query()->findOrFail($id),
            'instalacion' => Installation::query()->findOrFail($id),
            default => null,
        };

        $target = [
            'database_instance_id' => $source instanceof DatabaseInstance ? $id : null,
            'installation_id' => $source instanceof DatabaseInstance ? $source->installation_id : $source?->id,
            'server_id' => $source === null ? $id : $source->server_id,
        ];

        unset($data['target_kind'], $data['target_id']);

        return [...$data, ...$target];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'type' => 'tipo', 'target_kind' => 'qué se respalda', 'target_id' => 'elemento a respaldar',
            'storage' => 'almacenamiento', 'location' => 'ubicación', 'notes' => 'observaciones', 'frequency' => 'frecuencia',
            'next_run_on' => 'próxima ejecución', 'retention_days' => 'retención', 'scheduled_for' => 'fecha programada',
        ];
    }
}
