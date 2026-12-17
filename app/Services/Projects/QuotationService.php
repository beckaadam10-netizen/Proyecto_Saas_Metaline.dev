<?php

namespace App\Services\Projects;

use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Models\BillingIssuer;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\ProjectQuotation;
use App\Models\User;
use App\Services\AttachmentStorage;
use App\Services\AuditLogger;
use App\Services\Billing\Concerns\LocksClientAccount;
use App\Support\ClientSnapshot;
use App\Support\Money;
use App\Support\QuotationPdf;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Cotizaciones: borrador, envío, revisiones, decisión del cliente y
 * conversión en proyecto.
 *
 * Aprobar una cotización no genera cobros: solo fija el presupuesto.
 */
class QuotationService
{
    use LocksClientAccount;

    private const CONTENT = ['project_name', 'system_type', 'description', 'currency', 'tax_rate', 'valid_until', 'terms', 'notes'];

    public function __construct(
        private ProjectService $projects,
        private AttachmentStorage $storage,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Client $client, ?CustomProject $project, array $data, User $actor): ProjectQuotation
    {
        return $this->forClient($client->id, function () use ($client, $project, $data, $actor) {
            ProjectService::ensureClientAccepts($client->refresh());

            if ($project !== null) {
                $project->refresh();
                $this->ensureProjectOpen($project);

                if ($project->client_id !== $client->id) {
                    throw ValidationException::withMessages(['project_id' => 'El proyecto no es de este cliente.']);
                }
            }

            // Bloquear al emisor pone en fila la numeración de todos los clientes.
            BillingIssuer::query()->lockForUpdate()->orderBy('id')->firstOrFail();

            $quotation = $this->draft($data);
            $quotation->forceFill([
                'number' => (int) ProjectQuotation::query()->withTrashed()->lockForUpdate()->max('number') + 1,
                'client_id' => $client->id,
                'project_id' => $project?->id,
                'created_by' => $actor->id,
            ])->save();
            $this->replaceItems($quotation, $data['items']);

            $this->audit->record($quotation, 'created', "Cotización {$quotation->reference()}", new: ['total' => $this->describe($quotation)]);

            if ($project !== null) {
                $this->projects->advance($project, ProjectStatus::Quoting, "Cotización {$quotation->reference()} en preparación");
            }

            return $quotation;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ProjectQuotation $quotation, array $data): void
    {
        $this->operate($quotation, function () use ($quotation, $data) {
            $this->ensureStatus($quotation, QuotationStatus::Draft, 'Solo se puede editar un borrador. Para cambiar una enviada, crea una revisión.');

            $old = $this->describe($quotation);
            $quotation->fill($this->draft($data)->getAttributes());
            $quotation->save();
            $this->replaceItems($quotation, $data['items']);
            $new = $this->describe($quotation);

            $this->audit->record($quotation, 'updated', 'Borrador modificado', $old === $new ? [] : ['total' => $old], $old === $new ? [] : ['total' => $new]);
        });
    }

    /**
     * Fija el contenido y guarda el PDF exacto. El sistema no envía correos:
     * quien la marca como enviada se la hace llegar al cliente.
     */
    public function send(ProjectQuotation $quotation, User $actor): void
    {
        $this->operate($quotation, function () use ($quotation, $actor) {
            $this->ensureStatus($quotation, QuotationStatus::Draft, 'Solo se puede enviar un borrador.');
            ProjectService::ensureClientAccepts($quotation->client);

            if ($quotation->valid_until->lessThan(today())) {
                throw ValidationException::withMessages(['record' => 'La validez ya pasó: edita el borrador y elige otra fecha.']);
            }

            if ($quotation->project !== null) {
                $this->ensureProjectOpen($quotation->project);
            }

            // La revisión anterior deja de valer.
            foreach ($quotation->revisions()->where('status', QuotationStatus::Sent->value)->get() as $previous) {
                $previous->forceFill(['status' => QuotationStatus::Replaced])->save();
                $this->audit->record($previous, 'replaced', "Reemplazada por {$quotation->reference()}");
            }

            $quotation->forceFill([
                'issued_on' => today(),
                'issuer' => BillingIssuer::current()->only(BillingIssuer::FIELDS),
                'recipient' => ClientSnapshot::take($quotation->client_id),
                'status' => QuotationStatus::Sent,
            ])->save();
            $quotation->load('items');

            $this->storage->putContents(
                QuotationPdf::render($quotation),
                QuotationPdf::fileName($quotation),
                'cotizaciones',
                $actor,
                fn (array $data) => $quotation->file()->create($data),
            );
            $this->audit->record($quotation, 'sent');

            if ($quotation->project !== null) {
                $this->projects->advance($quotation->project, ProjectStatus::AwaitingApproval, "Cotización {$quotation->reference()} enviada");
            }
        });
    }

    /**
     * Copia una cotización enviada, vencida o rechazada en un borrador nuevo.
     */
    public function revise(ProjectQuotation $quotation, User $actor): ProjectQuotation
    {
        return $this->operate($quotation, function () use ($quotation, $actor) {
            $siblings = ProjectQuotation::query()->where('number', $quotation->number)->lockForUpdate()->get();

            if ($siblings->contains('status', QuotationStatus::Approved)) {
                throw ValidationException::withMessages(['record' => 'Ya fue aprobada. Para un trabajo adicional, crea una cotización nueva.']);
            }

            if ($siblings->contains('status', QuotationStatus::Draft)) {
                throw ValidationException::withMessages(['record' => 'Ya hay una revisión en borrador de esta cotización.']);
            }

            $revision = $quotation->replicate(['issued_on', 'issuer', 'recipient', 'decided_on', 'decision_note', 'decided_by']);
            $revision->forceFill([
                'revision' => (int) ProjectQuotation::query()->withTrashed()->where('number', $quotation->number)->max('revision') + 1,
                'status' => QuotationStatus::Draft,
                'valid_until' => $quotation->valid_until->max(today()->addDays(config('projects.quotation_days'))),
                'created_by' => $actor->id,
            ])->save();

            foreach ($quotation->items as $item) {
                $revision->items()->create($item->only(['position', 'module', 'description', 'quantity', 'unit_price', 'amount']));
            }

            $this->audit->record($revision, 'created', "Revisión de {$quotation->reference()}", new: ['total' => $this->describe($revision)]);

            return $revision;
        });
    }

    public function discard(ProjectQuotation $quotation): void
    {
        $this->operate($quotation, function () use ($quotation) {
            $this->ensureStatus($quotation, QuotationStatus::Draft, 'Solo se puede descartar un borrador.');

            $this->audit->record($quotation, 'deleted', "Borrador {$quotation->reference()} descartado");
            $quotation->delete();
        });
    }

    /**
     * El cliente aceptó. Si la cotización es de un proyecto, fija su
     * presupuesto; si no, queda lista para convertirse en uno.
     *
     * @param  bool  $addToBudget  Suma al presupuesto que ya tenía (trabajo adicional) en lugar de reemplazarlo.
     */
    public function approve(ProjectQuotation $quotation, string $decidedOn, ?string $note, bool $addToBudget, User $actor): void
    {
        $this->operate($quotation, function () use ($quotation, $decidedOn, $note, $addToBudget, $actor) {
            $this->ensureWaiting($quotation);

            if ($quotation->project !== null) {
                $this->ensureProjectOpen($quotation->project);
                $this->projects->setBudget($quotation->project, $this->newBudget($quotation, $quotation->project, $addToBudget), $quotation->currency, $quotation->reference());
                $this->projects->advance($quotation->project, ProjectStatus::Approved, "Cotización {$quotation->reference()} aprobada");
            }

            $this->decide($quotation, QuotationStatus::Approved, $decidedOn, $note, $actor);
        });
    }

    public function reject(ProjectQuotation $quotation, string $decidedOn, string $note, User $actor): void
    {
        $this->operate($quotation, function () use ($quotation, $decidedOn, $note, $actor) {
            $this->ensureStatus($quotation, QuotationStatus::Sent, 'Solo se puede rechazar una cotización enviada.');
            $this->decide($quotation, QuotationStatus::Rejected, $decidedOn, $note, $actor);
        });
    }

    /**
     * Crea el proyecto de una cotización aprobada, una sola vez.
     */
    public function convert(ProjectQuotation $quotation, User $actor): CustomProject
    {
        return $this->operate($quotation, function () use ($quotation, $actor) {
            $this->ensureStatus($quotation, QuotationStatus::Approved, 'Solo se convierte en proyecto una cotización aprobada.');

            if ($quotation->project_id !== null) {
                throw ValidationException::withMessages(['record' => 'Esta cotización ya tiene su proyecto.']);
            }

            $project = $this->projects->createFromQuotation($quotation, [
                'name' => $quotation->project_name,
                'system_type' => $quotation->system_type,
                'description' => $quotation->description,
                'priority' => Priority::Medium,
                'requested_on' => $quotation->issued_on,
                'budget' => $quotation->total,
                'currency' => $quotation->currency,
            ], $actor);
            $quotation->forceFill(['project_id' => $project->id])->save();

            $this->audit->record($quotation, 'converted', "Proyecto {$project->code}");

            return $project;
        });
    }

    // ── Apoyo ────────────────────────────────────────────────────────

    /**
     * Borrador sin guardar, con los importes calculados aquí: nunca se toman
     * los que envía el navegador.
     *
     * @param  array<string, mixed>  $data
     */
    private function draft(array $data): ProjectQuotation
    {
        $subtotal = array_sum(array_map(self::lineCents(...), $data['items']));
        $discount = Money::cents($data['discount'] ?? 0);

        if ($discount > $subtotal) {
            throw ValidationException::withMessages(['discount' => 'El descuento no puede superar el subtotal.']);
        }

        $tax = (int) round(($subtotal - $discount) * (float) ($data['tax_rate'] ?? 0) / 100);
        $total = $subtotal - $discount + $tax;

        if ($total <= 0) {
            throw ValidationException::withMessages(['items' => 'El total de la cotización debe ser mayor que cero.']);
        }

        if ($total > 99_999_999_999) {
            throw ValidationException::withMessages(['items' => 'El total de la cotización es demasiado grande.']);
        }

        $quotation = new ProjectQuotation([
            ...Arr::only($data, self::CONTENT),
            'tax_rate' => $data['tax_rate'] ?? 0,
            'subtotal' => Money::fromCents($subtotal),
            'discount' => Money::fromCents($discount),
            'tax' => Money::fromCents($tax),
            'total' => Money::fromCents($total),
        ]);
        $quotation->status = QuotationStatus::Draft;

        return $quotation;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private static function lineCents(array $item): int
    {
        return (int) round(Money::cents($item['quantity']) * Money::cents($item['unit_price']) / 100);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function replaceItems(ProjectQuotation $quotation, array $items): void
    {
        $quotation->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $quotation->items()->create([
                ...Arr::only($item, ['module', 'description', 'quantity', 'unit_price']),
                'position' => $index + 1,
                'amount' => Money::fromCents(self::lineCents($item)),
            ]);
        }

        $quotation->unsetRelation('items');
    }

    private function newBudget(ProjectQuotation $quotation, CustomProject $project, bool $add): string
    {
        if (! $add || $project->budget === null) {
            return $quotation->total;
        }

        if ($project->currency !== $quotation->currency) {
            throw ValidationException::withMessages(['budget_mode' => "El presupuesto del proyecto está en {$project->currency->value}: no se puede sumar."]);
        }

        return Money::fromCents(Money::cents($project->budget) + Money::cents($quotation->total));
    }

    private function decide(ProjectQuotation $quotation, QuotationStatus $status, string $decidedOn, ?string $note, User $actor): void
    {
        if ($decidedOn < $quotation->issued_on->toDateString()) {
            throw ValidationException::withMessages(['decided_on' => 'La respuesta no puede ser anterior al envío.']);
        }

        $quotation->forceFill(['status' => $status, 'decided_on' => $decidedOn, 'decision_note' => $note, 'decided_by' => $actor->id])->save();
        $this->audit->record($quotation, $status === QuotationStatus::Approved ? 'approved' : 'rejected', $note);
    }

    private function ensureWaiting(ProjectQuotation $quotation): void
    {
        if ($quotation->currentStatus() === QuotationStatus::Expired) {
            throw ValidationException::withMessages(['record' => 'La cotización venció. Crea una revisión con una nueva fecha de validez.']);
        }

        $this->ensureStatus($quotation, QuotationStatus::Sent, 'Solo se puede aprobar una cotización enviada.');
    }

    private function ensureStatus(ProjectQuotation $quotation, QuotationStatus $status, string $message): void
    {
        if ($quotation->status !== $status) {
            throw ValidationException::withMessages(['record' => "{$message} Estado actual: {$quotation->currentStatus()->label()}."]);
        }
    }

    private function ensureProjectOpen(CustomProject $project): void
    {
        if ($project->status->isClosed() || $project->archived_at !== null) {
            throw ValidationException::withMessages(['record' => "El proyecto {$project->code} está {$project->status->label()}: reábrelo primero."]);
        }
    }

    private function describe(ProjectQuotation $quotation): string
    {
        return "{$quotation->total} {$quotation->currency->value}";
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function operate(ProjectQuotation $quotation, Closure $operation): mixed
    {
        return $this->forClient($quotation->client_id, function () use ($quotation, $operation) {
            $quotation->refresh();

            return $operation();
        });
    }
}
