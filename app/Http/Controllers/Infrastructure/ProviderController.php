<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\Currency;
use App\Enums\ProviderStatus;
use App\Enums\ProviderType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\ProviderRequest;
use App\Models\InfrastructureProvider;
use App\Models\Server;
use App\Services\Infrastructure\ProviderService;
use App\Support\InfrastructurePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catálogo de proveedores de infraestructura.
 */
class ProviderController extends Controller
{
    public function __construct(private ProviderService $providers) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::enum(ProviderType::class)],
            'estado' => ['nullable', Rule::enum(ProviderStatus::class)],
        ]);

        $canManage = $request->user()->can('create', InfrastructureProvider::class);
        $common = collect(config('infrastructure.common_providers'))->pluck('name')->map(fn (string $name) => mb_strtolower($name));

        return Inertia::render('infrastructure/providers/index', [
            'providers' => InfrastructureProvider::query()
                ->search($filters['q'] ?? null)
                ->when($filters['tipo'] ?? null, fn ($query, string $type) => $query->where('type', $type))
                ->when($filters['estado'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->orderBy('status')
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (InfrastructureProvider $provider) => InfrastructurePresenter::provider($provider)),
            'filters' => [
                'q' => $filters['q'] ?? null,
                'tipo' => $filters['tipo'] ?? null,
                'estado' => $filters['estado'] ?? null,
            ],
            'options' => self::options(),
            'can' => [
                'manage' => $canManage,
                // Faltan proveedores habituales por cargar.
                'addCommon' => $canManage && $common->diff(InfrastructureProvider::query()->pluck('name')->map(fn (string $name) => mb_strtolower($name)))->isNotEmpty(),
            ],
        ]);
    }

    public function store(ProviderRequest $request): RedirectResponse
    {
        $provider = $this->providers->create($request->validated(), $request->user());

        return $this->done("Proveedor {$provider->code} registrado.", to_route('infrastructure.providers.show', $provider));
    }

    public function storeCommon(Request $request): RedirectResponse
    {
        Gate::authorize('create', InfrastructureProvider::class);

        $created = $this->providers->createCommon($request->user());

        return $this->done($created === 1 ? 'Se agregó 1 proveedor.' : "Se agregaron {$created} proveedores.");
    }

    public function show(Request $request, InfrastructureProvider $provider): Response
    {
        Gate::authorize('view', $provider);

        return Inertia::render('infrastructure/providers/show', [
            'provider' => InfrastructurePresenter::providerDetail($provider->load('creator:id,name')),
            'history' => InfrastructurePresenter::history($provider->auditLogs()->with('user:id,name')->latest('id')->get()),
            'options' => self::options(),
            // Solo quien ve el inventario técnico ve sus servidores.
            'servers' => $request->user()->can('viewAny', Server::class)
                ? $provider->servers()->with(['client:id,trade_name', 'costs'])->orderBy('name')->get()
                    ->map(fn (Server $server) => InfrastructurePresenter::server($server, $request->user()->can('viewCosts', Server::class)))
                : null,
            'can' => [
                'update' => $request->user()->can('update', $provider),
                'delete' => $request->user()->can('delete', $provider),
            ],
        ]);
    }

    public function update(ProviderRequest $request, InfrastructureProvider $provider): RedirectResponse
    {
        $this->providers->update($provider, $request->validated());

        return $this->done('Proveedor actualizado.');
    }

    public function status(Request $request, InfrastructureProvider $provider): RedirectResponse
    {
        Gate::authorize('update', $provider);

        $status = ProviderStatus::from($request->validate(['status' => ['required', Rule::enum(ProviderStatus::class)]])['status']);
        $this->providers->setStatus($provider, $status);

        return $this->done($status === ProviderStatus::Active ? 'Proveedor activado.' : 'Proveedor desactivado.');
    }

    public function destroy(InfrastructureProvider $provider): RedirectResponse
    {
        Gate::authorize('delete', $provider);

        $this->providers->delete($provider);

        return $this->done("Proveedor {$provider->code} eliminado.", to_route('infrastructure.providers.index'));
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    private static function options(): array
    {
        return [
            'types' => ProviderType::options(),
            'statuses' => ProviderStatus::options(),
            'currencies' => Currency::options(),
        ];
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
