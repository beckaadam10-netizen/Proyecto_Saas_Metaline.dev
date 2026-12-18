<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\CostCategory;
use App\Enums\CostStatus;
use App\Enums\Currency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\CostRequest;
use App\Models\InfrastructureCost;
use App\Models\InfrastructureCostPayment;
use App\Models\InfrastructureProvider;
use App\Rules\WithoutSecrets;
use App\Services\Infrastructure\CostReport;
use App\Services\Infrastructure\CostService;
use App\Support\CostPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lo que cuesta la infraestructura: estimado y pagado.
 */
class CostController extends Controller
{
    public function __construct(private CostService $costs) {}

    public function index(Request $request, CostReport $report): Response
    {
        Gate::authorize('viewAny', InfrastructureCost::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(CostStatus::class)],
            'servicio' => ['nullable', Rule::enum(CostCategory::class)],
            'proveedor' => ['nullable', 'integer'],
            'vencen' => ['nullable', Rule::in(['1'])],
            'anio' => ['nullable', 'integer', 'min:2000', 'max:'.(today()->year + 1)],
        ]);

        $query = InfrastructureCost::query()
            ->search($filters['q'] ?? null)
            ->when($filters['servicio'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['proveedor'] ?? null, fn ($query, int $id) => $query->where('provider_id', $id));
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $first = InfrastructureCostPayment::query()->valid()->min('paid_on');

        return Inertia::render('infrastructure/costs/index', [
            'costs' => (clone $query)
                ->with(CostPresenter::WITH)
                ->when($filters['estado'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->when($filters['vencen'] ?? null, fn ($query) => $query->dueSoon())
                ->orderByRaw("CASE status WHEN 'activo' THEN 0 WHEN 'pausado' THEN 1 ELSE 2 END")
                ->orderByRaw('CASE WHEN next_due_on IS NULL THEN 1 ELSE 0 END')
                ->orderBy('next_due_on')->orderBy('name')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (InfrastructureCost $cost) => CostPresenter::cost($cost)),
            'filters' => [
                'q' => $filters['q'] ?? null,
                'estado' => $filters['estado'] ?? null,
                'servicio' => $filters['servicio'] ?? null,
                'proveedor' => $filters['proveedor'] ?? null,
                'vencen' => $filters['vencen'] ?? null,
                'anio' => $filters['anio'] ?? null,
            ],
            'statusCounts' => collect(CostStatus::cases())->mapWithKeys(fn (CostStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'dueSoon' => InfrastructureCost::query()->dueSoon()->count(),
            'report' => $report->for((int) ($filters['anio'] ?? today()->year)),
            'years' => range(today()->year, $first ? (int) substr((string) $first, 0, 4) : today()->year),
            'options' => [
                'statuses' => CostStatus::options(),
                'categories' => CostCategory::options(),
                'providers' => InfrastructureProvider::query()->whereHas('costs')->orderBy('name')->get(['id', 'name'])
                    ->map(fn (InfrastructureProvider $provider) => ['value' => (string) $provider->id, 'label' => $provider->name]),
            ],
            'form' => CostPresenter::form(),
        ]);
    }

    public function store(CostRequest $request): RedirectResponse
    {
        $cost = $this->costs->create($request->validated(), $request->user());

        return $this->done("{$cost->name} registrado.", to_route('infrastructure.costs.show', $cost));
    }

    public function show(Request $request, InfrastructureCost $cost): Response
    {
        Gate::authorize('view', $cost);

        $cost->load([
            ...CostPresenter::WITH, 'creator:id,name',
            'payments' => fn ($query) => $query->with(['creator:id,name', 'voider:id,name'])->latest('paid_on')->latest('id'),
        ]);

        return Inertia::render('infrastructure/costs/show', [
            'cost' => CostPresenter::detail($cost),
            'history' => CostPresenter::history($cost->auditLogs()->with('user:id,name')->latest('id')->get()),
            'statuses' => CostStatus::options(),
            'form' => CostPresenter::form(),
            'can' => [
                'pay' => $cost->status !== CostStatus::Ended,
                'delete' => $request->user()->can('delete', $cost),
            ],
        ]);
    }

    public function update(CostRequest $request, InfrastructureCost $cost): RedirectResponse
    {
        $this->costs->update($cost, $request->validated());

        return $this->done('Costo actualizado.');
    }

    public function status(Request $request, InfrastructureCost $cost): RedirectResponse
    {
        Gate::authorize('update', $cost);

        $data = $request->validate([
            'status' => ['required', Rule::enum(CostStatus::class)],
            'note' => ['nullable', 'string', 'max:230', new WithoutSecrets],
        ], [], ['status' => 'estado', 'note' => 'motivo']);

        $status = CostStatus::from($data['status']);
        $this->costs->changeStatus($cost, $status, $data['note'] ?? null);

        return $this->done("El costo pasó a {$status->label()}.");
    }

    public function pay(Request $request, InfrastructureCost $cost): RedirectResponse
    {
        Gate::authorize('update', $cost);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999', 'decimal:0,2'],
            'currency' => ['required', Rule::enum(Currency::class)],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:80', new WithoutSecrets],
            'notes' => ['nullable', 'string', 'max:255', new WithoutSecrets],
        ], [], ['amount' => 'importe', 'currency' => 'moneda', 'paid_on' => 'fecha de pago', 'reference' => 'referencia', 'notes' => 'observaciones']);

        $this->costs->pay($cost, $data, $request->user());

        return $this->done('Pago registrado.');
    }

    public function voidPayment(Request $request, InfrastructureCost $cost, InfrastructureCostPayment $payment): RedirectResponse
    {
        Gate::authorize('update', $cost);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:230', new WithoutSecrets],
            'password' => ['required', 'current_password'],
        ], [], ['reason' => 'motivo', 'password' => 'contraseña']);

        $this->costs->voidPayment($cost, $payment, $data['reason'], $request->user());

        return $this->done('Pago anulado.');
    }

    public function destroy(InfrastructureCost $cost): RedirectResponse
    {
        Gate::authorize('delete', $cost);

        $this->costs->delete($cost);

        return $this->done("{$cost->name} eliminado.", to_route('infrastructure.costs.index'));
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
