<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\DeploymentKind;
use App\Enums\DeploymentResult;
use App\Enums\InstallationKind;
use App\Enums\InstallationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\InstallationRequest;
use App\Models\Backup;
use App\Models\DatabaseInstance;
use App\Models\Domain;
use App\Models\Installation;
use App\Models\Server;
use App\Rules\WithoutSecrets;
use App\Services\Infrastructure\InstallationService;
use App\Support\BackupPresenter;
use App\Support\DatabasePresenter;
use App\Support\DomainPresenter;
use App\Support\InstallationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Instalaciones de productos SaaS y sistemas a la medida.
 */
class InstallationController extends Controller
{
    public function __construct(private InstallationService $installations) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Installation::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(InstallationStatus::class)],
            'tipo' => ['nullable', Rule::enum(InstallationKind::class)],
            'servidor' => ['nullable', 'integer'],
        ]);

        $query = Installation::query()
            ->search($filters['q'] ?? null)
            ->when($filters['tipo'] ?? null, fn ($query, string $kind) => $query->where('kind', $kind))
            ->when($filters['servidor'] ?? null, fn ($query, int $id) => $query->where('server_id', $id));

        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('infrastructure/installations/index', [
            'installations' => (clone $query)
                ->with(InstallationPresenter::WITH)
                ->when($filters['estado'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [InstallationStatus::Retired->value])
                ->latest('id')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Installation $installation) => InstallationPresenter::installation($installation)),
            'filters' => [
                'q' => $filters['q'] ?? null,
                'estado' => $filters['estado'] ?? null,
                'tipo' => $filters['tipo'] ?? null,
                'servidor' => $filters['servidor'] ?? null,
            ],
            'statusCounts' => collect(InstallationStatus::cases())->mapWithKeys(fn (InstallationStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'options' => [
                ...InstallationPresenter::options(),
                'allServers' => Server::query()->whereHas('installations')->orderBy('name')->get(['id', 'name'])
                    ->map(fn (Server $server) => ['value' => (string) $server->id, 'label' => $server->name]),
            ],
            'form' => $request->user()->can('create', Installation::class) ? InstallationPresenter::form() : null,
        ]);
    }

    public function store(InstallationRequest $request): RedirectResponse
    {
        $installation = $this->installations->create($request->validated(), $request->user());

        // Desde la ficha de un proyecto se vuelve a ella.
        $response = $request->boolean('desde_proyecto') ? back() : to_route('infrastructure.installations.show', $installation);

        return $this->done("Instalación {$installation->code} registrada.", $response);
    }

    public function show(Request $request, Installation $installation): Response
    {
        Gate::authorize('view', $installation);

        $installation->load([
            ...InstallationPresenter::WITH, 'subscription:id,code,status', 'creator:id,name',
            'deployments' => fn ($query) => $query->with('creator:id,name')->latest('deployed_on')->latest('id'),
        ]);
        $canUpdate = $request->user()->can('update', $installation);

        return Inertia::render('infrastructure/installations/show', [
            'installation' => InstallationPresenter::detail($installation),
            'history' => InstallationPresenter::history($installation->auditLogs()->with('user:id,name')->latest('id')->get()),
            'domains' => $installation->domains()->with(DomainPresenter::WITH)->orderBy('name')->get()
                ->map(fn (Domain $domain) => DomainPresenter::domain($domain)),
            'databases' => $installation->databases()->with(DatabasePresenter::WITH)->orderBy('name')->get()
                ->map(fn (DatabaseInstance $database) => DatabasePresenter::database($database)),
            'backups' => $installation->backups()->with(BackupPresenter::WITH)->latest('scheduled_for')->latest('id')->limit(50)->get()
                ->map(fn (Backup $backup) => BackupPresenter::backup($backup)),
            'backupForm' => $request->user()->can('create', Backup::class) ? BackupPresenter::form() : null,
            'databaseForm' => $request->user()->can('create', DatabaseInstance::class) ? DatabasePresenter::form() : null,
            'options' => InstallationPresenter::options(),
            'form' => $canUpdate ? InstallationPresenter::form($installation) : null,
            'can' => [
                'update' => $canUpdate,
                'delete' => $request->user()->can('delete', $installation),
            ],
        ]);
    }

    public function update(InstallationRequest $request, Installation $installation): RedirectResponse
    {
        $this->installations->update($installation, $request->validated());

        return $this->done('Instalación actualizada.');
    }

    public function status(Request $request, Installation $installation): RedirectResponse
    {
        Gate::authorize('update', $installation);

        $data = $request->validate([
            'status' => ['required', Rule::enum(InstallationStatus::class)],
            'note' => ['nullable', 'string', 'max:230', new WithoutSecrets],
        ], [], ['status' => 'estado', 'note' => 'motivo']);

        $status = InstallationStatus::from($data['status']);
        $this->installations->changeStatus($installation, $status, $data['note'] ?? null);

        return $this->done("La instalación pasó a {$status->label()}.");
    }

    public function deploy(Request $request, Installation $installation): RedirectResponse
    {
        Gate::authorize('update', $installation);

        $data = $request->validate([
            'kind' => ['required', Rule::enum(DeploymentKind::class)],
            'version' => ['nullable', 'required_if:result,'.DeploymentResult::Succeeded->value, 'string', 'max:30', 'regex:/^[\pL\pN._+-]+$/u'],
            'deployed_on' => ['required', 'date', 'before_or_equal:today'],
            'result' => ['required', Rule::enum(DeploymentResult::class)],
            'notes' => ['nullable', 'string', 'max:3000', new WithoutSecrets],
        ], [
            'version.required_if' => 'Indica qué versión quedó instalada.',
            'version.regex' => 'Escribe la versión sin espacios, por ejemplo 1.4.2.',
        ], ['kind' => 'tipo', 'version' => 'versión', 'deployed_on' => 'fecha', 'result' => 'resultado', 'notes' => 'observaciones']);

        $deployment = $this->installations->deploy($installation, $data, $request->user());

        return $this->done("{$deployment->kind->label()} registrada.");
    }

    public function destroy(Installation $installation): RedirectResponse
    {
        Gate::authorize('delete', $installation);

        $this->installations->delete($installation);

        return $this->done("Instalación {$installation->code} eliminada.", to_route('infrastructure.installations.index'));
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
