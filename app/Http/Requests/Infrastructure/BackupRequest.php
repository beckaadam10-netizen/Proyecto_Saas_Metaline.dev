<?php

namespace App\Http\Requests\Infrastructure;

use App\Models\Backup;
use App\Models\BackupSchedule;

/**
 * Programar un respaldo. Si viene de una política, ella fija qué se copia.
 */
class BackupRequest extends BackupTargetRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Backup::class);
    }

    protected function prepareForValidation(): void
    {
        $schedule = ctype_digit((string) $this->input('backup_schedule_id')) ? BackupSchedule::query()->find($this->input('backup_schedule_id')) : null;

        if ($schedule) {
            $this->merge([
                'type' => $schedule->type->value,
                'target_kind' => $schedule->targetKind(),
                'target_id' => $schedule->database_instance_id ?? $schedule->installation_id ?? $schedule->server_id,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'backup_schedule_id' => ['nullable', 'integer', 'exists:backup_schedules,id'],
            'scheduled_for' => ['required', 'date'],
        ];
    }
}
