<?php

namespace App\Services\Security;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Sesiones guardadas en la tabla "sessions" (SESSION_DRIVER=database).
 * Borrar el registro desconecta el dispositivo en su siguiente petición.
 */
class UserSessions
{
    /** Cierra las sesiones de una cuenta, salvo la indicada. */
    public function close(User $user, ?string $exceptId = null): int
    {
        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->when($exceptId, fn ($query, string $id) => $query->where('id', '!=', $id))
            ->delete();
    }
}
