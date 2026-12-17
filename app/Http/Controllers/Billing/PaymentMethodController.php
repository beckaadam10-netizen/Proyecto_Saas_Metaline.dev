<?php

namespace App\Http\Controllers\Billing;

use App\Enums\PaymentMethodType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\PaymentMethodRequest;
use App\Models\PaymentMethod;
use App\Services\Billing\PaymentMethodService;
use App\Support\BillingPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catálogo de métodos de pago.
 */
class PaymentMethodController extends Controller
{
    public function __construct(private PaymentMethodService $methods) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', PaymentMethod::class);

        return Inertia::render('billing/methods', [
            'methods' => PaymentMethod::query()->orderByDesc('is_active')->orderBy('name')->get()
                ->map(fn (PaymentMethod $method) => BillingPresenter::method($method)),
            'types' => PaymentMethodType::options(),
            'can' => ['manage' => $request->user()->can('create', PaymentMethod::class)],
        ]);
    }

    public function store(PaymentMethodRequest $request): RedirectResponse
    {
        $this->methods->create($request->validated());

        return $this->done('Método de pago creado.');
    }

    public function storeDefaults(): RedirectResponse
    {
        Gate::authorize('create', PaymentMethod::class);

        $this->methods->createDefaults();

        return $this->done('Métodos habituales creados.');
    }

    public function update(PaymentMethodRequest $request, PaymentMethod $method): RedirectResponse
    {
        $this->methods->update($method, $request->validated());

        return $this->done('Método de pago actualizado.');
    }

    public function toggle(Request $request, PaymentMethod $method): RedirectResponse
    {
        Gate::authorize('update', $method);

        $active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $this->methods->update($method, ['is_active' => (bool) $active]);

        return $this->done($active ? 'Método activado.' : 'Método desactivado.');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
