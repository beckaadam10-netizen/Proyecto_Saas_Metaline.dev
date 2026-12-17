<?php

namespace App\Services\Projects;

use App\Enums\ClientStatus;
use App\Enums\Currency;
use App\Enums\ProjectStatus;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\ProjectQuotation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sistemas a la medida: alta, edición, estados, archivo y eliminación.
 */
class ProjectService
{
    use LocksClientAccount;

    public function __construct(private AuditLogger $audit) {}

    /**
     * Todo proyecto nace Solicitado.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Client $client, array $data, User $actor): CustomProject
    {
        self::ensureClientAccepts($client);

        return DB::transaction(function () use ($client, $data, $actor) {
            $project = new CustomProject($data);
            $project->forceFill([
                'client_id' => $client->id,
                'status' => ProjectStatus::Requested,
                'created_by' => $actor->id,
            ])->save();
            $project->forceFill(['code' => CustomProject::codeFor($project->id)])->save();

            $this->audit->record($project, 'created', "Proyecto {$project->code}: {$project->name}");

            return $project;
        });
    }

    /**
     * Nace Aprobado, con los datos de su cotización. La llama
     * QuotationService dentro de su transacción.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFromQuotation(ProjectQuotation $quotation, array $data, User $actor): CustomProject
    {
        $project = new CustomProject($data);
        $project->forceFill([
            'client_id' => $quotation->client_id,
            'source_quotation_id' => $quotation->id,
            'status' => ProjectStatus::Approved,
            'created_by' => $actor->id,
        ])->save();
        $project->forceFill(['code' => CustomProject::codeFor($project->id)])->save();

        $this->audit->record($project, 'created', "Creado desde la cotización {$quotation->reference()}");

        return $project;
    }

    /**
     * Avance que provoca una cotización. Nunca retrocede. La llama
     * QuotationService dentro de su transacción.
     */
    public function advance(CustomProject $project, ProjectStatus $status, string $reason): void
    {
        $previous = $project->status;

        if ($previous === $status || $previous->isClosed() || $previous->needsReason($status)) {
            return;
        }

        $project->forceFill(['status' => $status])->save();
        $this->audit->record($project, 'status_changed', $reason, ['status' => $previous], ['status' => $status]);
    }

    /**
     * Presupuesto de una cotización aprobada.
     */
    public function setBudget(CustomProject $project, string $budget, Currency $currency, string $reference): void
    {
        if ($project->currency !== $currency && $project->milestones()->exists()) {
            throw ValidationException::withMessages(['record' => "El plan de cobros de {$project->code} está en {$project->currency->value}."]);
        }

        MilestoneService::ensureBudgetCovers($project, $budget, 'record');
        $old = $project->only(['budget', 'currency']);
        $project->forceFill(['budget' => $budget, 'currency' => $currency])->save();
        $this->audit->record($project, 'updated', "Presupuesto de la cotización {$reference}", $old, $project->only(['budget', 'currency']));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CustomProject $project, array $data): void
    {
        $this->locked($project, function () use ($project, $data) {
            $this->ensureNotArchived($project);
            $project->load('responsible:id,name');
            $previousResponsible = $project->responsible?->name;
            $project->fill($data);

            if (! $project->isDirty()) {
                return;
            }

            if ($project->budget === null && $project->status->needsBudget()) {
                throw ValidationException::withMessages(['budget' => "Un proyecto {$project->status->label()} necesita su presupuesto aprobado."]);
            }

            if ($project->isDirty('currency') && $project->milestones()->exists()) {
                throw ValidationException::withMessages(['currency' => 'El proyecto ya tiene un plan de cobros en otra moneda.']);
            }

            if ($project->isDirty('budget')) {
                MilestoneService::ensureBudgetCovers($project, $project->budget, 'budget');
            }

            $changes = array_keys($project->getDirty());
            $old = Arr::only($project->getOriginal(), $changes);
            $project->save();
            $new = $project->only($changes);

            if (in_array('responsible_id', $changes, true)) {
                $project->load('responsible:id,name');
                unset($old['responsible_id'], $new['responsible_id']);
                $old['responsible'] = $previousResponsible;
                $new['responsible'] = $project->responsible?->name;
            }

            $this->audit->record($project, 'updated', 'Datos del proyecto actualizados', $old, $new);
        });
    }

    public function changeStatus(CustomProject $project, ProjectStatus $status, ?string $reason): void
    {
        $this->locked($project, function () use ($project, $status, $reason) {
            $this->ensureNotArchived($project);
            $previous = $project->status;

            if ($previous === $status) {
                throw ValidationException::withMessages(['status' => "El proyecto ya está {$status->label()}."]);
            }

            if ($previous->needsReason($status) && blank($reason)) {
                throw ValidationException::withMessages(['reason' => 'Indica el motivo para cancelar, retroceder o reabrir el proyecto.']);
            }

            if ($status->needsBudget() && $project->budget === null) {
                throw ValidationException::withMessages(['status' => "Registra primero el presupuesto aprobado: sin él no puede pasar a {$status->label()}."]);
            }

            $project->forceFill([
                'status' => $status,
                'finished_on' => $status === ProjectStatus::Finished ? today() : null,
                // Si se empieza a desarrollar sin fecha de inicio, es hoy.
                'starts_on' => $project->starts_on ?? ($status === ProjectStatus::Development ? today() : null),
            ])->save();

            $this->audit->record($project, 'status_changed', $reason ? "Motivo: {$reason}" : null, ['status' => $previous], ['status' => $status]);
        });
    }

    public function archive(CustomProject $project): void
    {
        $this->locked($project, function () use ($project) {
            $this->ensureNotArchived($project);

            if (! $project->status->isClosed()) {
                throw ValidationException::withMessages(['record' => 'Solo se archivan proyectos finalizados o cancelados.']);
            }

            $project->forceFill(['archived_at' => now()])->save();
            $this->audit->record($project, 'archived');
        });
    }

    public function restore(CustomProject $project): void
    {
        $this->locked($project, function () use ($project) {
            if ($project->archived_at !== null) {
                $project->forceFill(['archived_at' => null])->save();
                $this->audit->record($project, 'unarchived');
            }
        });
    }

    /**
     * Eliminación lógica, solo de lo recién solicitado.
     */
    public function delete(CustomProject $project): void
    {
        $this->locked($project, function () use ($project) {
            if (! $project->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'Solo se elimina un proyecto recién solicitado, sin cotizaciones ni cobros. Cancélalo para conservar su historial.']);
            }

            $this->audit->record($project, 'deleted', "Proyecto {$project->code} eliminado (recuperable)");
            $project->delete();
        });
    }

    public static function ensureClientAccepts(Client $client): void
    {
        if (! in_array($client->status, [ClientStatus::Prospect, ClientStatus::Active], true)) {
            $message = "El cliente está {$client->status->label()}: actívalo primero.";

            throw ValidationException::withMessages(['client_id' => $message, 'record' => $message]);
        }
    }

    private function ensureNotArchived(CustomProject $project): void
    {
        if ($project->archived_at !== null) {
            throw ValidationException::withMessages(['record' => 'El proyecto está archivado. Desarchívalo para modificarlo.']);
        }
    }

    /**
     * @param  Closure(): void  $operation
     */
    private function locked(CustomProject $project, Closure $operation): void
    {
        // Primero la cuenta del cliente, en el mismo orden que los cobros.
        $this->forClient($project->client_id, function () use ($project, $operation) {
            CustomProject::query()->whereKey($project->id)->lockForUpdate()->firstOrFail();
            $project->refresh();
            $operation();
        });
    }
}
