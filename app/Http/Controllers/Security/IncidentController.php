<?php

namespace App\Http\Controllers\Security;

use App\Enums\SecurityIncidentStatus;
use App\Enums\SecurityIncidentType;
use App\Enums\SecurityLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Security\IncidentRequest;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\SecurityIncidentUpdate;
use App\Rules\WithoutSecrets;
use App\Services\Security\IncidentService;
use App\Support\IncidentPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Incidentes de seguridad. No hay forma de eliminarlos.
 */
class IncidentController extends Controller
{
    public function __construct(private IncidentService $incidents) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SecurityIncident::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(SecurityIncidentStatus::class)],
            'gravedad' => ['nullable', Rule::enum(SecurityLevel::class)],
            'tipo' => ['nullable', Rule::enum(SecurityIncidentType::class)],
            'evento' => ['nullable', 'integer'],
        ]);
        $canCreate = $request->user()->can('create', SecurityIncident::class);
        $event = $canCreate && isset($filters['evento']) ? SecurityEvent::query()->with('user:id,name')->whereNull('security_incident_id')->find($filters['evento']) : null;

        $query = SecurityIncident::query()
            ->when(trim((string) ($filters['q'] ?? '')), function (Builder $query, string $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn (Builder $query) => $query->where('title', 'like', $like)->orWhere('code', 'like', $like)
                    ->orWhereHas('assignee', fn (Builder $user) => $user->where('name', 'like', $like)));
            })
            ->when($filters['gravedad'] ?? null, fn (Builder $query, string $level) => $query->where('level', $level))
            ->when($filters['tipo'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type));
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('security/incidents/index', [
            'incidents' => (clone $query)
                ->with('assignee:id,name')
                ->when($filters['estado'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
                ->orderByRaw("CASE status WHEN 'resuelto' THEN 1 WHEN 'cerrado' THEN 2 ELSE 0 END")
                ->orderByRaw("CASE level WHEN 'critico' THEN 0 WHEN 'alto' THEN 1 WHEN 'medio' THEN 2 ELSE 3 END")
                ->latest('detected_at')->latest('id')
                ->paginate(25)->withQueryString()
                ->through(fn (SecurityIncident $incident) => IncidentPresenter::incident($incident)),
            'filters' => collect(['q', 'estado', 'gravedad', 'tipo'])->mapWithKeys(fn (string $key) => [$key => $filters[$key] ?? null]),
            'statusCounts' => collect(SecurityIncidentStatus::cases())->mapWithKeys(fn (SecurityIncidentStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'options' => ['statuses' => SecurityIncidentStatus::options(), 'levels' => SecurityLevel::options(), 'types' => SecurityIncidentType::options()],
            'form' => $canCreate ? IncidentPresenter::form() : null,
            'fromEvent' => $event ? IncidentPresenter::fromEvent($event) : null,
        ]);
    }

    public function store(IncidentRequest $request): RedirectResponse
    {
        $event = $request->filled('event_id') ? SecurityEvent::query()->findOrFail($request->integer('event_id')) : null;
        $incident = $this->incidents->create($request->payload(), $event, $request->user());

        return $this->done("Incidente {$incident->code} registrado.", to_route('security.incidents.show', $incident));
    }

    public function show(Request $request, SecurityIncident $securityIncident): Response
    {
        Gate::authorize('view', $securityIncident);

        $securityIncident->load([
            'assignee:id,name', 'creator:id,name',
            'updates' => fn ($query) => $query->with('user:id,name')->latest('id'),
            'events' => fn ($query) => $query->with(['user:id,name', 'reviewer:id,name', 'incident:id,code'])->latest('created_at')->latest('id'),
        ]);
        $canUpdate = $request->user()->can('update', $securityIncident);

        return Inertia::render('security/incidents/show', [
            'incident' => IncidentPresenter::detail($securityIncident),
            'nextStatuses' => IncidentPresenter::nextStatuses($securityIncident),
            'form' => $canUpdate ? IncidentPresenter::form() : null,
        ]);
    }

    public function update(IncidentRequest $request, SecurityIncident $securityIncident): RedirectResponse
    {
        $this->incidents->update($securityIncident, $request->payload(), $request->user());

        return $this->done('Incidente actualizado.');
    }

    public function status(Request $request, SecurityIncident $securityIncident): RedirectResponse
    {
        Gate::authorize('update', $securityIncident);

        $data = $request->validate([
            'status' => ['required', Rule::enum(SecurityIncidentStatus::class)],
            'note' => ['required', 'string', 'max:2000', new WithoutSecrets],
        ], [], ['status' => 'estado', 'note' => 'explicación']);

        $status = SecurityIncidentStatus::from($data['status']);
        $this->incidents->changeStatus($securityIncident, $status, $data['note'], $request->user());

        return $this->done("El incidente pasó a {$status->label()}.");
    }

    public function follow(Request $request, SecurityIncident $securityIncident): RedirectResponse
    {
        Gate::authorize('update', $securityIncident);

        $data = $request->validate([
            'kind' => ['required', Rule::in([SecurityIncidentUpdate::NOTE, SecurityIncidentUpdate::ACTION])],
            'body' => ['required', 'string', 'max:3000', new WithoutSecrets],
        ], [], ['kind' => 'tipo', 'body' => 'texto']);

        $this->incidents->follow($securityIncident, $data['kind'], $data['body'], $request->user());

        return $this->done($data['kind'] === SecurityIncidentUpdate::ACTION ? 'Acción correctiva registrada.' : 'Observación agregada.');
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
