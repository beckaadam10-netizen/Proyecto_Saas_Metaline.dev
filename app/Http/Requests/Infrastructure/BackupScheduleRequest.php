<?php

namespace App\Http\Requests\Infrastructure;

use App\Enums\BackupFrequency;
use App\Models\BackupSchedule;
use Illuminate\Validation\Rule;

/**
 * Política de respaldo: frecuencia, retención y almacenamiento.
 */
class BackupScheduleRequest extends BackupTargetRequest
{
    public function authorize(): bool
    {
        $schedule = $this->route('schedule');

        return $schedule instanceof BackupSchedule
            ? $this->user()->can('update', $schedule)
            : $this->user()->can('create', BackupSchedule::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('frequency') === BackupFrequency::Manual->value) {
            $this->merge(['next_run_on' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'frequency' => ['required', Rule::enum(BackupFrequency::class)],
            'next_run_on' => ['nullable', Rule::requiredIf($this->input('frequency') !== BackupFrequency::Manual->value), 'date'],
            'retention_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
    }
}
