<?php

namespace App\Http\Controllers\Clients;

use App\Enums\ClientStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\ChangeClientStatusRequest;
use App\Http\Requests\Clients\ClientIndexRequest;
use App\Http\Requests\Clients\DestroyClientRequest;
use App\Http\Requests\Clients\StoreClientRequest;
use App\Http\Requests\Clients\UpdateClientRequest;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\Subscription;
use App\Services\ClientService;
use App\Support\BillingPresenter;
use App\Support\ClientPresenter;
use App\Support\ProjectPresenter;
use App\Support\SubscriptionPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Módulo de clientes: listado, alta, edición, detalle, estado y eliminación.
 * La autorización vive en ClientPolicy; las reglas de negocio, en ClientService.
 */
class ClientController extends Controller
{
    public const PER_PAGE = 15;

    public function __construct(private ClientService $clients) {}

    public function index(ClientIndexRequest $request): Response
    {
        $filters = $request->filters();

        $clients = Client::query()
            // Eager loading: sin consultas N+1 en el listado.
            ->with([
                'primaryContact:id,client_id,full_name,email,phone',
                'primaryAddress:id,client_id,city,department',
            ])
            ->search($filters['q'])
            ->when($filters['tipo'], fn ($query, $type) => $query->where('type', $type))
            ->when($filters['estado'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['orden'] === 'nombre', fn ($query) => $query->orderBy('trade_name'))
            ->when($filters['orden'] === 'codigo', fn ($query) => $query->orderBy('id'))
            ->when($filters['orden'] === 'recientes', fn ($query) => $query->latest('id'))
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Client $client) => ClientPresenter::listItem($client));

        // Totales por estado (una sola consulta agrupada) para los filtros rápidos.
        $statusCounts = Client::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('clients/index', [
            'clients' => $clients,
            'filters' => $filters,
            'statusCounts' => collect(ClientStatus::cases())
                ->mapWithKeys(fn (ClientStatus $status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
            'options' => ClientPresenter::options(),
            'can' => ['create' => $request->user()->can('create', Client::class)],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Client::class);

        return Inertia::render('clients/create', [
            'options' => ClientPresenter::options(),
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = $this->clients->create($request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cliente {$client->code} registrado."]);

        return to_route('clients.show', $client);
    }

    public function show(Request $request, Client $client): Response
    {
        Gate::authorize('view', $client);

        $user = $request->user();

        $client->load([
            'primaryContact', 'primaryAddress', 'creator:id,name',
            'contacts' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('full_name'),
            'addresses' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            'notes' => fn ($query) => $query->with('author:id,name')->latest('created_at')->latest('id'),
        ]);

        $history = $client->auditLogs()
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id')
            ->limit(100)
            ->get();

        return Inertia::render('clients/show', [
            'client' => ClientPresenter::detail($client),
            'contacts' => $client->contacts->map(fn ($contact) => ClientPresenter::contact($contact))->values(),
            'addresses' => $client->addresses->map(fn ($address) => ClientPresenter::address($address))->values(),
            'notes' => $client->notes->map(fn ($note) => ClientPresenter::note($note->setRelation('client', $client), $user))->values(),
            'subscriptions' => $user->can('viewAny', Subscription::class)
                ? $client->subscriptions()
                    ->with(['client:id,trade_name', 'product:id,name', 'currentTerms'])
                    ->latest('id')
                    ->get()
                    ->map(fn (Subscription $subscription) => SubscriptionPresenter::listItem($subscription))
                : [],
            'projects' => $user->can('viewAny', CustomProject::class)
                ? $client->projects()
                    ->withProgress()
                    ->with(['client:id,trade_name', 'responsible:id,name'])
                    ->latest('id')
                    ->get()
                    ->map(fn (CustomProject $project) => ProjectPresenter::listItem($project, $user->can('viewBudget', CustomProject::class)))
                : [],
            'account' => $user->can('viewAny', Payment::class) ? BillingPresenter::clientAccount($client->id) : null,
            'history' => $history->map(fn ($log) => ClientPresenter::history($log))->values(),
            'options' => ClientPresenter::options(),
            'can' => [
                'update' => $user->can('update', $client),
                'changeStatus' => $user->can('changeStatus', $client),
                'manageDetails' => $user->can('manageDetails', $client),
                'delete' => $user->can('delete', $client),
                'subscribe' => $client->status === ClientStatus::Active && $user->can('create', Subscription::class),
                'createProject' => in_array($client->status, [ClientStatus::Prospect, ClientStatus::Active], true) && $user->can('create', CustomProject::class),
                'registerPayment' => $user->can('create', Payment::class),
                'createObligation' => $user->can('create', FinancialObligation::class),
            ],
        ]);
    }

    public function edit(Client $client): Response
    {
        Gate::authorize('update', $client);

        return Inertia::render('clients/edit', [
            'client' => ClientPresenter::form($client),
            'options' => ClientPresenter::options(),
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $this->clients->update($client, $request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Datos del cliente actualizados.']);

        return to_route('clients.show', $client);
    }

    public function updateStatus(ChangeClientStatusRequest $request, Client $client): RedirectResponse
    {
        $status = ClientStatus::from($request->validated('status'));

        $this->clients->changeStatus($client, $status, $request->validated('reason'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Estado actualizado a {$status->label()}."]);

        return back();
    }

    public function destroy(DestroyClientRequest $request, Client $client): RedirectResponse
    {
        $this->clients->delete($client, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cliente {$client->code} eliminado."]);

        return to_route('clients.index');
    }
}
