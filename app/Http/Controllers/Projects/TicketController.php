<?php

namespace App\Http\Controllers\Projects;

use App\Enums\Priority;
use App\Enums\TicketCategory;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\TicketIndexRequest;
use App\Models\CustomProject;
use App\Models\SupportTicket;
use App\Models\User;
use App\Rules\WithoutSecrets;
use App\Services\Projects\TicketService;
use App\Support\OperationPresenter;
use App\Support\ProjectPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tickets de soporte.
 */
class TicketController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private TicketService $tickets) {}

    public function index(TicketIndexRequest $request): Response
    {
        Gate::authorize('viewAny', SupportTicket::class);

        $filters = $request->filters();
        $counts = SupportTicket::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');

        return Inertia::render('projects/tickets/index', [
            'tickets' => SupportTicket::query()
                ->with(['project.client:id,trade_name', 'responsible:id,name'])
                ->search($filters['q'])
                ->when($filters['estado'], fn ($query, $status) => $query->where('status', $status))
                ->when($filters['prioridad'], fn ($query, $priority) => $query->where('priority', $priority))
                ->when($filters['responsable'], fn ($query, $id) => $query->where('responsible_id', $id))
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (SupportTicket $ticket) => OperationPresenter::ticket($ticket)),
            'filters' => $filters,
            'statusCounts' => collect(TicketStatus::cases())
                ->mapWithKeys(fn (TicketStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'options' => [
                'statuses' => TicketStatus::options(),
                'priorities' => Priority::options(),
                'responsibles' => User::query()->whereIn('id', SupportTicket::query()->whereNotNull('responsible_id')->select('responsible_id'))
                    ->orderBy('name')->get(['id', 'name'])
                    ->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name]),
            ],
            'form' => $request->user()->can('create', SupportTicket::class) ? self::form(CustomProject::query()->workable()->with('client:id,trade_name')->latest('id')->get()
                ->map(fn (CustomProject $project) => ['value' => (string) $project->id, 'label' => "{$project->code} · {$project->name} ({$project->client->trade_name})"])->all()) : null,
        ]);
    }

    /**
     * @param  list<array{value: string, label: string}>  $projects
     * @return array<string, mixed>
     */
    public static function form(array $projects = [], ?int $responsible = null): array
    {
        return [
            'projects' => $projects,
            'categories' => TicketCategory::options(),
            'priorities' => Priority::options(),
            'responsibles' => ProjectPresenter::responsibleOptions($responsible),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', SupportTicket::class);

        $data = $request->validate(
            ['project_id' => ['required', 'integer', Rule::exists('custom_projects', 'id')->whereNull('deleted_at')], ...$this->rules()],
            attributes: self::ATTRIBUTES,
        );
        $ticket = $this->tickets->create(CustomProject::findOrFail($data['project_id']), $data, $request->user());

        return $this->done("Ticket {$ticket->code} registrado.", to_route('projects.tickets.show', $ticket));
    }

    public function show(Request $request, SupportTicket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['project.client:id,trade_name', 'responsible:id,name', 'creator:id,name']);
        $canManage = TicketService::allowsWork($ticket->project) && $request->user()->can('update', $ticket);

        return Inertia::render('projects/tickets/show', [
            'ticket' => OperationPresenter::ticketDetail($ticket),
            'history' => OperationPresenter::history($ticket->auditLogs()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get()),
            'statuses' => collect(TicketStatus::cases())
                ->reject(fn (TicketStatus $status) => $status === $ticket->status)
                ->map(fn (TicketStatus $status) => [
                    'value' => $status->value,
                    'label' => $status->label(),
                    'needsText' => $ticket->status->needsText($status),
                    'isOpen' => $status->isOpen(),
                ])->values(),
            'form' => $canManage ? self::form(responsible: $ticket->responsible_id) : null,
        ]);
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);
        $this->tickets->update($ticket, $request->validate($this->rules($ticket), attributes: self::ATTRIBUTES));

        return $this->done('Ticket actualizado.', back());
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'text' => ['nullable', 'string', 'max:3000', new WithoutSecrets],
        ], attributes: ['status' => 'estado', 'text' => 'texto']);
        $status = TicketStatus::from($data['status']);
        $this->tickets->changeStatus($ticket, $status, $data['text'] ?? null);

        return $this->done("El ticket pasó a {$status->label()}.", back());
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(?SupportTicket $ticket = null): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000', new WithoutSecrets],
            'category' => ['required', Rule::enum(TicketCategory::class)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'responsible_id' => ['nullable', Rule::in(array_column(ProjectPresenter::responsibleOptions($ticket?->responsible_id), 'value'))],
            'reported_on' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    private const ATTRIBUTES = [
        'project_id' => 'proyecto', 'title' => 'título', 'description' => 'descripción', 'category' => 'categoría', 'priority' => 'prioridad',
        'responsible_id' => 'responsable', 'reported_on' => 'fecha del reporte',
    ];

    private function done(string $message, RedirectResponse $response): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response;
    }
}
