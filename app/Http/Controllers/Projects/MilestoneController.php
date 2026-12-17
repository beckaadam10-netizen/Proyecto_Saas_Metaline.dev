<?php

namespace App\Http\Controllers\Projects;

use App\Enums\MilestoneKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\ObligationRequest;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\ProjectMilestone;
use App\Services\Projects\MilestoneService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Plan de cobros de un proyecto. Las rutas usan scopeBindings: el cobro
 * tiene que ser del proyecto de la URL.
 */
class MilestoneController extends Controller
{
    private const ATTRIBUTES = [
        'kind' => 'tipo', 'name' => 'concepto', 'amount' => 'importe', 'due_on' => 'fecha de vencimiento',
        'preset' => 'plan', 'obligation_id' => 'cuenta',
    ];

    public function __construct(private MilestoneService $milestones) {}

    public function store(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageCharges', $project);
        $this->milestones->add($project, $this->validated($request), $request->user());

        return $this->done('Cobro agregado al plan.');
    }

    public function preset(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageCharges', $project);
        $data = $request->validate(['preset' => ['required', Rule::in(array_keys(MilestoneService::PRESETS))]], attributes: self::ATTRIBUTES);
        $this->milestones->addPreset($project, (string) $data['preset'], $request->user());

        return $this->done('Plan de cobros creado.');
    }

    public function update(Request $request, CustomProject $project, ProjectMilestone $milestone): RedirectResponse
    {
        Gate::authorize('manageCharges', $project);
        $this->milestones->update($project, $milestone, $this->validated($request));

        return $this->done('Cobro actualizado.');
    }

    public function destroy(CustomProject $project, ProjectMilestone $milestone): RedirectResponse
    {
        Gate::authorize('manageCharges', $project);
        $this->milestones->remove($project, $milestone);

        return $this->done('Cobro quitado del plan.');
    }

    public function charge(Request $request, CustomProject $project, ProjectMilestone $milestone): RedirectResponse
    {
        Gate::authorize('manageCharges', $project);
        $data = $request->validate(
            ['due_on' => ['required', 'date', 'after_or_equal:today']],
            ['due_on.after_or_equal' => 'El vencimiento no puede ser anterior a hoy.'],
            self::ATTRIBUTES,
        );
        $obligation = $this->milestones->charge($project, $milestone, $data['due_on'], $request->user());

        return $this->done("Cuenta {$obligation->code} generada.");
    }

    public function link(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageCharges', $project);
        $data = $request->validate([
            'obligation_id' => ['required', 'integer', Rule::exists('financial_obligations', 'id')],
            'kind' => ['required', Rule::enum(MilestoneKind::class)],
        ], attributes: self::ATTRIBUTES);
        $obligation = FinancialObligation::findOrFail($data['obligation_id']);
        $this->milestones->link($project, $obligation, MilestoneKind::from($data['kind']), $request->user());

        return $this->done("Cuenta {$obligation->code} vinculada.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'kind' => ['required', Rule::enum(MilestoneKind::class)],
            'name' => ['required', 'string', 'max:120'],
            'amount' => ObligationRequest::amount(),
            'due_on' => ['nullable', 'date'],
        ], attributes: self::ATTRIBUTES);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
