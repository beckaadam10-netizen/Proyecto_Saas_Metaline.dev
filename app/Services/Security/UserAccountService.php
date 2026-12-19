<?php

namespace App\Services\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\User;
use App\Notifications\EmailAddressChanged;
use App\Services\AuditLogger;
use App\Services\SecurityLogger;
use App\Support\UserAgentSummary;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cuentas administrativas de Metaline.dev. Nunca maneja contraseñas: cada
 * persona crea la suya con un enlace de un solo uso. No tiene relación con
 * los usuarios de los sistemas de los clientes.
 */
class UserAccountService
{
    public function __construct(private AuditLogger $audit, private SecurityLogger $security, private UserSessions $sessions) {}

    /** ¿Los correos llegan de verdad? Con "log" solo se escriben en un archivo. */
    public static function mailIsReady(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    /**
     * @param  array{name: string, email: string, role: string}  $data
     */
    public function create(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor) {
            $user = new User;
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => Role::from($data['role']),
                // Nadie la conoce: se reemplaza al usar el enlace de acceso.
                'password' => Str::password(64),
                // Responde por el correo quien crea la cuenta.
                'email_verified_at' => now(),
            ])->save();

            $this->audit->record($user, 'created', "Cuenta {$user->email}", new: $user->only(['name', 'email', 'role']));
            $this->log(SecurityEventType::AccountCreated, $user, $actor, ['rol' => $user->role->value]);

            return $user;
        });
    }

    /**
     * @param  array{name: string, email: string, role: string}  $data
     */
    public function update(User $user, array $data, User $actor): void
    {
        $previousEmail = $user->email;

        DB::transaction(function () use ($user, $data, $actor) {
            $user = $this->lock($user);
            $role = Role::from($data['role']);

            if ($user->role !== $role) {
                if ($user->is($actor)) {
                    throw ValidationException::withMessages(['role' => 'No puedes cambiar tu propio rol.']);
                }

                $this->ensureAnotherSuperAdmin($user, 'role');
            }

            $user->forceFill([...Arr::only($data, ['name', 'email']), 'role' => $role]);

            if (! $user->isDirty()) {
                return;
            }

            $changes = array_keys($user->getDirty());
            $old = Arr::only($user->getOriginal(), $changes);
            $user->save();
            $this->audit->record($user, 'updated', null, $old, $user->only($changes));

            if (in_array('role', $changes, true)) {
                $this->log(SecurityEventType::RoleChanged, $user, $actor, ['rol_anterior' => $old['role']?->value, 'rol_nuevo' => $role->value]);
            }

            if (in_array('email', $changes, true)) {
                $this->log(SecurityEventType::EmailChanged, $user, $actor, ['correo_anterior' => $old['email']]);
            }
        });

        if ($data['email'] !== $previousEmail) {
            Notification::route('mail', $previousEmail)->notify(new EmailAddressChanged);
        }
    }

    public function deactivate(User $user, string $reason, User $actor): void
    {
        DB::transaction(function () use ($user, $reason, $actor) {
            $user = $this->lock($user);

            if ($user->is($actor)) {
                throw ValidationException::withMessages(['record' => 'No puedes desactivar tu propia cuenta.']);
            }

            if ($user->isDeactivated()) {
                throw ValidationException::withMessages(['record' => 'La cuenta ya está desactivada.']);
            }

            $this->ensureAnotherSuperAdmin($user, 'record');

            $user->forceFill(['deactivated_at' => now()])->save();
            $closed = $this->sessions->close($user);
            // Un enlace pendiente serviría para volver a entrar al reactivarla.
            Password::broker()->deleteToken($user);

            $this->audit->record($user, 'deactivated', $reason);
            $this->log(SecurityEventType::AccountDeactivated, $user, $actor, ['sesiones_cerradas' => $closed]);
        });
    }

    public function reactivate(User $user, User $actor): void
    {
        DB::transaction(function () use ($user, $actor) {
            $user = $this->lock($user);

            if (! $user->isDeactivated()) {
                throw ValidationException::withMessages(['record' => 'La cuenta ya está activa.']);
            }

            $user->forceFill(['deactivated_at' => null])->save();
            $this->audit->record($user, 'reactivated');
            $this->log(SecurityEventType::AccountReactivated, $user, $actor);
        });
    }

    /**
     * Enlace de un solo uso para crear una contraseña nueva. Se envía por
     * correo; si el correo no está configurado, se devuelve para entregarlo
     * en persona, una única vez.
     */
    public function sendAccessLink(User $user, User $actor): ?string
    {
        if ($user->isDeactivated()) {
            throw ValidationException::withMessages(['record' => 'La cuenta está desactivada: actívala primero.']);
        }

        $token = Password::broker()->createToken($user);
        $this->audit->record($user, 'access_link', 'Enlace para crear una contraseña nueva');
        $this->log(SecurityEventType::AccessLinkIssued, $user, $actor);

        if (self::mailIsReady()) {
            $user->sendPasswordResetNotification($token);

            return null;
        }

        return route('password.reset', ['token' => $token, 'email' => $user->email]);
    }

    /** Para quien perdió su teléfono: deberá configurarlo otra vez al entrar. */
    public function resetTwoFactor(User $user, string $reason, User $actor): void
    {
        DB::transaction(function () use ($user, $reason, $actor) {
            $user = $this->lock($user);

            if ($user->is($actor)) {
                throw ValidationException::withMessages(['record' => 'La verificación de tu cuenta se gestiona en tu configuración.']);
            }

            $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
            $this->sessions->close($user);

            $this->audit->record($user, 'two_factor_reset', $reason);
            $this->log(SecurityEventType::TwoFactorReset, $user, $actor);
        });
    }

    public function closeSessions(User $user, User $actor, ?string $exceptId = null): int
    {
        $closed = $this->sessions->close($user, $exceptId);
        $this->audit->record($user, 'sessions_closed', "Sesiones cerradas: {$closed}");
        $this->log(SecurityEventType::OtherSessionsTerminated, $user, $actor, ['sesiones_cerradas' => $closed]);

        return $closed;
    }

    /**
     * @param  object{id: string, ip_address: string|null, user_agent: string|null}  $session
     */
    public function closeSession(User $user, object $session, User $actor): void
    {
        $device = UserAgentSummary::from($session->user_agent)['label'];

        $this->sessions->delete($session->id);
        $this->audit->record($user, 'session_closed', "{$device}, IP ".($session->ip_address ?? 'sin dato'));
        $this->log(SecurityEventType::SessionTerminated, $user, $actor, ['dispositivo' => $device, 'ip_sesion' => $session->ip_address]);
    }

    private function lock(User $user): User
    {
        return User::query()->lockForUpdate()->findOrFail($user->id);
    }

    /** El panel nunca se queda sin un superadministrador que pueda entrar. */
    private function ensureAnotherSuperAdmin(User $user, string $field): void
    {
        if (! $user->isSuperAdmin() || $user->isDeactivated()) {
            return;
        }

        $others = User::query()->where('role', Role::SuperAdmin->value)->whereNull('deactivated_at')->whereKeyNot($user->id)->lockForUpdate()->count();

        if ($others === 0) {
            throw ValidationException::withMessages([$field => 'Es el único superadministrador activo.']);
        }
    }

    /**
     * El evento es de la cuenta afectada; quién lo hizo va en los datos.
     *
     * @param  array<string, scalar|null>  $metadata
     */
    private function log(SecurityEventType $type, User $user, User $actor, array $metadata = []): void
    {
        $this->security->record($type, $user, metadata: [...$metadata, 'responsable' => $actor->email]);
    }
}
