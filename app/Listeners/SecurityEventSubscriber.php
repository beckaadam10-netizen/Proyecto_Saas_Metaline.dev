<?php

namespace App\Listeners;

use App\Enums\SecurityEventType;
use App\Events\TurnstileFailed;
use App\Models\User;
use App\Services\SecurityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\OtherDeviceLogout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Events\Verified;
use Illuminate\Events\Dispatcher;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Traduce los eventos de autenticación de Laravel y Fortify a la
 * bitácora de seguridad. No se duplica lógica: solo se escucha lo que
 * el framework ya emite.
 *
 * Nunca se registran credenciales: de Failed solo se toma el correo y de
 * RecoveryCodeReplaced no se guarda el código.
 */
class SecurityEventSubscriber
{
    public function __construct(private SecurityLogger $logger) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, fn (Login $event) => $this->logger->record(SecurityEventType::Login, $event->user));

        $events->listen(Failed::class, function (Failed $event) {
            $email = is_string($event->credentials['email'] ?? null) ? $event->credentials['email'] : null;

            // Fortify no dice de quién era la cuenta: se busca por el correo.
            $this->logger->record(SecurityEventType::LoginFailed, $event->user ?? User::query()->where('email', $email)->first(), $email);
        });

        $events->listen(Lockout::class, fn (Lockout $event) => $this->logger->record(
            SecurityEventType::Lockout,
            null,
            is_string($event->request->input('email')) ? $event->request->input('email') : null,
            ['ruta' => $event->request->route()?->getName()],
        ));

        $events->listen(Logout::class, fn (Logout $event) => $event->user
            ? $this->logger->record(SecurityEventType::Logout, $event->user)
            : null);

        $events->listen(TurnstileFailed::class, fn (TurnstileFailed $event) => $this->logger->record(
            SecurityEventType::TurnstileFailed,
            null,
            is_string($event->request->input('email')) ? $event->request->input('email') : null,
            ['ruta' => $event->request->route()?->getName()],
        ));

        $events->listen(TwoFactorAuthenticationChallenged::class, fn ($event) => $this->logger->record(SecurityEventType::TwoFactorChallenged, $event->user));
        $events->listen(TwoFactorAuthenticationFailed::class, fn ($event) => $this->logger->record(SecurityEventType::TwoFactorFailed, $event->user));
        $events->listen(TwoFactorAuthenticationEnabled::class, fn ($event) => $this->logger->record(SecurityEventType::TwoFactorEnabled, $event->user));
        $events->listen(TwoFactorAuthenticationConfirmed::class, fn ($event) => $this->logger->record(SecurityEventType::TwoFactorConfirmed, $event->user));
        $events->listen(TwoFactorAuthenticationDisabled::class, fn ($event) => $this->logger->record(SecurityEventType::TwoFactorDisabled, $event->user));
        $events->listen(RecoveryCodeReplaced::class, fn (RecoveryCodeReplaced $event) => $this->logger->record(SecurityEventType::RecoveryCodeUsed, $event->user));
        $events->listen(RecoveryCodesGenerated::class, fn ($event) => $this->logger->record(SecurityEventType::RecoveryCodesRegenerated, $event->user));

        $events->listen(PasswordResetLinkSent::class, fn (PasswordResetLinkSent $event) => $this->logger->record(SecurityEventType::PasswordResetRequested, $event->user));
        $events->listen(PasswordReset::class, fn (PasswordReset $event) => $this->logger->record(SecurityEventType::PasswordReset, $event->user));
        $events->listen(PasswordUpdatedViaController::class, fn (PasswordUpdatedViaController $event) => $this->logger->record(SecurityEventType::PasswordChanged, $event->user));
        $events->listen(Verified::class, fn (Verified $event) => $this->logger->record(SecurityEventType::EmailVerified, $event->user));

        $events->listen(OtherDeviceLogout::class, fn (OtherDeviceLogout $event) => $this->logger->record(SecurityEventType::OtherSessionsTerminated, $event->user));
    }
}
