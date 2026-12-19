<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Registros que se agregan y se leen, pero no se cambian ni se borran uno a
 * uno. La depuración por antigüedad (model:prune) trabaja por lotes.
 */
trait AppendOnly
{
    protected static function bootAppendOnly(): void
    {
        static::updating(function (Model $record) {
            if (array_diff(array_keys($record->getDirty()), static::EDITABLE) !== []) {
                throw new LogicException('Un registro de la bitácora no se modifica.');
            }
        });

        static::deleting(fn () => throw new LogicException('Un registro de la bitácora no se elimina.'));
    }
}
