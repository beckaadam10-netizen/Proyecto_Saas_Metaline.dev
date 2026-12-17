<?php

namespace App\Http\Controllers\Projects;

use App\Enums\VersionStatus;
use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\CustomProject;
use App\Models\ProjectDeliverable;
use App\Models\ProjectVersion;
use App\Rules\WithoutSecrets;
use App\Services\AttachmentStorage;
use App\Services\Projects\DeliverableService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Entregables, versiones y archivos. Las rutas usan scopeBindings: cada
 * registro tiene que ser del proyecto de la URL.
 */
class DeliverableController extends Controller
{
    public function __construct(private DeliverableService $deliverables) {}

    public function store(Request $request, CustomProject $project): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $this->deliverables->add($project, $this->validated($request), $request->user());

        return $this->done('Entregable agregado.');
    }

    public function update(Request $request, CustomProject $project, ProjectDeliverable $deliverable): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $this->deliverables->update($project, $deliverable, $this->validated($request));

        return $this->done('Entregable actualizado.');
    }

    public function destroy(CustomProject $project, ProjectDeliverable $deliverable): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $this->deliverables->remove($project, $deliverable);

        return $this->done('Entregable quitado.');
    }

    public function storeVersion(Request $request, CustomProject $project, ProjectDeliverable $deliverable): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $data = $request->validate([
            'number' => ['required', 'string', 'max:30'],
            'delivered_on' => ['required', 'date', 'before_or_equal:today'],
            'documentation' => ['nullable', 'string', 'max:5000', new WithoutSecrets],
            'notes' => ['nullable', 'string', 'max:2000', new WithoutSecrets],
            'file' => ['nullable', ...AttachmentStorage::rules(DeliverableService::FORMATS)],
        ], self::fileMessages(), [
            'number' => 'versión', 'delivered_on' => 'fecha de entrega', 'documentation' => 'documentación', 'notes' => 'observaciones', 'file' => 'archivo',
        ]);
        unset($data['file']);
        $this->deliverables->addVersion($project, $deliverable, $data, $request->file('file'), $request->user());

        return $this->done('Versión registrada.');
    }

    public function decide(Request $request, CustomProject $project, ProjectVersion $version): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $data = $request->validate([
            'status' => ['required', Rule::in([VersionStatus::Approved->value, VersionStatus::Rejected->value])],
            'decided_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'required_if:status,'.VersionStatus::Rejected->value, 'string', 'max:200'],
        ], ['note.required_if' => 'Indica por qué se rechazó.'], ['decided_on' => 'fecha de respuesta', 'note' => 'observación']);
        $this->deliverables->decide($project, $version, VersionStatus::from($data['status']), $data['decided_on'], $data['note'] ?? null);

        return $this->done('Respuesta registrada.');
    }

    public function destroyVersion(CustomProject $project, ProjectVersion $version): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $this->deliverables->removeVersion($project, $version);

        return $this->done('Versión quitada.');
    }

    public function storeFile(Request $request, CustomProject $project, ProjectVersion $version): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $request->validate(['file' => ['required', ...AttachmentStorage::rules(DeliverableService::FORMATS)]], self::fileMessages(), ['file' => 'archivo']);
        $this->deliverables->attach($project, $version, $request->file('file'), $request->user());

        return $this->done('Archivo agregado.');
    }

    public function showFile(CustomProject $project, ProjectVersion $version, Attachment $attachment, AttachmentStorage $storage): StreamedResponse
    {
        Gate::authorize('view', $project);

        return $storage->response($attachment);
    }

    public function destroyFile(CustomProject $project, ProjectVersion $version, Attachment $attachment): RedirectResponse
    {
        Gate::authorize('manageDeliverables', $project);
        $this->deliverables->removeFile($project, $version, $attachment);

        return $this->done('Archivo quitado.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], attributes: ['name' => 'nombre', 'description' => 'descripción']);
    }

    /**
     * @return array<string, string>
     */
    private static function fileMessages(): array
    {
        return AttachmentStorage::messages('file', 'un PDF, imagen, documento de Office, texto o ZIP');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
