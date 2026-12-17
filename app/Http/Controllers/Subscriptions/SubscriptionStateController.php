<?php

namespace App\Http\Controllers\Subscriptions;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscriptions\ActivateSubscriptionRequest;
use App\Http\Requests\Subscriptions\BackingRules;
use App\Http\Requests\Subscriptions\CancelSubscriptionRequest;
use App\Http\Requests\Subscriptions\RenewSubscriptionRequest;
use App\Http\Requests\Subscriptions\SubscriptionReasonRequest;
use App\Models\Subscription;
use App\Services\Subscriptions\SubscriptionChargeService;
use App\Services\Subscriptions\SubscriptionEngine;
use App\Services\Subscriptions\SubscriptionRenewalService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Activar, renovar, suspender, reactivar y cancelar.
 */
class SubscriptionStateController extends Controller
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private SubscriptionRenewalService $renewals,
    ) {}

    public function activate(ActivateSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $data = $request->validated();
        $renewal = $this->renewals->activate($subscription, $data['starts_on'], BackingRules::authorization($data), $request->user());

        return $this->done("Suscripción activada hasta el {$renewal->ends_on->format('d/m/Y')}.");
    }

    public function renew(RenewSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $data = $request->validated();
        $renewal = $this->renewals->renew($subscription, $data['expected_end'], $data['starts_on'] ?? null, BackingRules::authorization($data), $request->user());

        return $this->done("Suscripción renovada hasta el {$renewal->ends_on->format('d/m/Y')}.");
    }

    /**
     * Genera antes de tiempo, o después de cancelarla, la cuenta del próximo
     * período.
     */
    public function charge(Request $request, Subscription $subscription, SubscriptionEngine $engine, SubscriptionChargeService $charges): RedirectResponse
    {
        Gate::authorize('manage', $subscription);

        $obligation = $engine->locked($subscription, fn () => $charges->regenerate($subscription, $request->user()));

        return $this->done("Cobro {$obligation->code} generado.");
    }

    public function suspend(SubscriptionReasonRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->subscriptions->suspend($subscription, $request->validated('reason'));

        return $this->done('Suscripción suspendida.');
    }

    public function reactivate(Subscription $subscription): RedirectResponse
    {
        Gate::authorize('manage', $subscription);

        $this->subscriptions->reactivate($subscription, null);

        return $this->done('Suscripción reactivada.');
    }

    public function cancel(CancelSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->subscriptions->cancel($subscription, $request->validated('reason'));

        return $this->done('Suscripción cancelada.');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
