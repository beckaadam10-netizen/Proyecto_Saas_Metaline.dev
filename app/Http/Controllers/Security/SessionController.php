<?php

namespace App\Http\Controllers\Security;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\UserAccountService;
use App\Services\Security\UserSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Sesiones abiertas de todo el equipo.
 */
class SessionController extends Controller
{
    public function __construct(private UserSessions $sessions) {}

    public function index(Request $request): Response
    {
        Gate::authorize(Permission::SecuritySessionsView->value);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'usuario' => ['nullable', 'integer'],
        ]);

        $query = $this->sessions->open()
            ->when($filters['usuario'] ?? null, fn ($query, int $id) => $query->where('user_id', $id))
            ->when(trim((string) ($filters['q'] ?? '')), function ($query, string $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn ($query) => $query
                    ->where('ip_address', 'like', $like)
                    ->orWhereIn('user_id', User::query()->where('name', 'like', $like)->orWhere('email', 'like', $like)->select('id')));
            });

        $page = $query->orderByDesc('last_activity')->orderBy('id')
            ->paginate(25, ['id', 'user_id', 'ip_address', 'user_agent', 'last_activity', 'started_at'])->withQueryString();
        $users = User::query()->whereIn('id', $page->pluck('user_id'))->get(['id', 'name', 'email', 'role'])->keyBy('id');
        $currentId = $request->session()->getId();
        $actor = $request->user();

        return Inertia::render('security/sessions/index', [
            'sessions' => $page->through(fn (object $session) => [
                ...$this->sessions->present($session, $currentId),
                'user' => ($user = $users->get($session->user_id)) ? ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'roleLabel' => $user->role?->label()] : null,
                'canRevoke' => $user !== null && $actor->can('revokeSessions', $user),
            ]),
            'filters' => ['q' => $filters['q'] ?? null, 'usuario' => $filters['usuario'] ?? null],
            'filteredUser' => isset($filters['usuario']) ? User::query()->whereKey($filters['usuario'])->value('name') : null,
            'lifetimeMinutes' => (int) config('session.lifetime'),
        ]);
    }

    public function destroy(Request $request, User $user, string $key, UserAccountService $accounts): RedirectResponse
    {
        Gate::authorize('revokeSessions', $user);

        $request->validate(['password' => ['required', 'current_password']], [], ['password' => 'contraseña']);
        $session = $this->sessions->find($user, $key);

        if ($session === null) {
            throw ValidationException::withMessages(['record' => 'La sesión ya no está abierta.']);
        }

        if (hash_equals($request->session()->getId(), $session->id)) {
            throw ValidationException::withMessages(['record' => 'Es la sesión que estás usando: ciérrala desde tu menú.']);
        }

        $accounts->closeSession($user, $session, $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => "Sesión de {$user->name} cerrada."]);

        return back();
    }
}
