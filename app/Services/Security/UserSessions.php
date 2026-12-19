<?php

namespace App\Services\Security;

use App\Models\User;
use App\Support\UserAgentSummary;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sesiones guardadas en la tabla "sessions" (SESSION_DRIVER=database).
 * Borrar el registro desconecta el dispositivo en su siguiente petición.
 *
 * El identificador real es el valor de la cookie: nunca sale de aquí. En su
 * lugar se usa una huella HMAC, que no permite recuperarlo.
 */
class UserSessions
{
    /** Minutos sin actividad a partir de los que ya no se considera en uso. */
    private const IN_USE_MINUTES = 5;

    /** Cierra las sesiones de una cuenta, salvo la indicada. */
    public function close(User $user, ?string $exceptId = null): int
    {
        return DB::table($this->table())
            ->where('user_id', $user->getKey())
            ->when($exceptId, fn ($query, string $id) => $query->where('id', '!=', $id))
            ->delete();
    }

    /** Las que tienen una cuenta y no vencieron. */
    public function open(): Builder
    {
        return DB::table($this->table())
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp);
    }

    /** Busca la sesión de una cuenta por su huella. */
    public function find(User $user, string $key): ?object
    {
        return DB::table($this->table())->where('user_id', $user->getKey())->get(['id', 'ip_address', 'user_agent'])
            ->first(fn (object $session) => hash_equals($this->fingerprint($session->id), $key));
    }

    public function delete(string $id): void
    {
        DB::table($this->table())->where('id', $id)->delete();
    }

    /**
     * Datos que puede ver el navegador.
     *
     * @return array<string, mixed>
     */
    public function present(object $session, string $currentId): array
    {
        $device = UserAgentSummary::from($session->user_agent);
        $lastActivity = Carbon::createFromTimestamp($session->last_activity);

        return [
            'key' => $this->fingerprint($session->id),
            'device' => $device['label'],
            'browser' => $device['browser'],
            'platform' => $device['platform'],
            'mobile' => $device['mobile'],
            'ip' => $session->ip_address,
            'isCurrent' => hash_equals($currentId, $session->id),
            'inUse' => $lastActivity->greaterThanOrEqualTo(now()->subMinutes(self::IN_USE_MINUTES)),
            'startedAt' => $session->started_at ? Carbon::createFromTimestamp($session->started_at)->toIso8601String() : null,
            'lastActiveAt' => $lastActivity->toIso8601String(),
            'lastActiveAgo' => $lastActivity->diffForHumans(),
        ];
    }

    public function fingerprint(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    private function table(): string
    {
        return config('session.table', 'sessions');
    }
}
