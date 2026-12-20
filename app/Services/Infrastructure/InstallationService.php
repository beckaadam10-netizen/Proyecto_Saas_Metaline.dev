<?php

namespace App\Services\Infrastructure;

use App\Enums\DeploymentKind;
use App\Enums\DeploymentResult;
use App\Enums\InstallationStatus;
use App\Models\CustomProject;
use App\Models\Installation;
use App\Models\InstallationDeployment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Projects\Concerns\ModifiesProject;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Instalaciones de productos y sistemas. Registra lo que hizo el equipo:
 * el panel no instala ni despliega nada por sí mismo.
 */
class InstallationService
{
    use ModifiesProject;

    private const SUMMARY = ['client_id', 'kind', 'product_id', 'subscription_id', 'project_id', 'server_id', 'environment', 'domain', 'database_name'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * Una instalación que ya existía puede registrarse con su versión: se
     * anota como su primer despliegue.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Installation
    {
        return $this->guarded($data['project_id'] ?? null, function () use ($data, $actor) {
            $installation = new Installation(Arr::only($data, (new Installation)->getFillable()));
            $installation->forceFill(['status' => InstallationStatus::from($data['status']), 'created_by' => $actor->id])->save();
            $installation->forceFill(['code' => Installation::codeFor($installation->id)])->save();

            $this->audit->record($installation, 'created', "Instalación {$installation->code}", new: [
                ...array_filter($installation->only(self::SUMMARY), fn ($value) => $value !== null),
                'status' => $installation->status,
            ]);

            if (! empty($data['version'])) {
                $this->deploy($installation, [
                    'kind' => DeploymentKind::Install->value,
                    'version' => $data['version'],
                    'deployed_on' => $data['installed_on'],
                    'result' => DeploymentResult::Succeeded->value,
                    'notes' => null,
                ], $actor);
            }

            return $installation;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Installation $installation, array $data): void
    {
        $this->guarded($installation->project_id, function () use ($installation, $data) {
            $installation->fill(Arr::only($data, (new Installation)->getFillable()));

            if (! $installation->isDirty()) {
                return;
            }

            $changes = array_keys($installation->getDirty());
            $old = Arr::only($installation->getOriginal(), $changes);
            $installation->save();

            $this->audit->record($installation, 'updated', null, $old, $installation->only($changes));
        });
    }

    public function changeStatus(Installation $installation, InstallationStatus $status, ?string $note): void
    {
        DB::transaction(function () use ($installation, $status, $note) {
            $installation = Installation::query()->lockForUpdate()->findOrFail($installation->id);

            if ($installation->status === $status) {
                throw ValidationException::withMessages(['status' => "La instalación ya está {$status->label()}."]);
            }

            $old = $installation->status;
            $installation->forceFill(['status' => $status])->save();

            $this->audit->record($installation, 'status_changed', $note, ['status' => $old], ['status' => $status]);
        });
    }

    /**
     * Registra un despliegue. Uno exitoso fija la versión y deja la
     * instalación activa si todavía no lo estaba; uno fallido antes de
     * instalar la deja con error.
     *
     * @param  array{kind: string, version?: string|null, deployed_on: string, result: string, notes?: string|null}  $data
     */
    public function deploy(Installation $installation, array $data, User $actor): InstallationDeployment
    {
        return DB::transaction(function () use ($installation, $data, $actor) {
            $installation = Installation::query()->lockForUpdate()->findOrFail($installation->id);

            if ($installation->status === InstallationStatus::Retired) {
                throw ValidationException::withMessages(['record' => 'La instalación está retirada: no admite despliegues.']);
            }

            $deployment = $installation->deployments()->make(Arr::only($data, ['kind', 'version', 'deployed_on', 'result', 'notes']));
            $deployment->forceFill(['created_by' => $actor->id])->save();

            $old = ['version' => $installation->version, 'status' => $installation->status->value];

            if ($deployment->result === DeploymentResult::Succeeded) {
                // Un despliegue anterior registrado tarde no pisa la versión actual.
                if ($installation->last_deployed_on === null || $deployment->deployed_on->greaterThanOrEqualTo($installation->last_deployed_on)) {
                    $installation->forceFill(['version' => $deployment->version ?? $installation->version, 'last_deployed_on' => $deployment->deployed_on]);
                }

                $installation->installed_on ??= $deployment->deployed_on;

                if ($installation->status->isBeforeInstall()) {
                    $installation->status = InstallationStatus::Active;
                }
            } elseif ($installation->status->isBeforeInstall()) {
                $installation->status = InstallationStatus::Failed;
            }

            $installation->save();

            // Solo lo que cambió en la instalación.
            $new = ['version' => $installation->version, 'status' => $installation->status->value];
            $changed = array_keys(array_diff_assoc($new, $old));

            $this->audit->record(
                $installation,
                'deployed',
                "{$deployment->kind->label()} {$deployment->result->label()}".($deployment->version ? ", versión {$deployment->version}" : ''),
                Arr::only($old, $changed),
                Arr::only($new, $changed),
            );

            return $deployment;
        });
    }

    public function delete(Installation $installation): void
    {
        DB::transaction(function () use ($installation) {
            if (! $installation->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'La instalación ya tiene avances, despliegues, respaldos, costos o credenciales: retírala en lugar de eliminarla.']);
            }

            $this->audit->record($installation, 'deleted', "Instalación {$installation->code} eliminada", $installation->only(self::SUMMARY));
            $installation->delete();
        });
    }

    /**
     * Las instalaciones de un proyecto cancelado o archivado ya no se
     * registran ni se modifican (su estado sí, para retirarlas).
     *
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function guarded(?int $projectId, Closure $operation): mixed
    {
        return $projectId === null
            ? DB::transaction($operation)
            : $this->operate(CustomProject::query()->findOrFail($projectId), $operation);
    }
}
