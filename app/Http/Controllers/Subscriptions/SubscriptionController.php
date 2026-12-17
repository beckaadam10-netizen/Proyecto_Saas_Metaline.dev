<?php

namespace App\Http\Controllers\Subscriptions;

use App\Enums\BillingPeriod;
use App\Enums\ClientStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\StoreSubscriptionRequest;
use App\Http\Requests\Subscriptions\SubscriptionIndexRequest;
use App\Http\Requests\Subscriptions\UpdateSubscriptionRequest;
use App\Models\Client;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\SaasProduct;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionChargeService;
use App\Services\Subscriptions\SubscriptionService;
use App\Support\SubscriptionPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Suscripciones: listado, contratación, detalle y datos editables. Los
 * cambios de estado, períodos y condiciones tienen su propio controlador.
 */
class SubscriptionController extends Controller
{
    public const PER_PAGE = 20;

    public function __construct(private SubscriptionService $subscriptions) {}

    public function index(SubscriptionIndexRequest $request): Response
    {
        $filters = $request->filters();

        $subscriptions = Subscription::query()
            ->with(['client:id,trade_name', 'product:id,name', 'currentTerms'])
            ->search($filters['q'])
            ->when($filters['cliente'], fn ($query, $id) => $query->where('client_id', $id))
            ->when($filters['producto'], fn ($query, $id) => $query->where('product_id', $id))
            ->when($filters['plan'], fn ($query, $id) => $query->where('plan_id', $id))
            ->when($filters['estado'], fn ($query, $status) => $query->where('status', $status))
            ->when($filters['vencimiento'] === 'proximas', fn ($query) => $query
                ->endingWithin(config('subscriptions.renewal_window_days'))
                ->orderBy('period_ends_on'))
            ->when($filters['vencimiento'] === 'atencion', fn ($query) => $query
                ->whereIn('status', [SubscriptionStatus::Grace->value, SubscriptionStatus::Expired->value])
                ->orderBy('period_ends_on'))
            ->when($filters['vencimiento'] === 'pagadas', fn ($query) => $query->paidAhead())
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (Subscription $subscription) => SubscriptionPresenter::listItem($subscription));

        $statusCounts = Subscription::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $option = fn ($item) => ['value' => (string) $item->id, 'label' => $item->trade_name ?? $item->name];

        return Inertia::render('subscriptions/index', [
            'subscriptions' => $subscriptions,
            'filters' => $filters,
            'statusCounts' => collect(SubscriptionStatus::cases())
                ->mapWithKeys(fn (SubscriptionStatus $status) => [$status->value => (int) ($statusCounts[$status->value] ?? 0)]),
            // Solo lo que tiene suscripciones: filtrar por otra cosa no daría nada.
            'options' => [
                'statuses' => SubscriptionStatus::options(),
                'clients' => Client::query()
                    ->whereIn('id', Subscription::query()->select('client_id'))
                    ->orderBy('trade_name')->get(['id', 'trade_name'])->map($option),
                'products' => SaasProduct::query()
                    ->whereIn('id', Subscription::query()->select('product_id'))
                    ->orderBy('name')->get(['id', 'name'])->map($option),
                'plans' => Plan::query()
                    ->whereIn('id', Subscription::query()->select('plan_id'))
                    ->orderBy('name')->get(['id', 'name'])->map($option),
            ],
            'can' => ['create' => $request->user()->can('create', Subscription::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Subscription::class);

        $clients = Client::query()
            ->where('status', ClientStatus::Active->value)
            ->orderBy('trade_name')
            ->get(['id', 'code', 'trade_name']);
        $selected = $request->integer('cliente');

        return Inertia::render('subscriptions/create', [
            'clients' => $clients->map(fn (Client $client) => [
                'value' => (string) $client->id,
                'label' => "{$client->trade_name} ({$client->code})",
                'name' => $client->trade_name,
            ]),
            'plans' => SubscriptionPresenter::offeredPlans(),
            'selectedClient' => $clients->contains('id', $selected) ? (string) $selected : null,
            'graceDays' => config('subscriptions.grace_days'),
            'maxGraceDays' => config('subscriptions.max_grace_days'),
        ]);
    }

    public function store(StoreSubscriptionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $subscription = $this->subscriptions->create(
            Client::findOrFail($data['client_id']),
            Plan::findOrFail($data['plan_id']),
            BillingPeriod::from($data['billing_period']),
            $data,
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Suscripción {$subscription->code} registrada."]);

        return to_route('subscriptions.show', $subscription);
    }

    public function show(Request $request, Subscription $subscription, SubscriptionChargeService $charges): Response
    {
        Gate::authorize('view', $subscription);

        $subscription->load([
            'client:id,trade_name', 'product:id,name', 'creator:id,name', 'limits',
            'currentTerms.author:id,name', 'scheduledTerms.author:id,name',
            'histories' => fn ($query) => $query->with('author:id,name')->latest('version'),
            'renewals' => fn ($query) => $query->with(['confirmedBy:id,name', 'obligation' => fn ($obligation) => $obligation->withPaid()])->latest('number'),
            'events' => fn ($query) => $query->latest('sequence')->limit(50),
        ]);

        $audit = $subscription->auditLogs()
            ->with('user:id,name')
            ->latest('created_at')
            ->latest('id')
            ->limit(100)
            ->get();

        // Soporte ve la suscripción, pero no su información de cobros.
        $seesBilling = $request->user()->can('viewAny', FinancialObligation::class);
        $next = $charges->next($subscription);

        return Inertia::render('subscriptions/show', [
            'subscription' => SubscriptionPresenter::detail($subscription),
            'limits' => $subscription->limits->map(fn ($limit) => SubscriptionPresenter::limit($limit))->values(),
            'renewals' => $subscription->renewals->map(fn ($renewal) => SubscriptionPresenter::renewal($renewal, $seesBilling))->values(),
            'versions' => $subscription->histories->map(fn ($history) => SubscriptionPresenter::history($history))->values(),
            'events' => $subscription->events->map(fn ($event) => SubscriptionPresenter::event($event))->values(),
            'history' => SubscriptionPresenter::auditTrail($audit),
            'maxGraceDays' => config('subscriptions.max_grace_days'),
            'charge' => $seesBilling && $next !== null ? SubscriptionPresenter::charge($next) : null,
            'can' => [
                'manage' => $request->user()->can('manage', $subscription),
                'authorizeUnpaid' => $request->user()->can('authorizeUnpaid', $subscription),
                'generateCharge' => $request->user()->can('manage', $subscription) && $charges->canGenerate($subscription, $next),
                'registerPayment' => $request->user()->can('create', Payment::class),
            ],
        ]);
    }

    public function update(UpdateSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->subscriptions->updateDetails($subscription, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Datos de la suscripción actualizados.']);

        return back();
    }
}
