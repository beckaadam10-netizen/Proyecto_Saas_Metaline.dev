<?php

namespace App\Http\Requests\Security;

use App\Enums\SecurityIncidentType;
use App\Enums\SecurityLevel;
use App\Models\SecurityIncident;
use App\Rules\WithoutSecrets;
use App\Services\Security\IncidentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $incident = $this->route('securityIncident');

        return $incident instanceof SecurityIncident
            ? $this->user()->can('update', $incident)
            : $this->user()->can('create', SecurityIncident::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150', new WithoutSecrets],
            'description' => ['required', 'string', 'max:5000', new WithoutSecrets],
            'type' => ['required', Rule::enum(SecurityIncidentType::class)],
            'level' => ['required', Rule::enum(SecurityLevel::class)->except([SecurityLevel::Info])],
            'detected_at' => ['required', 'date', 'before_or_equal:now'],
            'assigned_to' => ['nullable', 'integer', Rule::in(IncidentService::assignees()->pluck('id'))],
            'event_id' => ['nullable', 'integer', 'exists:security_events,id'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = $this->safe()->except(['event_id']);

        return [...$data, 'assigned_to' => ($data['assigned_to'] ?? null) === null ? null : (int) $data['assigned_to']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['assigned_to.in' => 'Elige una cuenta activa que gestione incidentes.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'título', 'description' => 'descripción', 'type' => 'tipo', 'level' => 'gravedad',
            'detected_at' => 'fecha de detección', 'assigned_to' => 'responsable', 'event_id' => 'evento',
        ];
    }
}
