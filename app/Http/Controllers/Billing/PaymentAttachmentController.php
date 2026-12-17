<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\AttachmentRequest;
use App\Models\Attachment;
use App\Models\Payment;
use App\Services\AttachmentStorage;
use App\Services\Billing\PaymentAttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Comprobantes de los pagos. Las rutas usan scopeBindings: el archivo tiene
 * que pertenecer al pago de la URL.
 */
class PaymentAttachmentController extends Controller
{
    public function __construct(private PaymentAttachmentService $attachments) {}

    public function store(AttachmentRequest $request, Payment $payment): RedirectResponse
    {
        $this->attachments->attach($payment, $request->file('file'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comprobante adjuntado.']);

        return back();
    }

    public function show(Payment $payment, Attachment $attachment, AttachmentStorage $storage): StreamedResponse
    {
        Gate::authorize('view', $payment);

        return $storage->response($attachment);
    }

    public function destroy(Payment $payment, Attachment $attachment): RedirectResponse
    {
        Gate::authorize('update', $payment);

        $this->attachments->remove($payment, $attachment);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Comprobante quitado.']);

        return back();
    }
}
