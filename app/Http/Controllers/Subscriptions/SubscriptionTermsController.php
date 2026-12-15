<?php

namespace App\Http\Controllers\Subscriptions;

use App\Enums\BillingPeriod;
use App\Enums\SubscriptionTermsStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\AdjustLimitsRequest;
use App\Http\Requests\Subscriptions\ChangePlanRequest;
use App\Http\Requests\Subscriptions\ChangePriceRequest;
use App\Http\Requests\Subscriptions\ConfirmReductionRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionHistory;
use App\Models\SubscriptionLimit;
use App\Services\Subscriptions\SubscriptionTermsService;
use App\Support\SubscriptionPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cambios en lo contratado: plan, precio y límites.
 */
class SubscriptionTermsController extends Controller
{
    public function __construct(private SubscriptionTermsService $terms) {}

    public function editPlan(Subscription $subscription): Response
    {
        Gate::authorize('manage', $subscription);

        $subscription->load(['client:id,trade_name', 'product:id,name', 'currentTerms', 'scheduledTerms']);

        return Inertia::render('subscriptions/change-plan', [
            'subscription' => SubscriptionPresenter::detail($subscription),
            'limits' => $subscription->limits->map(fn (SubscriptionLimit $limit) => SubscriptionPresenter::limit($limit))->values(),
            'plans' => SubscriptionPresenter::offeredPlans($subscription->product_id),
        ]);
    }

    public function changePlan(ChangePlanRequest $request, Subscription $subscription): RedirectResponse
    {
        $data = $request->validated();

        $history = $this->terms->changePlan(
            $subscription,
            Plan::findOrFail($data['plan_id']),
            BillingPeriod::from($data['billing_period']),
            (string) $data['price'],
            $data['price_reason'] ?? null,
            $data['reason'],
            $request->user(),
        );

        $this->flash($this->outcome($history));

        return to_route('subscriptions.show', $subscription);
    }

    public function changePrice(ChangePriceRequest $request, Subscription $subscription): RedirectResponse
    {
        $history = $this->terms->changePrice($subscription, (string) $request->validated('price'), $request->validated('reason'), $request->user());

        $this->flash($this->outcome($history));

        return back();
    }

    public function adjustLimits(AdjustLimitsRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->terms->adjustLimits($subscription, $request->limits(), $request->validated('reason'), $request->user());

        $this->flash('Límites ajustados. Las reducciones quedan pendientes de confirmar.');

        return back();
    }

    public function confirmReduction(ConfirmReductionRequest $request, Subscription $subscription, SubscriptionLimit $limit): RedirectResponse
    {
        $this->terms->confirmReduction($subscription, $limit, (string) $request->validated('usage'));

        $this->flash('Reducción aplicada.');

        return back();
    }

    public function discard(Subscription $subscription): RedirectResponse
    {
        Gate::authorize('manage', $subscription);

        $this->terms->discardScheduled($subscription);

        $this->flash('Cambio programado anulado.');

        return back();
    }

    private function outcome(SubscriptionHistory $history): string
    {
        return match (true) {
            $history->status === SubscriptionTermsStatus::Current => 'Cambio aplicado.',
            $history->effective_on === null => 'Cambio programado para la próxima renovación.',
            default => "Cambio programado para la renovación del {$history->effective_on->format('d/m/Y')}.",
        };
    }

    private function flash(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
