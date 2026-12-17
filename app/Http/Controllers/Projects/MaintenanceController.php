<?php

namespace App\Http\Controllers\Projects;

use App\Enums\Currency;
use App\Enums\MaintenancePeriod;
use App\Enums\MaintenanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\ObligationRequest;
use App\Http\Requests\Projects\MaintenanceIndexRequest;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\MaintenanceContract;
use App\Models\Payment;
use App\Services\Projects\MaintenanceService;
use App\Support\OperationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Contratos de mantenimiento.
 */
class MaintenanceController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private MaintenanceService $maintenance) {}

    public function index(MaintenanceIndexRequest $request): Response
    {
        Gate::authorize('viewAny', MaintenanceContract::class);

        $filters = $request->filters();
        $user = $request->user();
        $withPrice = $user->can('viewBudget', CustomProject::class);

        return Inertia::render('projects/maintenance/index', [
            'contracts' => MaintenanceContract::query()
                ->with(['project:id,code,name', 'client:id,trade_name'])
                ->withCount('terms')
                ->search($filters['q'])
                ->when($filters['estado'], fn ($query, $status) => $query->inStatus(MaintenanceStatus::from($status)))
                ->when($filters['vencen'], fn ($query) => $query->endingSoon())
                ->orderBy('ends_on')
                ->orderBy('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (MaintenanceContract $contract) => OperationPresenter::contract($contract, $withPrice)),
            'filters' => $filters,
            'statusCounts' => collect(MaintenanceStatus::cases())->mapWithKeys(fn (MaintenanceStatus $status) => [
                $status->value => MaintenanceContract::query()->inStatus($status)->count(),
            ]),
            'endingSoon' => MaintenanceContract::query()->endingSoon()->count(),
            'options' => ['statuses' => MaintenanceStatus::options()],
            'form' => $user->can('create', MaintenanceContract::class) ? self::form(CustomProject::query()->workable()->with('client:id,trade_name')->latest('id')->get()
                ->map(fn (CustomProject $project) => ['value' => (string) $project->id, 'label' => "{$project->code} · {$project->name} ({$project->client->trade_name})"])->all()) : null,
        ]);
    }

    /**
     * @param  list<array{value: string, label: string}>  $projects
     * @return array<string, mixed>
     */
    public static function form(array $projects = []): array
    {
        return ['projects' => $projects, 'periods' => MaintenancePeriod::options(), 'currencies' => Currency::options()];
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceContract::class);

        $data = $request->validate([
            'project_id' => ['required', 'integer', Rule::exists('custom_projects', 'id')->whereNull('deleted_at')],
            'currency' => ['required', Rule::enum(Currency::class)],
            ...$this->textRules(),
            ...$this->termRules(),
        ], self::MESSAGES, self::ATTRIBUTES);
        $contract = $this->maintenance->create(CustomProject::findOrFail($data['project_id']), $data, $request->user());

        return $this->done("Contrato {$contract->code} registrado.", to_route('projects.maintenance.show', $contract));
    }

    public function show(Request $request, MaintenanceContract $contract): Response
    {
        Gate::authorize('view', $contract);

        $contract->load(['project', 'client:id,trade_name', 'terms.creator:id,name']);
        $user = $request->user();
        $withPrice = $user->can('viewBudget', CustomProject::class);
        $withCharges = $withPrice && $user->can('viewAny', FinancialObligation::class);
        $canManage = $user->can('update', $contract) && $contract->cancelled_at === null;
        $canWork = $canManage && MaintenanceService::allowsWork($contract->project);

        return Inertia::render('projects/maintenance/show', [
            'contract' => OperationPresenter::contractDetail($contract, $withCharges ? $this->maintenance->installments($contract) : collect(), $withPrice, $withCharges),
            'history' => OperationPresenter::history(
                $contract->auditLogs()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get(),
                $withPrice,
            ),
            'form' => self::form(),
            'can' => [
                'update' => $canWork,
                'renew' => $canWork && $contract->canRenew(),
                'cancel' => $canManage,
                'registerPayment' => $user->can('create', Payment::class),
            ],
        ]);
    }

    public function update(Request $request, MaintenanceContract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);
        $this->maintenance->update($contract, $request->validate($this->textRules(), [], self::ATTRIBUTES));

        return $this->done('Contrato actualizado.', back());
    }

    public function renew(Request $request, MaintenanceContract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);
        $this->maintenance->renew($contract, $request->validate([
            ...$this->termRules(),
            'notes' => ['nullable', 'string', 'max:230'],
        ], self::MESSAGES, self::ATTRIBUTES), $request->user());

        return $this->done('Contrato renovado.', back());
    }

    public function cancel(Request $request, MaintenanceContract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);
        $this->maintenance->cancel($contract, $request->validate(['reason' => ['required', 'string', 'max:230']], attributes: ['reason' => 'motivo'])['reason']);

        return $this->done('Contrato cancelado.', back());
    }

    public function charge(Request $request, MaintenanceContract $contract): RedirectResponse
    {
        Gate::authorize('update', $contract);
        $obligation = $this->maintenance->charge($contract, $request->validate(['starts_on' => ['required', 'date_format:Y-m-d']])['starts_on'], $request->user());

        return $this->done("Cuenta {$obligation->code} generada.", back());
    }

    /**
     * @return array<string, mixed>
     */
    private function textRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'scope' => ['nullable', 'string', 'max:5000'],
            'conditions' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function termRules(): array
    {
        return [
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on', 'before_or_equal:+10 years'],
            'billing_period' => ['required', Rule::enum(MaintenancePeriod::class)],
            // Cero: una garantía sin costo.
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:'.ObligationRequest::MAX_AMOUNT],
        ];
    }

    private const MESSAGES = ['ends_on.after' => 'El final tiene que ser posterior al inicio.'];

    private const ATTRIBUTES = [
        'project_id' => 'proyecto', 'currency' => 'moneda', 'name' => 'nombre', 'scope' => 'alcance', 'conditions' => 'condiciones',
        'starts_on' => 'inicio', 'ends_on' => 'final', 'billing_period' => 'forma de cobro', 'price' => 'precio', 'notes' => 'observaciones',
    ];

    private function done(string $message, RedirectResponse $response): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response;
    }
}
