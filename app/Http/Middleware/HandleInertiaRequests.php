<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Services\Dashboard\DashboardPeriod;
use App\Services\Dashboard\DashboardService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                // Solo para mostrar u ocultar elementos en la interfaz:
                // la autorización real siempre se valida en Laravel.
                'role' => $user?->role ? [
                    'value' => $user->role->value,
                    'label' => $user->role->label(),
                ] : null,
                'permissions' => $user?->permissionNames() ?? [],
            ],
            // Alertas de los últimos 7 días para la campana de la barra superior.
            // Solo para cuentas con acceso pleno al panel (rol + 2FA).
            'notifications' => fn () => $user
                && $user->hasPermission(Permission::PanelView)
                && $user->hasEnabledTwoFactorAuthentication()
                    ? app(DashboardService::class)->alerts($user, DashboardPeriod::preset('7d'))
                    : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
