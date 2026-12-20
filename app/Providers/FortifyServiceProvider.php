<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\DisableRememberMe;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\GenericPasswordResetLinkResponse;
use App\Models\SecuritySettings;
use App\Models\User;
use App\Services\TurnstileVerifier;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\CanonicalizeUsername;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // "Recuperar contraseña" no debe revelar si un correo está registrado.
        $this->app->bind(
            FailedPasswordResetLinkRequestResponse::class,
            GenericPasswordResetLinkResponse::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureAuthenticationPipeline();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        // Igual que Fortify, pero una cuenta desactivada no entra. Responde como
        // una contraseña incorrecta, para no revelar el estado de la cuenta.
        Fortify::authenticateUsing(function (Request $request): ?User {
            $provider = Auth::guard('web')->getProvider();
            $credentials = $request->only(Fortify::username(), 'password');
            $user = $provider->retrieveByCredentials($credentials);

            if (! $user instanceof User || ! $provider->validateCredentials($user, $credentials) || $user->isDeactivated()) {
                return null;
            }

            $provider->rehashPasswordIfRequired($user, $credentials);

            return $user;
        });
    }

    /**
     * Pasos del inicio de sesión.
     *
     * Replica el flujo predeterminado de Fortify y antepone los controles
     * propios de Metaline.dev. El límite de intentos lo aplica el
     * limitador "login" sobre la ruta, por eso no se incluye
     * EnsureLoginIsNotThrottled.
     */
    private function configureAuthenticationPipeline(): void
    {
        Fortify::authenticateThrough(fn (Request $request) => array_filter([
            DisableRememberMe::class,
            config('fortify.lowercase_usernames') ? CanonicalizeUsername::class : null,
            RedirectsIfTwoFactorAuthenticatable::class,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]));
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
            'turnstile' => $this->turnstileProps(),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
            'turnstile' => $this->turnstileProps(),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Datos de Turnstile para el navegador: solo la clave PÚBLICA.
     *
     * @return array{enabled: bool, siteKey: string|null}
     */
    private function turnstileProps(): array
    {
        $turnstile = app(TurnstileVerifier::class);

        return [
            'enabled' => $turnstile->enabled(),
            'siteKey' => $turnstile->siteKey(),
        ];
    }

    /**
     * Límites contra fuerza bruta.
     *
     * Al superarse, se registra el evento Lockout y se responde con un
     * mensaje en el formulario (en lugar de una página de error 429).
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $account = Str::transliterate(Str::lower((string) $request->input(Fortify::username())));
            $throttleKey = $account.'|'.$request->ip();

            return [
                // Por cuenta: frena ataques dirigidos a un correo concreto.
                Limit::perMinute(SecuritySettings::current()->login_per_minute)->by($throttleKey)
                    ->response(fn (Request $request, array $headers) => $this->lockoutResponse($request, $headers, Fortify::username(), 'auth.throttle')),
                // Por cuenta desde cualquier IP: frena ataques repartidos entre muchas.
                Limit::perMinutes(15, SecuritySettings::current()->login_per_account)->by('login-cuenta|'.$account)
                    ->response(fn (Request $request, array $headers) => $this->lockoutResponse($request, $headers, Fortify::username(), 'auth.throttle')),
                // Por IP: frena el relleno de credenciales con muchos correos distintos.
                Limit::perMinute(20)->by('login-ip|'.$request->ip())
                    ->response(fn (Request $request, array $headers) => $this->lockoutResponse($request, $headers, Fortify::username(), 'auth.throttle')),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'))
                ->response(fn (Request $request, array $headers) => $this->lockoutResponse($request, $headers, 'code', 'auth.throttle'));
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return [
                Limit::perMinute(3)->by('password-reset-minute|'.$request->ip())
                    ->response(fn (Request $request, array $headers) => $this->lockoutResponse($request, $headers, 'email', 'passwords.throttled')),
                Limit::perHour(20)->by('password-reset-hour|'.$request->ip())
                    ->response(fn (Request $request, array $headers) => $this->lockoutResponse($request, $headers, 'email', 'passwords.throttled')),
            ];
        });
    }

    /**
     * Respuesta cuando se excede un límite de intentos.
     *
     * @param  array<string, mixed>  $headers
     */
    private function lockoutResponse(Request $request, array $headers, string $field, string $messageKey): Response
    {
        event(new Lockout($request));

        $seconds = (int) ($headers['Retry-After'] ?? 60);

        return back()
            ->withInput($request->only(Fortify::username()))
            ->withErrors([$field => trans($messageKey, ['seconds' => $seconds])])
            ->withHeaders($headers);
    }
}
