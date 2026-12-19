<?php

namespace App\Http\Controllers\Security;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Security\UserRequest;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Rules\WithoutSecrets;
use App\Services\Security\UserAccountService;
use App\Support\SecurityPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cuentas administrativas de Metaline.dev.
 */
class UserController extends Controller
{
    public function __construct(private UserAccountService $accounts) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'rol' => ['nullable', Rule::enum(Role::class)],
            'estado' => ['nullable', Rule::in(['activa', 'pendiente', 'desactivada'])],
        ]);

        $query = User::query()
            ->when(trim((string) ($filters['q'] ?? '')), function (Builder $query, string $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($filters['rol'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role));

        $byStatus = fn (string $status) => fn (Builder $query) => match ($status) {
            'desactivada' => $query->whereNotNull('deactivated_at'),
            'pendiente' => $query->whereNull('deactivated_at')->whereNull('two_factor_confirmed_at'),
            default => $query->whereNull('deactivated_at')->whereNotNull('two_factor_confirmed_at'),
        };

        return Inertia::render('security/users/index', [
            'users' => $this->withLastLogin(clone $query)
                ->when($filters['estado'] ?? null, fn (Builder $query, string $status) => $byStatus($status)($query))
                ->orderByRaw('CASE WHEN deactivated_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('name')
                ->paginate(25)->withQueryString()
                ->through(fn (User $user) => SecurityPresenter::user($user)),
            'filters' => ['q' => $filters['q'] ?? null, 'rol' => $filters['rol'] ?? null, 'estado' => $filters['estado'] ?? null],
            'statusCounts' => collect(['activa', 'pendiente', 'desactivada'])->mapWithKeys(fn (string $status) => [$status => (clone $query)->tap($byStatus($status))->count()]),
            'roles' => $this->roles(),
            'canCreate' => $request->user()->can('create', User::class),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->accounts->create($request->safe()->only(['name', 'email', 'role']), $request->user());
        $link = $this->accounts->sendAccessLink($user, $request->user());

        return $this->withLink("Cuenta de {$user->name} creada.", $link, to_route('security.users.show', $user));
    }

    public function show(Request $request, User $user): Response
    {
        Gate::authorize('viewAny', User::class);

        $actor = $request->user();
        $user = $this->withLastLogin(User::query()->whereKey($user->id))->firstOrFail();

        return Inertia::render('security/users/show', [
            'user' => SecurityPresenter::user($user),
            'isSelf' => $user->is($actor),
            'openSessions' => DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)
                ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)->count(),
            'events' => $actor->hasPermission(Permission::SecurityView)
                ? SecurityEvent::query()->where('user_id', $user->id)->latest('created_at')->latest('id')->limit(30)->get()->map(fn (SecurityEvent $event) => SecurityPresenter::event($event))
                : [],
            'history' => SecurityPresenter::userHistory(
                AuditLog::query()->whereMorphedTo('auditable', $user)->with('user:id,name')->latest('id')->limit(50)->get(),
            ),
            'roles' => $this->roles(),
            'mailReady' => UserAccountService::mailIsReady(),
            'can' => [
                'update' => $actor->can('update', $user),
                'control' => $actor->can('control', $user),
                'revokeSessions' => $actor->can('revokeSessions', $user),
            ],
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->accounts->update($user, $request->safe()->only(['name', 'email', 'role']), $request->user());

        return $this->done('Cuenta actualizada.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('control', $user);

        $this->accounts->deactivate($user, $this->confirmed($request)['reason'], $request->user());

        return $this->done('Cuenta desactivada. Sus sesiones se cerraron.');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('control', $user);

        $request->validate(['password' => ['required', 'current_password']], [], ['password' => 'contraseña']);
        $this->accounts->reactivate($user, $request->user());

        return $this->done('Cuenta activada.');
    }

    public function accessLink(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('control', $user);

        $request->validate(['password' => ['required', 'current_password']], [], ['password' => 'contraseña']);
        $link = $this->accounts->sendAccessLink($user, $request->user());

        return $this->withLink($link === null ? "Enlace enviado a {$user->email}." : 'Enlace creado.', $link, back());
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('control', $user);

        $this->accounts->resetTwoFactor($user, $this->confirmed($request)['reason'], $request->user());

        return $this->done('Verificación en dos pasos restablecida.');
    }

    public function closeSessions(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('revokeSessions', $user);

        $request->validate(['password' => ['required', 'current_password']], [], ['password' => 'contraseña']);
        $closed = $this->accounts->closeSessions($user, $request->user(), $user->is($request->user()) ? $request->session()->getId() : null);

        return $this->done($closed === 1 ? 'Se cerró 1 sesión.' : "Se cerraron {$closed} sesiones.");
    }

    /**
     * @return array{reason: string}
     */
    private function confirmed(Request $request): array
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:230', new WithoutSecrets],
            'password' => ['required', 'current_password'],
        ], [], ['reason' => 'motivo', 'password' => 'contraseña']);

        return ['reason' => $data['reason']];
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    private function withLastLogin(Builder $query): Builder
    {
        return $query->addSelect(['last_login_at' => SecurityEvent::query()->selectRaw('MAX(created_at)')
            ->whereColumn('user_id', 'users.id')
            ->whereIn('event', [SecurityEventType::Login->value])]);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function roles(): array
    {
        return array_map(fn (Role $role) => ['value' => $role->value, 'label' => $role->label()], Role::cases());
    }

    /** El enlace viaja una sola vez: no se guarda ni se puede volver a consultar. */
    private function withLink(string $message, ?string $link, RedirectResponse $response): RedirectResponse
    {
        if ($link !== null) {
            Inertia::flash('accessLink', $link);
        }

        return $this->done($message, $response);
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
