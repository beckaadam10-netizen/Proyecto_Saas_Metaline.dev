<?php

namespace App\Http\Controllers\Projects;

use App\Enums\Currency;
use App\Enums\QuotationStatus;
use App\Enums\SystemType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\QuotationIndexRequest;
use App\Http\Requests\Projects\QuotationRequest;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\ProjectQuotation;
use App\Services\AttachmentStorage;
use App\Services\Projects\QuotationService;
use App\Support\BillingPresenter;
use App\Support\QuotationPdf;
use App\Support\QuotationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Cotizaciones de sistemas a la medida.
 */
class QuotationController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private QuotationService $quotations) {}

    public function index(QuotationIndexRequest $request): Response
    {
        Gate::authorize('viewAny', ProjectQuotation::class);

        $filters = $request->filters();

        return Inertia::render('projects/quotations/index', [
            'quotations' => ProjectQuotation::query()
                ->with('client:id,trade_name')
                ->search($filters['q'])
                ->when($filters['cliente'], fn ($query, $id) => $query->where('client_id', $id))
                ->when($filters['estado'], fn ($query, $status) => $query->inStatus(QuotationStatus::from($status)))
                ->orderByDesc('number')
                ->orderByDesc('revision')
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (ProjectQuotation $quotation) => QuotationPresenter::item($quotation)),
            'filters' => $filters,
            'statusCounts' => collect(QuotationStatus::cases())->mapWithKeys(fn (QuotationStatus $status) => [
                $status->value => ProjectQuotation::query()->inStatus($status)->count(),
            ]),
            'options' => [
                'statuses' => QuotationStatus::options(),
                'clients' => Client::query()->whereIn('id', ProjectQuotation::query()->select('client_id'))
                    ->orderBy('trade_name')->get(['id', 'trade_name'])
                    ->map(fn (Client $client) => ['value' => (string) $client->id, 'label' => $client->trade_name]),
            ],
            'can' => ['create' => $request->user()->can('create', ProjectQuotation::class)],
        ]);
    }

    /**
     * ?proyecto= trae los datos de un proyecto; ?cliente= solo lo elige.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', ProjectQuotation::class);

        $project = CustomProject::query()->find($request->integer('proyecto'));
        $clients = BillingPresenter::clientOptions();
        $client = (string) ($project !== null ? $project->client_id : $request->integer('cliente'));

        return Inertia::render('projects/quotations/create', [
            'clients' => $clients,
            'selectedClient' => in_array($client, array_column($clients, 'value'), true) ? $client : null,
            'project' => $project === null ? null : [
                'id' => $project->id,
                'code' => $project->code,
                'name' => $project->name,
                'systemType' => $project->system_type->value,
                'description' => $project->description ?? '',
                'currency' => $project->currency->value,
            ],
            'validUntil' => today()->addDays(config('projects.quotation_days'))->toDateString(),
            // Las condiciones suelen repetirse: se proponen las últimas usadas.
            'terms' => ProjectQuotation::query()->whereNotNull('terms')->latest('id')->value('terms') ?? '',
            'options' => $this->options(),
        ]);
    }

    public function store(QuotationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $quotation = $this->quotations->create(
            Client::findOrFail($data['client_id']),
            isset($data['project_id']) ? CustomProject::findOrFail($data['project_id']) : null,
            $data,
            $request->user(),
        );

        return $this->done("Cotización {$quotation->reference()} guardada como borrador.", to_route('projects.quotations.show', $quotation));
    }

    public function show(Request $request, ProjectQuotation $quotation): Response
    {
        Gate::authorize('view', $quotation);

        $quotation->load(['client:id,trade_name', 'items', 'project', 'creator:id,name', 'decider:id,name']);
        $revisions = $quotation->revisions()->with('client:id,trade_name')->orderByDesc('revision')->get();
        $user = $request->user();
        $status = $quotation->currentStatus();
        $canEdit = $user->can('update', $quotation);
        $canDecide = $user->can('decide', $quotation);

        return Inertia::render('projects/quotations/show', [
            'quotation' => QuotationPresenter::detail($quotation),
            'revisions' => $revisions->map(fn (ProjectQuotation $revision) => QuotationPresenter::item($revision)),
            'history' => QuotationPresenter::history(
                $quotation->auditLogs()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get(),
            ),
            'can' => [
                'edit' => $canEdit && $status === QuotationStatus::Draft,
                'revise' => $canEdit
                    && in_array($status, [QuotationStatus::Sent, QuotationStatus::Expired, QuotationStatus::Rejected], true)
                    && ! $revisions->contains(fn (ProjectQuotation $revision) => in_array($revision->status, [QuotationStatus::Draft, QuotationStatus::Approved], true)),
                'approve' => $canDecide && $status === QuotationStatus::Sent,
                'reject' => $canDecide && in_array($status, [QuotationStatus::Sent, QuotationStatus::Expired], true),
                'convert' => $canDecide && $status === QuotationStatus::Approved && $quotation->project_id === null,
            ],
        ]);
    }

    public function edit(ProjectQuotation $quotation): Response
    {
        Gate::authorize('update', $quotation);

        if ($quotation->status !== QuotationStatus::Draft) {
            throw ValidationException::withMessages(['record' => 'Solo se puede editar un borrador.'])
                ->redirectTo(route('projects.quotations.show', $quotation));
        }

        return Inertia::render('projects/quotations/edit', [
            'quotation' => QuotationPresenter::form($quotation->load(['client:id,trade_name', 'items'])),
            'options' => $this->options(),
        ]);
    }

    public function update(QuotationRequest $request, ProjectQuotation $quotation): RedirectResponse
    {
        $this->quotations->update($quotation, $request->validated());

        return $this->done('Borrador actualizado.', to_route('projects.quotations.show', $quotation));
    }

    /**
     * El PDF enviado, o una vista previa si todavía es un borrador.
     */
    public function file(ProjectQuotation $quotation, AttachmentStorage $storage): HttpResponse
    {
        Gate::authorize('view', $quotation);

        if ($quotation->file !== null) {
            return $storage->response($quotation->file);
        }

        return response(QuotationPdf::render($quotation), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.QuotationPdf::fileName($quotation).'"',
            ...AttachmentStorage::HEADERS,
        ]);
    }

    public function send(Request $request, ProjectQuotation $quotation): RedirectResponse
    {
        Gate::authorize('update', $quotation);
        $this->quotations->send($quotation, $request->user());

        return $this->done('Marcada como enviada. Descarga el PDF y hazlo llegar al cliente.', back());
    }

    public function revise(Request $request, ProjectQuotation $quotation): RedirectResponse
    {
        Gate::authorize('update', $quotation);
        $revision = $this->quotations->revise($quotation, $request->user());

        return $this->done("{$revision->reference()} creada como borrador.", to_route('projects.quotations.edit', $revision));
    }

    public function approve(Request $request, ProjectQuotation $quotation): RedirectResponse
    {
        Gate::authorize('decide', $quotation);

        $data = $request->validate([
            'decided_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:230'],
            'budget_mode' => ['nullable', Rule::in(['reemplazar', 'sumar'])],
        ], attributes: ['decided_on' => 'fecha de respuesta', 'note' => 'observación']);
        $this->quotations->approve($quotation, $data['decided_on'], $data['note'] ?? null, ($data['budget_mode'] ?? null) === 'sumar', $request->user());

        return $this->done('Cotización aprobada.', back());
    }

    public function reject(Request $request, ProjectQuotation $quotation): RedirectResponse
    {
        Gate::authorize('decide', $quotation);

        $data = $request->validate([
            'decided_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['required', 'string', 'max:230'],
        ], attributes: ['decided_on' => 'fecha de respuesta', 'note' => 'motivo']);
        $this->quotations->reject($quotation, $data['decided_on'], $data['note'], $request->user());

        return $this->done('Rechazo registrado.', back());
    }

    public function convert(Request $request, ProjectQuotation $quotation): RedirectResponse
    {
        Gate::authorize('decide', $quotation);
        $project = $this->quotations->convert($quotation, $request->user());

        return $this->done("Proyecto {$project->code} creado.", to_route('projects.show', $project));
    }

    public function destroy(ProjectQuotation $quotation): RedirectResponse
    {
        Gate::authorize('update', $quotation);
        $this->quotations->discard($quotation);

        return $this->done('Borrador descartado.', to_route('projects.quotations.index'));
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return ['systemTypes' => SystemType::options(), 'currencies' => Currency::options()];
    }

    private function done(string $message, RedirectResponse $response): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response;
    }
}
