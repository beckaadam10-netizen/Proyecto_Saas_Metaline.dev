<?php

namespace App\Services\Projects;

use App\Enums\Priority;
use App\Enums\QuotationStatus;
use App\Enums\RequirementCategory;
use App\Enums\RequirementStatus;
use App\Enums\TaskStatus;
use App\Models\CustomProject;
use App\Models\ProjectQuotationItem;
use App\Models\ProjectRequirement;
use App\Models\ProjectStage;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Projects\Concerns\ModifiesProject;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Requerimientos, etapas y tareas. Cada cambio queda en el historial del
 * proyecto.
 */
class WorkService
{
    use ModifiesProject;

    public const DEFAULT_STAGES = ['Análisis', 'Diseño', 'Desarrollo', 'Pruebas', 'Implementación', 'Entrega'];

    public function __construct(private AuditLogger $audit) {}

    // ── Requerimientos ───────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $data
     */
    public function addRequirement(CustomProject $project, array $data, User $actor): void
    {
        $this->operate($project, function () use ($project, $data, $actor) {
            $this->insertRequirement($project, $data, $actor);
            $this->audit->record($project, 'requirement', "Agregado: {$data['name']}");
        });
    }

    /**
     * Si cambia lo que el cliente aprobó, deja de estar aprobado.
     *
     * @param  array<string, mixed>  $data
     * @return bool Si se retiró la aprobación.
     */
    public function updateRequirement(CustomProject $project, ProjectRequirement $requirement, array $data): bool
    {
        return $this->operate($project, function () use ($project, $requirement, $data) {
            $requirement->refresh()->fill($data);

            if (! $requirement->isDirty()) {
                return false;
            }

            $withdrawn = $requirement->isDirty(['name', 'description'])
                && $requirement->approved_on !== null
                && ! $requirement->isDirty('approved_on');

            if ($withdrawn) {
                $requirement->approved_on = null;
            }

            $status = $requirement->isDirty('status') ? ", {$requirement->status->label()}" : '';
            $requirement->save();
            $this->audit->record($project, 'requirement', "Modificado: {$requirement->name}{$status}".($withdrawn ? '. Cambió el texto: falta aprobarlo de nuevo' : ''));

            return $withdrawn;
        });
    }

    public function removeRequirement(CustomProject $project, ProjectRequirement $requirement): void
    {
        $this->operate($project, function () use ($project, $requirement) {
            $requirement->delete();
            $this->audit->record($project, 'requirement', "Quitado: {$requirement->name}");
        });
    }

