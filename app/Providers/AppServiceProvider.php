<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Listeners\SecurityEventSubscriber;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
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

        // Bitácora de seguridad: escucha los eventos de Laravel y Fortify.
        Event::subscribe(SecurityEventSubscriber::class);

        // Los identificadores de las rutas de clientes siempre son numéricos.
        Route::pattern('client', '[0-9]+');
        Route::pattern('contact', '[0-9]+');
        Route::pattern('address', '[0-9]+');
        Route::pattern('note', '[0-9]+');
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
            $rule = Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols();

            return app()->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}
