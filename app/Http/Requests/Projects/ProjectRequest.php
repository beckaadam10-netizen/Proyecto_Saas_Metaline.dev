<?php

namespace App\Http\Requests\Projects;

use App\Enums\Currency;
use App\Enums\Priority;
use App\Enums\SystemType;
use App\Http\Requests\Billing\ObligationRequest;
use App\Models\CustomProject;
use App\Rules\WithoutSecrets;
use App\Support\ProjectPresenter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un proyecto. El cliente solo se elige al crearlo.
 */
class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('project')
            ? $this->user()->can('update', $this->route('project'))
            : $this->user()->can('create', CustomProject::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var CustomProject|null $project */
        $project = $this->route('project');
        $responsibles = array_column(ProjectPresenter::responsibleOptions($project?->responsible_id), 'value');

        return [
            ...($project ? [] : ['client_id' => ['required', 'integer', Rule::exists('clients', 'id')->whereNull('deleted_at')]]),
            'name' => ['required', 'string', 'max:150'],
            'system_type' => ['required', Rule::enum(SystemType::class)],
            'description' => ['nullable', 'string', 'max:5000'],
            'responsible_id' => ['nullable', Rule::in($responsibles)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'requested_on' => ['required', 'date', 'before_or_equal:today'],
            'starts_on' => ['nullable', 'date', 'after_or_equal:requested_on'],
            'due_on' => ['nullable', 'date', 'after_or_equal:requested_on', 'after_or_equal:starts_on'],
            'notes' => ['nullable', 'string', 'max:5000', new WithoutSecrets],
            // Quien no ve los importes tampoco puede cambiarlos.
            ...($this->user()->can('viewBudget', CustomProject::class) ? [
                'budget' => ['nullable', ...array_slice(ObligationRequest::amount(), 1)],
                'currency' => ['required', Rule::enum(Currency::class)],
            ] : []),
        ];
    }

    public function attributes(): array
    {
        return [
            'client_id' => 'cliente', 'name' => 'nombre', 'system_type' => 'tipo de sistema', 'description' => 'descripción',
            'responsible_id' => 'responsable', 'priority' => 'prioridad', 'requested_on' => 'fecha de solicitud', 'starts_on' => 'fecha de inicio',
            'due_on' => 'fecha estimada de entrega', 'budget' => 'presupuesto', 'currency' => 'moneda', 'notes' => 'observaciones',
        ];
    }

    public function messages(): array
    {
        return [
            'starts_on.after_or_equal' => 'El inicio no puede ser anterior a la solicitud.',
            'due_on.after_or_equal' => 'La entrega no puede ser anterior a la solicitud ni al inicio.',
        ];
    }
}
