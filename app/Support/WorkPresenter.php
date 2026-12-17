<?php

namespace App\Support;

use App\Enums\Priority;
use App\Enums\RequirementCategory;
use App\Enums\RequirementStatus;
use App\Enums\TaskStatus;
use App\Models\Attachment;
use App\Models\CustomProject;
use App\Models\ProjectDeliverable;
use App\Models\ProjectRequirement;
use App\Models\ProjectStage;
use App\Models\ProjectTask;
use App\Models\ProjectVersion;
use App\Services\Projects\WorkService;
use Illuminate\Support\Collection;

/**
 * Convierte el trabajo de un proyecto en los datos que recibe React.
 */
final class WorkPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function work(CustomProject $project): array
    {
        $stages = $project->stages()
            ->with(['tasks' => fn ($tasks) => $tasks->with('responsible:id,name')->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderBy('id')])
            ->orderBy('position')
            ->get();

        return [
            'requirements' => $project->requirements()->orderBy('module')->orderBy('id')->get()
                ->map(fn (ProjectRequirement $requirement) => self::requirement($requirement))->all(),
            'importable' => WorkService::importable($project)->count(),
            'progress' => self::progress($stages->pluck('tasks')->flatten()),
            'stages' => $stages->map(fn (ProjectStage $stage) => [
                'id' => $stage->id,
                'name' => $stage->name,
                'progress' => self::progress($stage->tasks),
                'tasks' => $stage->tasks->map(fn (ProjectTask $task) => self::task($task))->all(),
            ])->all(),
            'deliverables' => $project->deliverables()
                ->with(['versions' => fn ($versions) => $versions->with(['attachments', 'creator:id,name'])->latest('delivered_on')->latest('id')])
                ->orderBy('id')
                ->get()
                ->map(fn (ProjectDeliverable $deliverable) => [
                    'id' => $deliverable->id,
                    'name' => $deliverable->name,
                    'description' => $deliverable->description,
                    'versions' => $deliverable->versions->map(fn (ProjectVersion $version) => self::version($version))->all(),
                ])->all(),
            'options' => [
                'categories' => RequirementCategory::options(),
                'requirementStatuses' => RequirementStatus::options(),
                'priorities' => Priority::options(),
                'taskStatuses' => TaskStatus::options(),
                'responsibles' => ProjectPresenter::responsibleOptions(),
            ],
        ];
    }

    /**
     * Promedio real de las tareas, sin las canceladas. Sin tareas no hay
     * porcentaje que mostrar.
     *
     * @param  Collection<int, ProjectTask>  $tasks
     */
    private static function progress(Collection $tasks): ?int
    {
        $counted = $tasks->reject(fn (ProjectTask $task) => $task->status === TaskStatus::Cancelled);

        return $counted->isEmpty() ? null : (int) floor((float) $counted->avg('progress'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function requirement(ProjectRequirement $requirement): array
    {
        return [
            'id' => $requirement->id,
            'category' => $requirement->category->value,
            'categoryLabel' => $requirement->category->label(),
            'name' => $requirement->name,
            'description' => $requirement->description,
            'module' => $requirement->module,
            'priority' => $requirement->priority->value,
            'priorityLabel' => $requirement->priority->label(),
            'status' => $requirement->status->value,
            'statusLabel' => $requirement->status->label(),
            'notes' => $requirement->notes,
            'approvedOn' => $requirement->approved_on?->toDateString(),
            'createdOn' => $requirement->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function task(ProjectTask $task): array
    {
        return [
            'id' => $task->id,
            'stageId' => $task->stage_id,
            'name' => $task->name,
            'description' => $task->description,
            'responsibleId' => $task->responsible_id !== null ? (string) $task->responsible_id : null,
            'responsible' => $task->responsible?->name,
            'priority' => $task->priority->value,
            'priorityLabel' => $task->priority->label(),
            'status' => $task->status->value,
            'statusLabel' => $task->status->label(),
            'progress' => $task->progress,
            'startsOn' => $task->starts_on?->toDateString(),
            'dueOn' => $task->due_on?->toDateString(),
            'isLate' => $task->isLate(),
            'notes' => $task->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function version(ProjectVersion $version): array
    {
        return [
            'id' => $version->id,
            'number' => $version->number,
            'deliveredOn' => $version->delivered_on->toDateString(),
            'documentation' => $version->documentation,
            'notes' => $version->notes,
            'status' => $version->status->value,
            'statusLabel' => $version->status->label(),
            'decidedOn' => $version->decided_on?->toDateString(),
            'decisionNote' => $version->decision_note,
            'createdBy' => $version->creator?->name,
            'files' => $version->attachments->map(fn (Attachment $file) => [
                'id' => $file->id,
                'name' => $file->original_name,
                'size' => $file->size,
            ])->all(),
        ];
    }
}
