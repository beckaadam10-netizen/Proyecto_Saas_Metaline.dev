<?php

namespace App\Services\Projects;

use App\Enums\VersionStatus;
use App\Models\Attachment;
use App\Models\CustomProject;
use App\Models\ProjectDeliverable;
use App\Models\ProjectVersion;
use App\Models\User;
use App\Services\AttachmentStorage;
use App\Services\AuditLogger;
use App\Services\Projects\Concerns\ModifiesProject;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Entregables, sus versiones y sus archivos privados.
 */
class DeliverableService
{
    use ModifiesProject;

    public const MAX_FILES = 20;

    /** Documentos, imágenes y comprimidos; nada que el navegador ejecute. */
    public const FORMATS = 'pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip';

    public function __construct(private AttachmentStorage $storage, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function add(CustomProject $project, array $data, User $actor): void
    {
        $this->operate($project, function () use ($project, $data, $actor) {
            $this->ensureNameIsNew($project, $data['name'], null);
            $deliverable = new ProjectDeliverable($data);
            $deliverable->forceFill(['project_id' => $project->id, 'created_by' => $actor->id])->save();
            $this->audit->record($project, 'deliverable', "Agregado: {$deliverable->name}");
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CustomProject $project, ProjectDeliverable $deliverable, array $data): void
    {
        $this->operate($project, function () use ($project, $deliverable, $data) {
            $this->ensureNameIsNew($project, $data['name'], $deliverable);
            $deliverable->fill($data);

            if ($deliverable->isDirty()) {
                $deliverable->save();
                $this->audit->record($project, 'deliverable', "Modificado: {$deliverable->name}");
            }
        });
    }

    public function remove(CustomProject $project, ProjectDeliverable $deliverable): void
    {
        $this->operate($project, function () use ($project, $deliverable) {
            if ($deliverable->versions()->exists()) {
                throw ValidationException::withMessages(['record' => 'Tiene versiones entregadas: se conserva como historial.']);
            }

            $deliverable->delete();
            $this->audit->record($project, 'deliverable', "Quitado: {$deliverable->name}");
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addVersion(CustomProject $project, ProjectDeliverable $deliverable, array $data, ?UploadedFile $file, User $actor): void
    {
        $create = fn (?array $attachment) => $this->operate($project, function () use ($project, $deliverable, $data, $attachment, $actor) {
            if ($deliverable->versions()->where('number', $data['number'])->exists()) {
                throw ValidationException::withMessages(['number' => 'Ya existe esa versión de este entregable.']);
            }

            $version = new ProjectVersion($data);
            $version->forceFill(['deliverable_id' => $deliverable->id, 'status' => VersionStatus::InReview, 'created_by' => $actor->id])->save();
            $this->audit->record($project, 'deliverable', "{$deliverable->name}: versión {$version->number} entregada");

            return $attachment === null ? null : $version->attachments()->create($attachment);
        });

        $file === null ? $create(null) : $this->storage->put($file, 'entregables', $actor, $create);
    }

    /**
     * Respuesta del cliente. Una versión aprobada o rechazada no cambia más.
     */
    public function decide(CustomProject $project, ProjectVersion $version, VersionStatus $status, string $decidedOn, ?string $note): void
    {
        $this->operate($project, function () use ($project, $version, $status, $decidedOn, $note) {
            $this->ensureInReview($version);

            if ($decidedOn < $version->delivered_on->toDateString()) {
                throw ValidationException::withMessages(['decided_on' => 'La respuesta no puede ser anterior a la entrega.']);
            }

            $version->forceFill(['status' => $status, 'decided_on' => $decidedOn, 'decision_note' => $note])->save();
            $this->audit->record($project, 'deliverable', "{$version->deliverable->name}: versión {$version->number} {$status->label()}".($note ? ". {$note}" : ''));
        });
    }

    /**
     * Corrige una entrega registrada por error.
     */
    public function removeVersion(CustomProject $project, ProjectVersion $version): void
    {
        $this->operate($project, function () use ($project, $version) {
            $this->ensureInReview($version);
            $paths = $version->attachments()->pluck('path')->all();
            $version->attachments()->forceDelete();
            $version->delete();
            $this->audit->record($project, 'deliverable', "{$version->deliverable->name}: versión {$version->number} quitada");

            DB::afterCommit(fn () => array_map($this->storage->delete(...), $paths));
        });
    }

    public function attach(CustomProject $project, ProjectVersion $version, UploadedFile $file, User $actor): void
    {
        $this->storage->put($file, 'entregables', $actor, fn (array $data) => $this->operate($project, function () use ($project, $version, $data): Attachment {
            $this->ensureInReview($version);

            if ($version->attachments()->count() >= self::MAX_FILES) {
                throw ValidationException::withMessages(['file' => 'Una versión admite como máximo '.self::MAX_FILES.' archivos.']);
            }

            $this->audit->record($project, 'deliverable', "{$version->deliverable->name}: archivo {$data['original_name']} en la versión {$version->number}");

            return $version->attachments()->create($data);
        }));
    }

    public function removeFile(CustomProject $project, ProjectVersion $version, Attachment $attachment): void
    {
        $this->operate($project, function () use ($project, $version, $attachment) {
            $this->ensureInReview($version);
            $attachment->delete();
            $this->audit->record($project, 'deliverable', "{$version->deliverable->name}: se quitó el archivo {$attachment->original_name}");

            DB::afterCommit(fn () => $this->storage->delete($attachment->path));
        });
    }

    private function ensureInReview(ProjectVersion $version): void
    {
        $version->refresh();

        if ($version->status !== VersionStatus::InReview) {
            throw ValidationException::withMessages(['record' => "La versión ya fue {$version->status->label()}: se conserva como está. Entrega una nueva."]);
        }
    }

    private function ensureNameIsNew(CustomProject $project, string $name, ?ProjectDeliverable $except): void
    {
        if ($project->deliverables()->where('name', $name)->whereKeyNot($except?->id ?? 0)->exists()) {
            throw ValidationException::withMessages(['name' => 'Ya hay un entregable con ese nombre.']);
        }
    }
}
