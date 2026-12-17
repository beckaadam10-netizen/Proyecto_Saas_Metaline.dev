<?php

namespace App\Http\Controllers\Billing;

use App\Enums\Currency;
use App\Enums\PaymentStatus;
use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\PaymentIndexRequest;
use App\Http\Requests\Billing\PaymentRequest;
use App\Models\BillingDocument;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\Billing\DocumentService;
use App\Services\Billing\PaymentAttachmentService;
use App\Services\Billing\PaymentService;
use App\Support\BillingPresenter;
use App\Support\DocumentPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pagos recibidos: listado, registro, corrección y detalle. Confirmar,
 * anular y reembolsar están en PaymentStateController.
 */
class PaymentController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private PaymentService $payments) {}

    public function index(PaymentIndexRequest $request): Response
    {
        Gate::authorize('viewAny', Payment::class);

        $filters = $request->filters();

        $payments = Payment::query()
            ->with(['client:id,trade_name', 'method:id,name'])
            ->search($filters['q'])
            ->when($filters['cliente'], fn ($query, $id) => $query->where('client_id', $id))
            ->when($filters['metodo'], fn ($query, $id) => $query->where('payment_method_id', $id))
            ->when($filters['estado'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['desde'], fn ($query, $date) => $query->whereDate('paid_on', '>=', $date))
            ->when($filters['hasta'], fn ($query, $date) => $query->whereDate('paid_on', '<=', $date))
            ->latest('paid_on')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Payment $payment) => BillingPresenter::payment($payment));

        $counts = Payment::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('billing/payments/index', [
            'payments' => $payments,
            'filters' => $filters,
            'statusCounts' => collect(PaymentStatus::cases())
                ->mapWithKeys(fn (PaymentStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'options' => [
                'statuses' => PaymentStatus::options(),
                'clients' => Client::query()
                    ->whereIn('id', Payment::query()->select('client_id'))
                    ->orderBy('trade_name')->get(['id', 'trade_name'])
                    ->map(fn (Client $client) => ['value' => (string) $client->id, 'label' => $client->trade_name]),
                'methods' => PaymentMethod::query()->orderBy('name')->get(['id', 'name'])
                    ->map(fn (PaymentMethod $method) => ['value' => (string) $method->id, 'label' => $method->name]),
            ],
            'can' => ['create' => $request->user()->can('create', Payment::class)],
        ]);
    }

    /**
     * ?cliente= carga sus cuentas pendientes; ?cuenta= además la aplica.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Payment::class);

        $obligation = $request->integer('cuenta') > 0
            ? FinancialObligation::query()->find($request->integer('cuenta'))
            : null;
        $client = Client::query()->find($obligation !== null ? $obligation->client_id : $request->integer('cliente'));

        return Inertia::render('billing/payments/create', [
            ...$this->formData($client),
            'selectedObligation' => $obligation?->id,
            'submissionId' => (string) Str::uuid(),
        ]);
    }

    public function store(PaymentRequest $request, PaymentAttachmentService $attachments): RedirectResponse
    {
        $data = $request->validated();

        $payment = $this->payments->register((int) $data['client_id'], $data, $request->allocations(), $data['submission_id'], $request->user());

        // Si el formulario se envió dos veces, el comprobante ya está.
        if ($request->file('file') !== null && $payment->wasRecentlyCreated) {
            $attachments->attach($payment, $request->file('file'), $request->user());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Pago {$payment->code} registrado. Falta confirmarlo."]);

        return to_route('billing.payments.show', $payment);
    }

    public function show(Request $request, Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        $payment->load([
            'client:id,trade_name', 'method', 'registrar:id,name', 'confirmer:id,name', 'movements', 'attachments.uploader:id,name',
            'allocations.obligation', 'allocations.refunds',
            'refunds' => fn ($query) => $query->with(['method', 'creator:id,name', 'allocation.obligation'])->latest('id'),
        ]);

        $audit = $payment->auditLogs()->with('user:id,name')->latest('created_at')->latest('id')->limit(100)->get();
        $user = $request->user();
        $pending = $payment->status === PaymentStatus::Pending;
        $hasCredit = $payment->creditCents() > 0;

        return Inertia::render('billing/payments/show', [
            'payment' => BillingPresenter::paymentDetail($payment),
            'movements' => $payment->movements->map(fn (FinancialMovement $movement) => BillingPresenter::movement($movement))->values(),
            // Para aplicar el saldo a favor: solo cuentas en la misma moneda.
            'openObligations' => $hasCredit
                ? collect(BillingPresenter::openObligations($payment->client_id))->where('currency', $payment->currency->value)->values()
                : [],
            'methods' => BillingPresenter::methodOptions(),
            'submissionId' => (string) Str::uuid(),
            'documents' => DocumentPresenter::listFor(['payment_id' => $payment->id]),
            'history' => BillingPresenter::history($audit),
            'can' => [
                'update' => $pending && $user->can('update', $payment),
                'confirm' => $pending && $user->can('confirm', $payment),
                'void' => $payment->status === PaymentStatus::Confirmed && $user->can('reverse', $payment),
                'refund' => in_array($payment->status, [PaymentStatus::Confirmed, PaymentStatus::PartiallyRefunded], true) && $user->can('reverse', $payment),
                'attach' => PaymentAttachmentService::accepts($payment) && $user->can('update', $payment),
                'receipt' => DocumentService::allowsReceipt($payment) && $user->can('create', BillingDocument::class)
                    && BillingDocument::query()->where('live_key', "recibo:{$payment->id}")->doesntExist(),
                'invoice' => DocumentService::allowsReceipt($payment) && $user->can('create', BillingDocument::class),
                'applyCredit' => $hasCredit && $user->can('update', $payment),
            ],
        ]);
    }

    public function edit(Payment $payment): Response
    {
        Gate::authorize('update', $payment);

        if ($payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages(['record' => 'Solo se puede corregir un pago Pendiente.'])
                ->redirectTo(route('billing.payments.show', $payment));
        }

        return Inertia::render('billing/payments/edit', [
            ...$this->formData($payment->client, $payment->payment_method_id),
            'payment' => [
                'id' => $payment->id,
                'code' => $payment->code,
                'payment_method_id' => (string) $payment->payment_method_id,
                'service_type' => $payment->service_type->value,
                'concept' => $payment->concept,
                'description' => $payment->description ?? '',
                'currency' => $payment->currency->value,
                'amount' => $payment->amount,
                'paid_on' => $payment->paid_on->toDateString(),
                'reference' => $payment->reference ?? '',
                'notes' => $payment->notes ?? '',
                'allocations' => (object) $payment->allocations()->pluck('amount', 'obligation_id')->all(),
            ],
        ]);
    }

    public function update(PaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->update($payment, $request->validated(), $request->allocations(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pago corregido.']);

        return to_route('billing.payments.show', $payment);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Client $client, ?int $methodId = null): array
    {
        return [
            'clients' => BillingPresenter::clientOptions(),
            'client' => $client ? ['id' => $client->id, 'name' => $client->trade_name] : null,
            'obligations' => $client ? BillingPresenter::openObligations($client->id) : [],
            'methods' => BillingPresenter::methodOptions($methodId),
            'options' => ['serviceTypes' => ServiceType::options(), 'currencies' => Currency::options()],
        ];
    }
}
