<?php

namespace App\Http\Controllers\Projects;

use App\Enums\Priority;
use App\Enums\RequirementCategory;
use App\Enums\RequirementStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\CustomProject;
use App\Models\ProjectRequirement;
use App\Models\ProjectStage;
use App\Models\ProjectTask;
use App\Services\Projects\WorkService;
use App\Support\ProjectPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Requerimientos, etapas y tareas de un proyecto. Las rutas usan
 * scopeBindings: cada registro tiene que ser del proyecto de la URL.
 */
class WorkController extends Controller
{
    public function __construct(private WorkService $work) {}

    // ── Requerimientos ───────────────────────────────────────────────

    public function storeRequirement(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageRequirements', $project);
        $this->work->addRequirement($project, $this->requirement($request), $request->user());

        return $this->done('Requerimiento agregado.');
    }

    public function updateRequirement(Request $request, CustomProject $project, ProjectRequirement $requirement): RedirectResponse
    {
        Gate::authorize('manageRequirements', $project);

        return $this->done($this->work->updateRequirement($project, $requirement, $this->requirement($request))
            ? 'Requerimiento actualizado. Como cambió el texto, falta que el cliente lo apruebe de nuevo.'
            : 'Requerimiento actualizado.');
    }

    public function destroyRequirement(CustomProject $project, ProjectRequirement $requirement): RedirectResponse
    {
        Gate::authorize('manageRequirements', $project);
        $this->work->removeRequirement($project, $requirement);

        return $this->done('Requerimiento quitado.');
    }

    public function importRequirements(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageRequirements', $project);

        return $this->done("Requerimientos traídos: {$this->work->importRequirements($project, $request->user())}.");
    }

    // ── Etapas ───────────────────────────────────────────────────────

    public function defaultStages(CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->addDefaultStages($project);

        return $this->done('Etapas creadas.');
    }

    public function storeStage(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->addStage($project, $this->stageName($request));

        return $this->done('Etapa agregada.');
    }

    public function updateStage(Request $request, CustomProject $project, ProjectStage $stage): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->renameStage($project, $stage, $this->stageName($request));

        return $this->done('Etapa actualizada.');
    }

    public function moveStage(Request $request, CustomProject $project, ProjectStage $stage): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->moveStage($project, $stage, $request->validate(['direction' => ['required', Rule::in(['arriba', 'abajo'])]])['direction']);

        return back();
    }

    public function destroyStage(CustomProject $project, ProjectStage $stage): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->removeStage($project, $stage);

        return $this->done('Etapa quitada.');
    }

    // ── Tareas ───────────────────────────────────────────────────────

    public function storeTask(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->addTask($project, $this->task($request, $project), $request->user());

        return $this->done('Tarea agregada.');
    }

    public function updateTask(Request $request, CustomProject $project, ProjectTask $task): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->updateTask($project, $task, $this->task($request, $project, $task));

        return $this->done('Tarea actualizada.');
    }

    public function finishTask(CustomProject $project, ProjectTask $task): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->finishTask($project, $task);

        return $this->done('Tarea terminada.');
    }

    public function destroyTask(CustomProject $project, ProjectTask $task): RedirectResponse
    {
        Gate::authorize('manageTasks', $project);
        $this->work->removeTask($project, $task);

        return $this->done('Tarea quitada.');
    }

    // ── Validación ───────────────────────────────────────────────────

    /**
     * @return array<string, mixed>
     */
    private function requirement(Request $request): array
    {
        return $request->validate([
            'category' => ['required', Rule::enum(RequirementCategory::class)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'module' => ['nullable', 'string', 'max:100'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'status' => ['required', Rule::enum(RequirementStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'approved_on' => ['nullable', 'date', 'before_or_equal:today'],
        ], attributes: [
            'category' => 'clase', 'name' => 'nombre', 'description' => 'descripción', 'module' => 'módulo', 'priority' => 'prioridad',
            'status' => 'estado', 'notes' => 'observaciones', 'approved_on' => 'fecha de aprobación',
        ]);
    }

    private function stageName(Request $request): string
    {
        return $request->validate(['name' => ['required', 'string', 'max:80']], attributes: ['name' => 'nombre'])['name'];
    }

    /**
     * @return array<string, mixed>
     */
    private function task(Request $request, CustomProject $project, ?ProjectTask $task = null): array
    {
        return $request->validate([
            'stage_id' => ['required', 'integer', Rule::exists('project_stages', 'id')->where('project_id', $project->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'responsible_id' => ['nullable', Rule::in(array_column(ProjectPresenter::responsibleOptions($task?->responsible_id), 'value'))],
            'priority' => ['required', Rule::enum(Priority::class)],
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'starts_on' => ['nullable', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['due_on.after_or_equal' => 'La fecha límite no puede ser anterior al inicio.'], [
            'stage_id' => 'etapa', 'name' => 'nombre', 'description' => 'descripción', 'responsible_id' => 'responsable', 'priority' => 'prioridad',
            'status' => 'estado', 'progress' => 'avance', 'starts_on' => 'inicio', 'due_on' => 'fecha límite', 'notes' => 'observaciones',
        ]);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
