<?php

namespace App\Http\Controllers\Billing;

use App\Enums\Currency;
use App\Enums\ObligationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\CancelObligationRequest;
use App\Http\Requests\Billing\ObligationIndexRequest;
use App\Http\Requests\Billing\ObligationRequest;
use App\Models\BillingDocument;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\MaintenanceContract;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Subscription;
use App\Services\Billing\ObligationService;
use App\Support\BillingPresenter;
use App\Support\DocumentPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cuentas por cobrar.
 */
class ObligationController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private ObligationService $obligations) {}

    public function index(ObligationIndexRequest $request): Response
    {
        Gate::authorize('viewAny', FinancialObligation::class);

        $filters = $request->filters();

        $obligations = FinancialObligation::query()
            ->with('client:id,trade_name')
            ->withPaid()
            ->search($filters['q'])
            ->when($filters['cliente'], fn ($query, $id) => $query->where('client_id', $id))
            ->when($filters['tipo'], fn ($query, $type) => $query->where('service_type', $type))
            ->when($filters['estado'], fn ($query, $status) => $query->inStatus(ObligationStatus::from($status)))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (FinancialObligation $obligation) => BillingPresenter::obligation($obligation));

        $user = $request->user();

        return Inertia::render('billing/obligations/index', [
            'obligations' => $obligations,
            'filters' => $filters,
            'totals' => $this->totals(),
            'statusCounts' => collect(ObligationStatus::cases())->mapWithKeys(fn (ObligationStatus $status) => [
                $status->value => FinancialObligation::query()->inStatus($status)->count(),
            ]),
            'options' => [
                'statuses' => ObligationStatus::options(),
                'serviceTypes' => ServiceType::options(),
                'clients' => Client::query()
                    ->whereIn('id', FinancialObligation::query()->select('client_id'))
                    ->orderBy('trade_name')->get(['id', 'trade_name'])
                    ->map(fn (Client $client) => ['value' => (string) $client->id, 'label' => $client->trade_name]),
            ],
            'can' => [
                'create' => $user->can('create', FinancialObligation::class),
                'registerPayment' => $user->can('create', Payment::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', FinancialObligation::class);

        $clients = BillingPresenter::clientOptions();
        $selected = (string) $request->integer('cliente');

        return Inertia::render('billing/obligations/create', [
            'clients' => $clients,
            'selectedClient' => in_array($selected, array_column($clients, 'value'), true) ? $selected : null,
            'options' => ['serviceTypes' => ServiceType::options(), 'currencies' => Currency::options()],
        ]);
    }

    public function store(ObligationRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $obligation = $this->obligations->create(Client::findOrFail($data['client_id']), $data, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cuenta {$obligation->code} registrada."]);

        return to_route('billing.obligations.show', $obligation);
    }

    public function show(Request $request, FinancialObligation $obligation): Response
    {
        Gate::authorize('view', $obligation);

        $obligation->load(['client:id,trade_name', 'source', 'creator:id,name', 'allocations.payment.method', 'allocations.payment.client:id,trade_name', 'allocations.refunds']);

        $audit = $obligation->auditLogs()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get();
        $user = $request->user();
        $open = $obligation->cancelled_at === null;

        return Inertia::render('billing/obligations/show', [
            'obligation' => [
                ...BillingPresenter::obligation($obligation),
                'description' => $obligation->description,
                'createdBy' => $obligation->creator?->name,
                'createdAt' => $obligation->created_at?->toIso8601String(),
                'origin' => match (true) {
                    $obligation->source instanceof Subscription => ['kind' => 'suscripcion', 'id' => $obligation->source->id, 'code' => $obligation->source->code],
                    $obligation->source instanceof CustomProject => ['kind' => 'proyecto', 'id' => $obligation->source->id, 'code' => $obligation->source->code],
                    $obligation->source instanceof MaintenanceContract => ['kind' => 'mantenimiento', 'id' => $obligation->source->id, 'code' => $obligation->source->code],
                    default => null,
                },
                // El que se generó solo no cambia de importe; uno vinculado, sí.
                'fixedAmount' => $obligation->source_key !== null,
            ],
            'payments' => $obligation->allocations
                ->sortByDesc('id')
                ->map(fn (PaymentAllocation $item) => [
                    ...BillingPresenter::payment($item->payment),
                    'applied' => (float) $item->amount,
                    'refunded' => (float) $item->amount - $item->netCents() / 100,
                    // Solo lo recibido baja el saldo.
                    'counts' => $item->payment->status->isReceived(),
                ])->values(),
            'pendingPayments' => $obligation->allocations
                ->filter(fn (PaymentAllocation $item) => $item->payment->status === PaymentStatus::Pending)
                ->count(),
            'documents' => DocumentPresenter::listFor(['obligation_id' => $obligation->id]),
            'history' => BillingPresenter::history($audit),
            'options' => ['serviceTypes' => ServiceType::options()],
            'can' => [
                'update' => $open && $user->can('update', $obligation),
                'cancel' => $open && $user->can('cancel', $obligation),
                'proforma' => $obligation->balanceCents() > 0 && $user->can('create', BillingDocument::class),
                'invoice' => $open && $user->can('create', BillingDocument::class),
                'registerPayment' => $obligation->balanceCents() > 0 && $user->can('create', Payment::class),
            ],
        ]);
    }

    public function update(ObligationRequest $request, FinancialObligation $obligation): RedirectResponse
    {
        $this->obligations->update($obligation, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cuenta actualizada.']);

        return back();
    }

    public function cancel(CancelObligationRequest $request, FinancialObligation $obligation): RedirectResponse
    {
        $this->obligations->cancel($obligation, $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => "Cuenta {$obligation->code} cancelada."]);

        return back();
    }

    /**
     * Pendiente y vencido por moneda: no se mezclan ni se convierten.
     *
     * @return list<array{currency: string, pending: float, overdue: float}>
     */
    private function totals(): array
    {
        return FinancialObligation::query()
            ->withPaid()
            ->open()
            ->get()
            ->groupBy(fn (FinancialObligation $item) => $item->currency->value)
            ->sortKeys()
            ->map(fn ($items, string $currency) => [
                'currency' => $currency,
                'pending' => $items->sum(fn (FinancialObligation $item) => $item->balanceCents()) / 100,
                'overdue' => $items->filter(fn (FinancialObligation $item) => $item->status() === ObligationStatus::Overdue)
                    ->sum(fn (FinancialObligation $item) => $item->balanceCents()) / 100,
            ])
            ->values()
            ->all();
    }
}
