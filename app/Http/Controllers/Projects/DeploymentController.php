<?php

namespace App\Http\Controllers\Projects;

use App\Enums\DeploymentEnvironment;
use App\Enums\DeploymentStatus;
use App\Http\Controllers\Controller;
use App\Models\CustomProject;
use App\Models\ProjectDeployment;
use App\Rules\WithoutSecrets;
use App\Services\Projects\DeploymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Instalaciones de un proyecto.
 */
class DeploymentController extends Controller
{
    public function __construct(private DeploymentService $deployments) {}

    public function store(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageDeployments', $project);
        $this->deployments->add($project, $this->validated($request), $request->user());

        return $this->done('Instalación registrada.');
    }

    public function update(Request $request, CustomProject $project, ProjectDeployment $deployment): RedirectResponse
    {
        Gate::authorize('manageDeployments', $project);
        $this->deployments->update($project, $deployment, $this->validated($request, $deployment));

        return $this->done('Instalación actualizada.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ProjectDeployment $deployment = null): array
    {
        $statuses = array_column(DeploymentStatus::options(), 'value');

        // Una reemplazada puede seguir así al corregir otro dato.
        if ($deployment?->status === DeploymentStatus::Replaced) {
            $statuses[] = DeploymentStatus::Replaced->value;
        }

        $text = fn (int $max) => ['nullable', 'string', "max:{$max}", new WithoutSecrets];

        return $request->validate([
            'environment' => ['required', Rule::enum(DeploymentEnvironment::class)],
            'version' => $text(30),
            'domain' => ['nullable', 'string', 'max:190', 'regex:/^(?!-)[a-z0-9-]+(\.[a-z0-9-]+)*(:\d{1,5})?$/i'],
            'server' => $text(120),
            'provider' => $text(80),
            'database_name' => $text(80),
            'deployed_on' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', Rule::in($statuses)],
            'notes' => $text(3000),
        ], ['domain.regex' => 'Escribe solo el dominio, por ejemplo ventas.cliente.com, sin https:// ni rutas.'], [
            'environment' => 'ambiente', 'version' => 'versión', 'domain' => 'dominio', 'server' => 'servidor', 'provider' => 'proveedor',
            'database_name' => 'base de datos', 'deployed_on' => 'fecha', 'status' => 'estado', 'notes' => 'observaciones',
        ]);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
