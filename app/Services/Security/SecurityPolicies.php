<?php

namespace App\Services\Security;

use App\Enums\Role;
use App\Http\Middleware\AuthenticateInstallation;
use App\Models\ApiCredential;
use App\Models\SecuritySettings;
use App\Models\User;
use App\Services\TurnstileVerifier;

/**
 * Políticas vigentes, leídas de la configuración real: si algo cambia en el
 * sistema, aquí se ve. Lo que está pendiente se dice, no se disimula.
 */
class SecurityPolicies
{
    /** Claves públicas de prueba de Cloudflare: aceptan a cualquiera. */
    private const TURNSTILE_TEST = '/^[123]x0{10,}/';

    /**
     * @return list<array{title: string, rules: list<array{text: string, ok: bool}>}>
     */
    public function all(): array
    {
        $settings = SecuritySettings::current();
        $superAdmins = User::query()->where('role', Role::SuperAdmin->value)->whereNull('deactivated_at')->count();
        $withoutTwoFactor = User::query()->whereNull('deactivated_at')->whereNull('two_factor_confirmed_at')->count();

        return [
            ['title' => 'Contraseñas', 'rules' => [
                $this->rule("Mínimo {$settings->password_min} caracteres, con mayúsculas, minúsculas, números y símbolos."),
                $this->rule('Se guardan de forma irreversible: nadie puede leerlas, ni Metaline.'),
                $this->rule('Cambiarla cierra las demás sesiones; restablecerla, todas.'),
                $this->rule(app()->isProduction() ? 'Se rechazan las que aparecen en filtraciones conocidas.' : 'En producción se rechazarán las que aparecen en filtraciones conocidas.'),
            ]],
            ['title' => 'Intentos fallidos', 'rules' => [
                $this->rule("Máximo {$settings->login_per_minute} intentos por minuto para una cuenta desde un mismo lugar."),
                $this->rule("Máximo {$settings->login_per_account} intentos cada 15 minutos por cuenta, vengan de donde vengan."),
                $this->rule('El código de verificación admite 5 intentos por minuto.'),
            ]],
            ['title' => 'Sesiones', 'rules' => [
                $this->rule("Se cierran tras {$settings->session_minutes} minutos sin uso."),
                $this->rule('No existe la opción "Recordarme".'),
                $this->rule('Los datos de la sesión se guardan cifrados.', (bool) config('session.encrypt')),
            ]],
            ['title' => 'Verificación en dos pasos', 'rules' => [
                $this->rule('Obligatoria para todas las cuentas; nadie puede desactivarla.'),
                $this->rule($withoutTwoFactor === 0
                    ? 'Todas las cuentas activas la tienen configurada.'
                    : ($withoutTwoFactor === 1 ? '1 cuenta activa todavía no la configuró: no puede ver el panel hasta hacerlo.' : "{$withoutTwoFactor} cuentas activas todavía no la configuraron: no pueden ver el panel hasta hacerlo."), $withoutTwoFactor === 0),
            ]],
            ['title' => 'Acceso administrativo', 'rules' => [
                $this->rule('El registro público está cerrado: solo un superadministrador crea cuentas.'),
                $this->rule('Cada rol ve solo lo suyo, comprobado en el servidor.'),
                $this->rule('Las operaciones delicadas piden la contraseña de quien las hace.'),
                $this->rule($superAdmins > 1 ? "Hay {$superAdmins} superadministradores activos." : 'Solo hay un superadministrador: si pierde el acceso, habrá que recuperarlo desde el servidor.', $superAdmins > 1),
            ]],
            ['title' => 'Credenciales', 'rules' => [
                $this->rule('Cada instalación tiene la suya; ninguna se comparte.'),
                $this->rule('Su secreto se muestra una sola vez y se guarda cifrado.'),
                $this->rule('Vencen siempre: '.$settings->api_days.' días de forma habitual y '.ApiCredential::MAX_DAYS.' como máximo.'),
            ]],
            ['title' => 'API', 'rules' => [
                $this->rule('Toda solicitud va firmada y no se puede repetir.'),
                $this->rule('Se rechazan las que tengan más de '.(AuthenticateInstallation::WINDOW_SECONDS / 60).' minutos de diferencia.'),
                $this->rule("Máximo {$settings->api_per_minute} solicitudes por minuto."),
            ]],
            ['title' => 'Auditoría', 'rules' => [
                $this->rule('Nadie puede editar ni borrar registros desde el panel.'),
                $this->rule("Los accesos se conservan {$settings->events_months} meses; los cambios en los módulos, sin límite."),
                $this->rule('No guarda contraseñas, códigos ni secretos.'),
            ]],
        ];
    }

    /**
     * Lo que hace falta antes de abrir el panel a internet.
     *
     * @return list<array{text: string, ok: bool}>
     */
    public function production(): array
    {
        $siteKey = (string) app(TurnstileVerifier::class)->siteKey();

        return [
            $this->rule('La dirección del panel usa HTTPS.', str_starts_with((string) config('app.url'), 'https://')),
            $this->rule('Las cookies solo viajan por HTTPS.', (bool) config('session.secure')),
            $this->rule('Los detalles de los errores están ocultos.', ! config('app.debug')),
            $this->rule('El entorno es el de producción.', app()->isProduction()),
            $this->rule('Turnstile usa claves reales.', app(TurnstileVerifier::class)->enabled() && $siteKey !== '' && preg_match(self::TURNSTILE_TEST, $siteKey) !== 1),
            $this->rule('Los correos se envían de verdad.', UserAccountService::mailIsReady()),
        ];
    }

    /**
     * @return array{text: string, ok: bool}
     */
    private function rule(string $text, bool $ok = true): array
    {
        return compact('text', 'ok');
    }
}
