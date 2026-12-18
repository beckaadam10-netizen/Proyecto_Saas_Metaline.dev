<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\Currency;
use App\Enums\IncidentSeverity;
use App\Enums\InstallationStatus;
use App\Enums\ProviderStatus;
use App\Enums\ServerMode;
use App\Enums\ServerStatus;
use App\Enums\ServerType;
use App\Enums\StorageType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\ServerRequest;
use App\Models\InfrastructureProvider;
use App\Models\Installation;
use App\Models\Server;
use App\Models\ServerIncident;
use App\Rules\WithoutSecrets;
use App\Services\Infrastructure\ServerService;
use App\Support\BillingPresenter;
use App\Support\InfrastructurePresenter;
use App\Support\InstallationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inventario de servidores e incidencias.
 */
class ServerController extends Controller
{
    public function __construct(private ServerService $servers) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Server::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(ServerStatus::class)],
            'modalidad' => ['nullable', Rule::enum(ServerMode::class)],
            'proveedor' => ['nullable', 'integer'],
            'renuevan' => ['nullable', Rule::in(['pronto'])],
        ]);
        $withCost = $request->user()->can('viewCosts', Server::class);

        $query = Server::query()
            ->search($filters['q'] ?? null)
            ->when($filters['modalidad'] ?? null, fn ($query, string $mode) => $query->where('mode', $mode))
            ->when($filters['proveedor'] ?? null, fn ($query, int $id) => $query->where('provider_id', $id));

        return Inertia::render('infrastructure/servers/index', [
            'servers' => (clone $query)
                ->with(['provider:id,name', 'client:id,trade_name'])
                ->withCount([
                    'incidents as open_incidents_count' => fn ($query) => $query->whereNull('resolved_at'),
                    'installations as installations_count' => fn ($query) => $query->holdingResources(),
                ])
                ->when($filters['estado'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->when($filters['renuevan'] ?? null, fn ($query) => $query
                    ->whereNot('status', ServerStatus::Retired->value)
                    ->whereDate('renews_on', '<=', today()->addDays(Server::RENEWAL_NOTICE_DAYS)))
                ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [ServerStatus::Retired->value])
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Server $server) => InfrastructurePresenter::server($server, $withCost)),
            'filters' => [
                'q' => $filters['q'] ?? null,
                'estado' => $filters['estado'] ?? null,
                'modalidad' => $filters['modalidad'] ?? null,
                'proveedor' => $filters['proveedor'] ?? null,
                'renuevan' => $filters['renuevan'] ?? null,
            ],
            'statusCounts' => self::countsByStatus((clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all()),
            'renewingSoon' => Server::query()
                ->whereNot('status', ServerStatus::Retired->value)
                ->whereDate('renews_on', '<=', today()->addDays(Server::RENEWAL_NOTICE_DAYS))
                ->count(),
            'options' => [
                ...self::options(),
                'allProviders' => InfrastructureProvider::query()->whereHas('servers')->orderBy('name')->get(['id', 'name'])
                    ->map(fn (InfrastructureProvider $provider) => ['value' => (string) $provider->id, 'label' => $provider->name]),
            ],
            'form' => $request->user()->can('create', Server::class) ? self::form() : null,
            'withCost' => $withCost,
        ]);
    }

    public function store(ServerRequest $request): RedirectResponse
    {
        $server = $this->servers->create($request->validated(), $request->user());

        return $this->done("Servidor {$server->code} registrado.", to_route('infrastructure.servers.show', $server));
    }

    public function show(Request $request, Server $server): Response
    {
        Gate::authorize('view', $server);

        $user = $request->user();
        $withCost = $user->can('viewCosts', Server::class);
        $server->load([
            'provider:id,name', 'client:id,trade_name', 'creator:id,name',
            'incidents' => fn ($query) => $query->with(['creator:id,name', 'resolver:id,name'])->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')->latest('occurred_at'),
        ])->loadCount([
            'incidents as open_incidents_count' => fn ($query) => $query->whereNull('resolved_at'),
            'installations as installations_count' => fn ($query) => $query->holdingResources(),
        ]);

        return Inertia::render('infrastructure/servers/show', [
            'server' => InfrastructurePresenter::serverDetail($server, $withCost),
            'history' => InfrastructurePresenter::serverHistory($server->auditLogs()->with('user:id,name')->latest('id')->get(), $withCost),
            'installations' => $server->installations()->with(InstallationPresenter::WITH)
                ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [InstallationStatus::Retired->value])->latest('id')->get()
                ->map(fn (Installation $installation) => InstallationPresenter::installation($installation)),
            'form' => $user->can('update', $server) ? self::form($server) : null,
            'withCost' => $withCost,
            'can' => [
                'update' => $user->can('update', $server),
                'delete' => $user->can('delete', $server),
            ],
        ]);
    }

    public function update(ServerRequest $request, Server $server): RedirectResponse
    {
        $this->servers->update($server, $request->validated());

        return $this->done('Servidor actualizado.');
    }

    public function status(Request $request, Server $server): RedirectResponse
    {
        Gate::authorize('update', $server);

        $data = $request->validate([
            'status' => ['required', Rule::enum(ServerStatus::class)],
            'note' => ['nullable', 'string', 'max:230', new WithoutSecrets],
        ], [], ['status' => 'estado', 'note' => 'motivo']);

        $status = ServerStatus::from($data['status']);
        $this->servers->changeStatus($server, $status, $data['note'] ?? null);

        return $this->done("El servidor pasó a {$status->label()}.");
    }

    public function destroy(Server $server): RedirectResponse
    {
        Gate::authorize('delete', $server);

        $this->servers->delete($server);

        return $this->done("Servidor {$server->code} eliminado.", to_route('infrastructure.servers.index'));
    }

    public function storeIncident(Request $request, Server $server): RedirectResponse
    {
        Gate::authorize('update', $server);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150', new WithoutSecrets],
            'description' => ['nullable', 'string', 'max:5000', new WithoutSecrets],
            'severity' => ['required', Rule::enum(IncidentSeverity::class)],
            'occurred_at' => ['required', 'date', 'before_or_equal:now'],
        ], [], ['title' => 'título', 'description' => 'descripción', 'severity' => 'severidad', 'occurred_at' => 'fecha y hora']);

        $this->servers->openIncident($server, $data, $request->user());

        return $this->done('Incidencia registrada.');
    }

    public function resolveIncident(Request $request, Server $server, ServerIncident $incident): RedirectResponse
    {
        Gate::authorize('update', $server);

        $data = $request->validate([
            'resolution' => ['required', 'string', 'max:3000', new WithoutSecrets],
        ], [], ['resolution' => 'solución']);

        $this->servers->resolveIncident($incident, $data['resolution'], $request->user());

        return $this->done('Incidencia resuelta.');
    }

    /**
     * Todos los estados, con cero los que no tienen servidores.
     *
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    private static function countsByStatus(array $counts): array
    {
        return collect(ServerStatus::cases())->mapWithKeys(fn (ServerStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function options(): array
    {
        return [
            'statuses' => ServerStatus::options(),
            'modes' => ServerMode::options(),
            'types' => ServerType::options(),
            'storageTypes' => StorageType::options(),
            'severities' => IncidentSeverity::options(),
        ];
    }

    /**
     * Opciones del formulario. Un proveedor inactivo solo aparece si ya es
     * el del servidor.
     *
     * @return array<string, mixed>
     */
    private static function form(?Server $server = null): array
    {
        return [
            ...self::options(),
            'providers' => InfrastructureProvider::query()
                ->where(fn ($query) => $query->where('status', ProviderStatus::Active->value)->orWhere('id', $server?->provider_id))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (InfrastructureProvider $provider) => ['value' => (string) $provider->id, 'label' => $provider->name]),
            'clients' => BillingPresenter::clientOptions(),
            'currencies' => Currency::options(),
        ];
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
