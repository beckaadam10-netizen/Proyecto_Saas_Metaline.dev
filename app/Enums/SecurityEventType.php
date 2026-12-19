<?php

namespace App\Enums;

/**
 * Tipos de eventos de seguridad registrados en la bitácora.
 */
enum SecurityEventType: string
{
    case Login = 'login';
    case LoginFailed = 'login_failed';
    case Lockout = 'lockout';
    case Logout = 'logout';
    case TurnstileFailed = 'turnstile_failed';

    case TwoFactorChallenged = 'two_factor_challenged';
    case TwoFactorFailed = 'two_factor_failed';
    case TwoFactorEnabled = 'two_factor_enabled';
    case TwoFactorConfirmed = 'two_factor_confirmed';
    case TwoFactorDisabled = 'two_factor_disabled';
    case RecoveryCodeUsed = 'recovery_code_used';
    case RecoveryCodesRegenerated = 'recovery_codes_regenerated';

    case PasswordResetRequested = 'password_reset_requested';
    case PasswordReset = 'password_reset';
    case PasswordChanged = 'password_changed';
    case EmailVerified = 'email_verified';
    case EmailChanged = 'email_changed';

    case SessionTerminated = 'session_terminated';
    case OtherSessionsTerminated = 'other_sessions_terminated';

    case AccountCreated = 'account_created';
    case AccountDeactivated = 'account_deactivated';
    case AccountReactivated = 'account_reactivated';
    case AccessLinkIssued = 'access_link_issued';
    case TwoFactorReset = 'two_factor_reset';
    case RoleChanged = 'role_changed';
    case AccessDenied = 'access_denied';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Inicio de sesión',
            self::LoginFailed => 'Intento de acceso fallido',
            self::Lockout => 'Acceso bloqueado por demasiados intentos',
            self::Logout => 'Cierre de sesión',
            self::TurnstileFailed => 'Verificación anti-bots no superada',
            self::TwoFactorChallenged => 'Contraseña correcta, se solicitó el código 2FA',
            self::TwoFactorFailed => 'Código 2FA incorrecto',
            self::TwoFactorEnabled => 'Configuración de 2FA iniciada',
            self::TwoFactorConfirmed => 'Autenticación en dos pasos activada',
            self::TwoFactorDisabled => 'Autenticación en dos pasos desactivada',
            self::RecoveryCodeUsed => 'Acceso con código de recuperación',
            self::RecoveryCodesRegenerated => 'Códigos de recuperación regenerados',
            self::PasswordResetRequested => 'Solicitud de recuperación de contraseña',
            self::PasswordReset => 'Contraseña restablecida',
            self::PasswordChanged => 'Contraseña cambiada',
            self::EmailVerified => 'Correo electrónico verificado',
            self::EmailChanged => 'Correo de acceso cambiado',
            self::SessionTerminated => 'Sesión cerrada en otro dispositivo',
            self::OtherSessionsTerminated => 'Se cerraron las demás sesiones',
            self::AccountCreated => 'Cuenta administrativa creada',
            self::AccountDeactivated => 'Cuenta desactivada',
            self::AccountReactivated => 'Cuenta activada de nuevo',
            self::AccessLinkIssued => 'Enlace para crear una contraseña nueva',
            self::TwoFactorReset => 'Verificación en dos pasos restablecida por un superadministrador',
            self::RoleChanged => 'Rol administrativo modificado',
            self::AccessDenied => 'Intento de abrir una sección restringida',
        };
    }

    /**
     * Gravedad para resaltar en la interfaz: info | warning | danger.
     */
    public function severity(): string
    {
        return match ($this) {
            self::LoginFailed,
            self::EmailChanged,
            self::AccountCreated,
            self::AccountDeactivated,
            self::AccountReactivated,
            self::AccessLinkIssued,
            self::AccessDenied,
            self::TwoFactorFailed,
            self::TurnstileFailed => 'warning',

            self::Lockout,
            self::TwoFactorDisabled,
            self::TwoFactorReset,
            self::RecoveryCodeUsed,
            self::RoleChanged => 'danger',

            default => 'info',
        };
    }
}
