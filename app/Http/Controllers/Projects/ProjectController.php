<?php

namespace App\Http\Controllers\Projects;

use App\Enums\MaintenanceStatus;
use App\Enums\MilestoneKind;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\ProjectIndexRequest;
use App\Http\Requests\Projects\ProjectRequest;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\Installation;
use App\Models\MaintenanceContract;
use App\Models\Payment;
use App\Models\ProjectQuotation;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Projects\ProjectService;
use App\Services\Projects\WorkService;
use App\Support\BillingPresenter;
use App\Support\InstallationPresenter;
use App\Support\MilestonePresenter;
use App\Support\OperationPresenter;
use App\Support\ProjectPresenter;
use App\Support\QuotationPresenter;
use App\Support\WorkPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Sistemas a la medida: listado, alta, ficha, edición, estado y archivo.
 */
class ProjectController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private ProjectService $projects) {}

    public function index(ProjectIndexRequest $request): Response
    {
        $filters = $request->filters();
        $user = $request->user();
        $withBudget = $user->can('viewBudget', CustomProject::class);
        $archived = $filters['ver'] === 'archivados';

        $projects = CustomProject::query()
            ->with(['client:id,trade_name', 'responsible:id,name'])
            ->withProgress()
            ->search($filters['q'])
            ->when($filters['cliente'], fn ($query, $id) => $query->where('client_id', $id))
            ->when($filters['responsable'], fn ($query, $id) => $query->where('responsible_id', $id))
            ->when($filters['estado'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['prioridad'], fn ($query, $priority) => $query->where('priority', $priority))
            ->when($filters['ver'] === 'activos', fn ($query) => $query->open())
            ->when($filters['ver'] === 'atrasados', fn ($query) => $query->late()->orderBy('due_on'))
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->whereNull('archived_at'))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (CustomProject $project) => ProjectPresenter::listItem($project, $withBudget));

        $counts = CustomProject::query()->whereNull('archived_at')
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');
        $statusCounts = collect(ProjectStatus::cases())
            ->mapWithKeys(fn (ProjectStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]);
        $closed = array_column(ProjectStatus::closed(), 'value');

        return Inertia::render('projects/index', [
            'projects' => $projects,
            'filters' => $filters,
            'statusCounts' => $statusCounts,
            'summary' => [
                'total' => $statusCounts->sum(),
                'open' => $statusCounts->except($closed)->sum(),
                'late' => CustomProject::query()->whereNull('archived_at')->late()->count(),
                'finished' => $statusCounts[ProjectStatus::Finished->value],
                'contracts' => MaintenanceContract::query()->inStatus(MaintenanceStatus::Active)->count(),
                'openTickets' => SupportTicket::query()->open()->count(),
                'pendingQuotations' => $withBudget ? ProjectQuotation::query()->inStatus(QuotationStatus::Sent)->count() : null,
            ],
            'options' => [
                'statuses' => ProjectStatus::options(),
                'priorities' => Priority::options(),
                // Solo lo que tiene proyectos: filtrar por otra cosa no daría nada.
                'clients' => Client::query()->whereIn('id', CustomProject::query()->select('client_id'))
                    ->orderBy('trade_name')->get(['id', 'trade_name'])
                    ->map(fn (Client $client) => ['value' => (string) $client->id, 'label' => $client->trade_name]),
                'responsibles' => User::query()->whereIn('id', CustomProject::query()->whereNotNull('responsible_id')->select('responsible_id'))
                    ->orderBy('name')->get(['id', 'name'])
                    ->map(fn (User $responsible) => ['value' => (string) $responsible->id, 'label' => $responsible->name]),
            ],
            'can' => ['create' => $user->can('create', CustomProject::class), 'viewBudget' => $withBudget],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', CustomProject::class);

        $clients = BillingPresenter::clientOptions();
        $selected = (string) $request->integer('cliente');

        return Inertia::render('projects/create', [
            'clients' => $clients,
            'selectedClient' => in_array($selected, array_column($clients, 'value'), true) ? $selected : null,
            'options' => ProjectPresenter::formOptions(),
            'can' => ['viewBudget' => $request->user()->can('viewBudget', CustomProject::class)],
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $data = $request->safe();
        $project = $this->projects->create(Client::findOrFail($data['client_id']), ['currency' => 'BOB', ...$data->except('client_id')], $request->user());

        return $this->done("Proyecto {$project->code} registrado.", to_route('projects.show', $project));
    }

    public function show(Request $request, CustomProject $project): Response
    {
        Gate::authorize('view', $project);

        $project->load(['client:id,trade_name', 'responsible:id,name', 'creator:id,name']);
        $user = $request->user();
        $withBudget = $user->can('viewBudget', CustomProject::class);
        $canArchive = $user->can('archive', $project);
        $active = $project->archived_at === null;

        $canWork = WorkService::allowsWork($project);
        $canCharge = $active && $project->budget !== null && $project->status !== ProjectStatus::Cancelled && $user->can('manageCharges', $project);

        return Inertia::render('projects/show', [
            'project' => ProjectPresenter::detail($project, $withBudget),
            'history' => ProjectPresenter::history(
                $project->auditLogs()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get(),
                $withBudget,
            ),
            'quotations' => $withBudget
                ? $project->quotations()->with('client:id,trade_name')->orderByDesc('number')->orderByDesc('revision')->get()
                    ->map(fn (ProjectQuotation $quotation) => QuotationPresenter::item($quotation))
                : null,
            'work' => WorkPresenter::work($project),
            // Las instalaciones son del módulo de infraestructura: solo las ve su equipo.
            'installations' => $user->can('viewAny', Installation::class)
                ? $project->installations()->with(InstallationPresenter::WITH)->latest('id')->get()
                    ->map(fn (Installation $installation) => InstallationPresenter::installation($installation))
                : null,
            'contracts' => $project->contracts()->with(['project:id,code,name', 'client:id,trade_name'])->withCount('terms')->orderByDesc('ends_on')->get()
                ->map(fn (MaintenanceContract $contract) => OperationPresenter::contract($contract, $withBudget)),
            'tickets' => $project->tickets()->with(['project.client:id,trade_name', 'responsible:id,name'])->latest('id')->get()
                ->map(fn (SupportTicket $ticket) => OperationPresenter::ticket($ticket)),
            'installationForm' => $canWork && $user->can('create', Installation::class) ? InstallationPresenter::form() : null,
            'contractForm' => $canWork && $user->can('create', MaintenanceContract::class) ? MaintenanceController::form() : null,
            'ticketForm' => $canWork && $user->can('create', SupportTicket::class) ? TicketController::form() : null,
            'plan' => $user->can('viewCharges', $project) && $project->budget !== null ? MilestonePresenter::plan($project) : null,
            'linkable' => $canCharge ? MilestonePresenter::linkable($project) : [],
            'milestoneKinds' => MilestoneKind::options(),
            // Para pedir el motivo antes de enviar; el servicio vuelve a comprobarlo.
            'statuses' => collect(ProjectStatus::cases())
                ->reject(fn (ProjectStatus $status) => $status === $project->status)
                ->map(fn (ProjectStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                    'needsReason' => $project->status->needsReason($status),
                ])->values(),
            'can' => [
                'update' => $active && $user->can('update', $project),
                'viewBudget' => $withBudget,
                'charge' => $canCharge,
                'requirements' => $canWork && $user->can('manageRequirements', $project),
                'tasks' => $canWork && $user->can('manageTasks', $project),
                'deliverables' => $canWork && $user->can('manageDeliverables', $project),
                'viewCharges' => $user->can('viewCharges', $project),
                'registerPayment' => $user->can('create', Payment::class),
                'quote' => $active && ! $project->status->isClosed() && $user->can('create', ProjectQuotation::class),
                'archive' => $active && $canArchive && $project->status->isClosed(),
                'restore' => ! $active && $canArchive,
                'delete' => $canArchive && $project->canBeDeleted(),
            ],
        ]);
    }

    public function edit(Request $request, CustomProject $project): Response
    {
        Gate::authorize('update', $project);

        if ($project->archived_at !== null) {
            throw ValidationException::withMessages(['record' => 'El proyecto está archivado.'])->redirectTo(route('projects.show', $project));
        }

        $withBudget = $request->user()->can('viewBudget', CustomProject::class);

        return Inertia::render('projects/edit', [
            'project' => ProjectPresenter::form($project, $withBudget),
            'options' => ProjectPresenter::formOptions($project->responsible_id),
            'can' => ['viewBudget' => $withBudget],
        ]);
    }

    public function update(ProjectRequest $request, CustomProject $project): RedirectResponse
    {
        $this->projects->update($project, $request->validated());

        return $this->done('Proyecto actualizado.', to_route('projects.show', $project));
    }

    public function updateStatus(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $data = $request->validate([
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'reason' => ['nullable', 'string', 'max:230'],
        ], attributes: ['status' => 'estado', 'reason' => 'motivo']);
        $status = ProjectStatus::from($data['status']);
        $this->projects->changeStatus($project, $status, $data['reason'] ?? null);

        return $this->done("El proyecto pasó a {$status->label()}.", back());
    }

    public function archive(CustomProject $project): RedirectResponse
    {
        Gate::authorize('archive', $project);
        $this->projects->archive($project);

        return $this->done('Proyecto archivado.', back());
    }

    public function restore(CustomProject $project): RedirectResponse
    {
        Gate::authorize('archive', $project);
        $this->projects->restore($project);

        return $this->done('Proyecto desarchivado.', back());
    }

    public function destroy(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('archive', $project);
        $request->validate(['password' => ['required', 'current_password']]);
        $this->projects->delete($project);

        return $this->done("Proyecto {$project->code} eliminado.", to_route('projects.index'));
    }

    private function done(string $message, RedirectResponse $response): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response;
    }
}
