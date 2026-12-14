<?php

namespace App\Http\Controllers\Settings;

use App\Enums\SecurityEventType;
use App\Http\Controllers\Controller;
use App\Services\SecurityLogger;
use App\Support\UserAgentSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gestión de las sesiones activas del usuario.
 *
 * Las sesiones se guardan en la tabla "sessions" (SESSION_DRIVER=database),
 * por lo que cerrar una sesión consiste en eliminar su registro: el
 * dispositivo queda desconectado en su siguiente petición.
 *
 * El ID real de sesión nunca se envía al navegador (es el valor de la
 * cookie); se usa una huella HMAC no reversible.
 */
class SessionController extends Controller
{
    public function index(Request $request): Response
    {
        $currentId = $request->session()->getId();

        $sessions = $this->userSessions($request)
            ->map(function (object $session) use ($currentId) {
                $device = UserAgentSummary::from($session->user_agent);
                $lastActivity = Carbon::createFromTimestamp($session->last_activity);

                return [
                    'key' => $this->fingerprint($session->id),
                    'device' => $device['label'],
                    'mobile' => $device['mobile'],
                    'ip' => $session->ip_address,
                    'isCurrent' => hash_equals($currentId, $session->id),
                    'lastActiveAt' => $lastActivity->toIso8601String(),
                    'lastActiveAgo' => $lastActivity->diffForHumans(),
                ];
            })
            ->sortByDesc('isCurrent')
            ->values()
            ->all();

        return Inertia::render('settings/sessions', [
            'sessions' => $sessions,
            'lifetimeMinutes' => (int) config('session.lifetime'),
        ]);
    }

    /**
     * Cierra una sesión concreta (de otro dispositivo).
     */
    public function destroy(Request $request, string $key, SecurityLogger $logger): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $session = $this->userSessions($request)
            ->first(fn (object $session) => hash_equals($this->fingerprint($session->id), $key));

        abort_if($session === null, 404);

        if (hash_equals($request->session()->getId(), $session->id)) {
            return back()->withErrors(['password' => __('Para cerrar esta sesión usa "Cerrar sesión".')]);
        }

        DB::table(config('session.table', 'sessions'))->where('id', $session->id)->delete();

        $logger->record(SecurityEventType::SessionTerminated, $request->user(), metadata: [
            'dispositivo' => UserAgentSummary::from($session->user_agent)['label'],
            'ip_sesion' => $session->ip_address,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Sesión cerrada.')]);

        return back();
    }

    /**
     * Cierra todas las sesiones excepto la actual.
     */
    public function destroyOthers(Request $request, SecurityLogger $logger): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $closed = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $logger->record(SecurityEventType::OtherSessionsTerminated, $request->user(), metadata: [
            'sesiones_cerradas' => $closed,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{0} No había otras sesiones activas.|{1} Se cerró :count sesión.|[2,*] Se cerraron :count sesiones.', $closed, ['count' => $closed])]);

        return back();
    }

    /**
     * @return Collection<int, object>
     */
    private function userSessions(Request $request)
    {
        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity']);
    }

    private function fingerprint(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }
}
