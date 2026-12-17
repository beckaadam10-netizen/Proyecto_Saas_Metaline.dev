<?php

namespace App\Services\Projects;

use App\Enums\DeploymentStatus;
use App\Models\CustomProject;
use App\Models\ProjectDeployment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Projects\Concerns\ModifiesProject;

/**
 * Dónde y con qué versión está instalado cada sistema.
 */
class DeploymentService
{
    use ModifiesProject;

    public function __construct(private AuditLogger $audit) {}

    /**
     * Una instalación activa reemplaza a la anterior del mismo ambiente y
     * dominio, que queda como historial.
     *
     * @param  array<string, mixed>  $data
     */
    public function add(CustomProject $project, array $data, User $actor): void
    {
        $this->operate($project, function () use ($project, $data, $actor) {
            $deployment = new ProjectDeployment($data);

            if ($deployment->status === DeploymentStatus::Active) {
                $project->deployments()
                    ->where('environment', $deployment->environment->value)
                    ->where('domain', $deployment->domain)
                    ->where('status', DeploymentStatus::Active->value)
                    ->update(['status' => DeploymentStatus::Replaced->value]);
            }

            $deployment->forceFill(['project_id' => $project->id, 'created_by' => $actor->id])->save();
            $this->audit->record($project, 'deployment', 'Registrada: '.$this->describe($deployment));
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CustomProject $project, ProjectDeployment $deployment, array $data): void
    {
        $this->operate($project, function () use ($project, $deployment, $data) {
            $deployment->refresh()->fill($data);

            if ($deployment->isDirty()) {
                $deployment->save();
                $this->audit->record($project, 'deployment', "Modificada: {$this->describe($deployment)}, {$deployment->status->label()}");
            }
        });
    }

    private function describe(ProjectDeployment $deployment): string
    {
        return collect([
            $deployment->environment->label(),
            $deployment->domain,
            $deployment->version ? "versión {$deployment->version}" : null,
        ])->filter()->implode(', ');
    }
}