    /**
     * Copia como requerimientos lo que el cliente aprobó en sus cotizaciones,
     * sin los precios. Solo si todavía no hay ninguno.
     */
    public function importRequirements(CustomProject $project, User $actor): int
    {
        return $this->operate($project, function () use ($project, $actor) {
            $items = self::importable($project);

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['record' => 'No hay nada que traer: ya tiene requerimientos o no tiene una cotización aprobada.']);
            }

            foreach ($items as $item) {
                $long = mb_strlen($item->description) > 150;
                $this->insertRequirement($project, [
                    'category' => RequirementCategory::Functional,
                    'name' => Str::limit($item->description, 147),
                    'description' => $long ? $item->description : null,
                    'module' => $item->module,
                    'priority' => Priority::Medium,
                    'status' => RequirementStatus::Pending,
                ], $actor);
            }

            $this->audit->record($project, 'requirement', "Traídos de la cotización aprobada: {$items->count()}");

            return $items->count();
        });
    }

    /**
     * @return Collection<int, ProjectQuotationItem>
     */
    public static function importable(CustomProject $project): Collection
    {
        return $project->requirements()->exists()
            ? collect()
            : ProjectQuotationItem::query()
                ->whereIn('quotation_id', $project->quotations()->where('status', QuotationStatus::Approved->value)->select('id'))
                ->orderBy('quotation_id')
                ->orderBy('position')
                ->get();
    }

    // ── Etapas ───────────────────────────────────────────────────────

    public function addDefaultStages(CustomProject $project): void
    {
        $this->operate($project, function () use ($project) {
            if ($project->stages()->exists()) {
                throw ValidationException::withMessages(['record' => 'El proyecto ya tiene etapas.']);
            }

            foreach (self::DEFAULT_STAGES as $index => $name) {
                $project->stages()->create(['name' => $name, 'position' => $index + 1]);
            }

            $this->audit->record($project, 'stage', 'Etapas habituales creadas');
        });
    }

    public function addStage(CustomProject $project, string $name): void
    {
        $this->operate($project, function () use ($project, $name) {
            $this->ensureStageIsNew($project, $name, null);
            $project->stages()->create(['name' => $name, 'position' => (int) $project->stages()->max('position') + 1]);
            $this->audit->record($project, 'stage', "Agregada: {$name}");
        });
    }

    public function renameStage(CustomProject $project, ProjectStage $stage, string $name): void
    {
        $this->operate($project, function () use ($project, $stage, $name) {
            $this->ensureStageIsNew($project, $name, $stage);
            $old = $stage->name;
            $stage->update(['name' => $name]);
            $this->audit->record($project, 'stage', "{$old} → {$name}");
        });
    }

    /**
     * @param  'arriba'|'abajo'  $direction
     */
    public function moveStage(CustomProject $project, ProjectStage $stage, string $direction): void
    {
        $this->operate($project, function () use ($project, $stage, $direction) {
            $stage->refresh();
            $other = $direction === 'arriba'
                ? $project->stages()->where('position', '<', $stage->position)->orderByDesc('position')->first()
                : $project->stages()->where('position', '>', $stage->position)->orderBy('position')->first();

            if ($other !== null) {
                [$from, $to] = [$stage->position, $other->position];
                $stage->update(['position' => $to]);
                $other->update(['position' => $from]);
            }
        });
    }

    public function removeStage(CustomProject $project, ProjectStage $stage): void
    {
        $this->operate($project, function () use ($project, $stage) {
            if ($stage->tasks()->withTrashed()->exists()) {
                throw ValidationException::withMessages(['record' => 'La etapa tiene o tuvo tareas: cámbiale el nombre en lugar de quitarla.']);
            }

            $stage->delete();
            $this->audit->record($project, 'stage', "Quitada: {$stage->name}");
        });
    }

    // ── Tareas ───────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $data
     */
    public function addTask(CustomProject $project, array $data, User $actor): void
    {
        $this->operate($project, function () use ($project, $data, $actor) {
            $task = new ProjectTask($data);
            $task->forceFill(['project_id' => $project->id, 'created_by' => $actor->id])->save();
            $this->audit->record($project, 'task', "Agregada: {$task->name}");
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTask(CustomProject $project, ProjectTask $task, array $data): void
    {
        $this->operate($project, function () use ($project, $task, $data) {
            $task->refresh();
            $before = "{$task->status->label()}, {$task->progress} %";
            $task->fill($data);

            if (! $task->isDirty()) {
                return;
            }

            $task->save();
            $after = "{$task->status->label()}, {$task->progress} %";
            $this->audit->record($project, 'task', $before === $after ? "Modificada: {$task->name}" : "{$task->name}: {$before} → {$after}");
        });
    }

    public function finishTask(CustomProject $project, ProjectTask $task): void
    {
        $this->updateTask($project, $task, ['status' => TaskStatus::Done]);
    }

    public function removeTask(CustomProject $project, ProjectTask $task): void
    {
        $this->operate($project, function () use ($project, $task) {
            $task->delete();
            $this->audit->record($project, 'task', "Quitada: {$task->name}");
        });
    }

    // ── Apoyo ────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $data
     */
    private function insertRequirement(CustomProject $project, array $data, User $actor): void
    {
        $requirement = new ProjectRequirement($data);
        $requirement->forceFill(['project_id' => $project->id, 'created_by' => $actor->id])->save();
    }

    private function ensureStageIsNew(CustomProject $project, string $name, ?ProjectStage $except): void
    {
        if ($project->stages()->where('name', $name)->whereKeyNot($except?->id ?? 0)->exists()) {
            throw ValidationException::withMessages(['name' => 'Ya hay una etapa con ese nombre.']);
        }
    }
}
