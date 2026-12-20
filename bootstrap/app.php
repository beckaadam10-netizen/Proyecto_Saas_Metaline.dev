<?php

use App\Enums\SecurityEventType;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\ApplySecuritySettings;
use App\Http\Middleware\AuthenticateInstallation;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventDisablingTwoFactor;
use App\Http\Middleware\RequireTwoFactorAuthentication;
use App\Http\Middleware\ThrottlePasswordResetRequests;
use App\Http\Middleware\VerifyTurnstile;
use App\Services\SecurityLogger;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Antes de abrir la sesión, para que rija su duración configurada.
        $middleware->append(ApplySecuritySettings::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            AddSecurityHeaders::class,
            EnsureAccountIsActive::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            VerifyTurnstile::class,
            ThrottlePasswordResetRequests::class,
            PreventDisablingTwoFactor::class,
        ]);

        $middleware->alias([
            'two-factor.required' => RequireTwoFactorAuthentication::class,
            'installation' => AuthenticateInstallation::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Páginas de error propias (en español y con la marca de Metaline).
        // 403/404/429 siempre; 500/503 solo fuera de local, para no ocultar
        // la depuración durante el desarrollo.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            $status = $response->getStatusCode();
            $user = $request->user();

            // Un acceso denegado queda en la bitácora, una vez por minuto y ruta.
            if ($status === 403 && $user !== null) {
                $route = $request->route()?->getName() ?? $request->path();

                if (Cache::add("acceso-denegado:{$user->getAuthIdentifier()}:{$route}", true, 60)) {
                    app(SecurityLogger::class)->record(SecurityEventType::AccessDenied, $user, metadata: ['ruta' => $route, 'metodo' => $request->method()]);
                }
            }

            $handled = in_array($status, [403, 404, 429], true)
                || (! app()->environment(['local', 'testing']) && in_array($status, [500, 503], true));

            if (! $handled || $request->expectsJson()) {
                return $response;
            }

            return Inertia::render('error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
