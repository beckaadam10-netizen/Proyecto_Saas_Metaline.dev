<?php

namespace App\Http\Controllers\Plans;

use App\Enums\BillingPeriod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plans\PlanPriceRequest;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Services\PlanPriceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Precios de un plan. No existe "editar": cada cambio registra un precio
 * nuevo y conserva el anterior.
 */
class PlanPriceController extends Controller
{
    public function __construct(private PlanPriceService $prices) {}

    public function store(PlanPriceRequest $request, Plan $plan): RedirectResponse
    {
        $this->prices->set(
            $plan,
            BillingPeriod::from($request->validated('billing_period')),
            (string) $request->validated('amount'),
            $request->validated('reason'),
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Precio registrado.']);

        return back();
    }

    /**
     * Cierra la vigencia del precio; no borra el registro.
     */
    public function retire(Plan $plan, PlanPrice $price): RedirectResponse
    {
        Gate::authorize('update', $plan);

        $this->prices->retire($plan, $price);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Precio retirado.']);

        return back();
    }
}
