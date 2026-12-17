<?php

namespace App\Services\Projects\Concerns;

use App\Enums\ProjectStatus;
use App\Models\CustomProject;
use App\Services\Billing\Concerns\LocksClientAccount;
use Closure;
use Illuminate\Validation\ValidationException;

/**
 * Cambios en el trabajo de un proyecto: de uno en uno, y nunca en uno
 * cancelado o archivado.
 */
trait ModifiesProject
{
    use LocksClientAccount;

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function operate(CustomProject $project, Closure $operation): mixed
    {
        return $this->forClient($project->client_id, function () use ($project, $operation) {
            $project->refresh();

            if (! self::allowsWork($project)) {
                throw ValidationException::withMessages(['record' => 'El proyecto está cancelado o archivado: ya no se puede modificar.']);
            }

            return $operation();
        });
    }

    public static function allowsWork(CustomProject $project): bool
    {
        return $project->archived_at === null && $project->status !== ProjectStatus::Cancelled;
    }
}
