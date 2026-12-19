<?php

namespace App\Http\Controllers\Settings;

use App\Enums\SecurityEventType;
use App\Http\Controllers\Controller;
use App\Services\Security\UserSessions;
use App\Services\SecurityLogger;
use App\Support\UserAgentSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gestión de las sesiones propias. Las de todo el equipo se ven en
 * Seguridad (App\Http\Controllers\Security\SessionController).
 */
class SessionController extends Controller
{
    public function __construct(private UserSessions $sessions) {}

    public function index(Request $request): Response
    {
        $currentId = $request->session()->getId();

        return Inertia::render('settings/sessions', [
            'sessions' => $this->sessions->open()
                ->where('user_id', $request->user()->getAuthIdentifier())
                ->orderByDesc('last_activity')
                ->get(['id', 'ip_address', 'user_agent', 'last_activity', 'started_at'])
                ->map(fn (object $session) => $this->sessions->present($session, $currentId))
                ->sortByDesc('isCurrent')
                ->values(),
            'lifetimeMinutes' => (int) config('session.lifetime'),
        ]);
    }

    /**
     * Cierra una sesión concreta (de otro dispositivo).
     */
    public function destroy(Request $request, string $key, SecurityLogger $logger): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        $session = $this->sessions->find($request->user(), $key);

        abort_if($session === null, 404);

        if (hash_equals($request->session()->getId(), $session->id)) {
            return back()->withErrors(['password' => __('Para cerrar esta sesión usa "Cerrar sesión".')]);
        }

        $this->sessions->delete($session->id);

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

        $closed = $this->sessions->close($request->user(), $request->session()->getId());

        $logger->record(SecurityEventType::OtherSessionsTerminated, $request->user(), metadata: [
            'sesiones_cerradas' => $closed,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{0} No había otras sesiones activas.|{1} Se cerró :count sesión.|[2,*] Se cerraron :count sesiones.', $closed, ['count' => $closed])]);

        return back();
    }
}
