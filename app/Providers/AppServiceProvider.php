<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Listeners\SecurityEventSubscriber;
use App\Models\SecuritySettings;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->allowUploadsInLocalServer();

        // API de instalaciones: por clave y origen (nadie agota el cupo de otro), y por IP.
        RateLimiter::for('installations', fn (Request $request) => [
            Limit::perMinute(SecuritySettings::current()->api_per_minute)->by('api-clave|'.Str::limit((string) $request->header('X-Metaline-Key'), 40, '').'|'.$request->ip()),
            Limit::perMinute(SecuritySettings::current()->api_per_minute * 2)->by('api-ip|'.$request->ip()),
        ]);

        // Bitácora de seguridad: escucha los eventos de Laravel y Fortify.
        Event::subscribe(SecurityEventSubscriber::class);

        // Los identificadores de las rutas de los módulos siempre son numéricos.
        foreach ([
            'client', 'contact', 'address', 'note',
            'product', 'category', 'module', 'feature', 'version', 'domain',
            'limit', 'plan', 'price', 'subscription', 'obligation', 'payment', 'method', 'attachment', 'document', 'project', 'quotation', 'milestone',
            'requirement', 'stage', 'task', 'deliverable', 'contract', 'ticket',
            'provider', 'server', 'incident', 'installation', 'dnsRecord', 'database', 'size', 'backup', 'schedule', 'restore', 'alert', 'cost', 'user', 'securityEvent', 'securityIncident', 'credential',
        ] as $parameter) {
            Route::pattern($parameter, '[0-9]+');
        }
    }

    /**
     * Registra cada permiso del panel como Gate.
     *
     * Permite proteger rutas con `can:clientes.ver`, usar `$user->can()`
     * y `@can` sin depender de lo que muestre el frontend.
     */
    protected function configureAuthorization(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => $user->hasPermission($permission));
        }
    }

    /**
     * En Windows, `php artisan serve` no pasa TEMP al servidor: PHP intentaría
     * guardar las subidas en C:\Windows y fallarían. No afecta a producción.
     */
    protected function allowUploadsInLocalServer(): void
    {
        if ($this->app->runningInConsole()) {
            array_push(ServeCommand::$passthroughVariables, 'TEMP', 'TMP');
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Política de contraseñas del panel: se aplica en todos los entornos.
        // La consulta de filtraciones (uncompromised) usa un servicio externo,
        // por eso solo se activa en producción.
        Password::defaults(function (): Password {
            $rule = Password::min(SecuritySettings::current()->password_min)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols();

            return app()->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}
