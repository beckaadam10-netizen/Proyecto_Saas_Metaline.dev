<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\ApplyCreditRequest;
use App\Http\Requests\Billing\RefundRequest;
use App\Http\Requests\Billing\RejectPaymentRequest;
use App\Http\Requests\Billing\VoidPaymentRequest;
use App\Models\Payment;
use App\Services\Billing\PaymentService;
use App\Services\Subscriptions\SubscriptionChargeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Confirmar, rechazar, anular, reembolsar y aplicar el saldo a favor.
 */
class PaymentStateController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function confirm(Request $request, Payment $payment, SubscriptionChargeService $charges): RedirectResponse
    {
        Gate::authorize('confirm', $payment);

        $this->payments->confirm($payment, $request->user());

        $ready = $charges->readyAfter($payment);

        return $this->done("Pago {$payment->code} confirmado.".match (count($ready)) {
            0 => '',
            1 => " {$ready[0]} está pagada: ya puedes registrar su período.",
            default => ' Ya puedes registrar el período de '.implode(', ', $ready).'.',
        });
    }

    public function reject(RejectPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->reject($payment, $request->validated('reason'));

        return $this->done("Pago {$payment->code} rechazado.");
    }

    public function void(VoidPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->void($payment, $request->validated('reason'), $request->user());

        return $this->done("Pago {$payment->code} anulado.");
    }

    public function refund(RefundRequest $request, Payment $payment): RedirectResponse
    {
        $data = $request->validated();

        $this->payments->refund($payment, $data, $data['submission_id'], $request->user());

        return $this->done('Reembolso registrado.');
    }

    public function applyCredit(ApplyCreditRequest $request, Payment $payment): RedirectResponse
    {
        $this->payments->applyCredit($payment, $request->validated('allocations') ?? [], $request->user());

        return $this->done('Saldo a favor aplicado.');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
