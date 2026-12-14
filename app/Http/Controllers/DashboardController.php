<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardFilterRequest;
use App\Services\Dashboard\DashboardService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard principal: resumen general de Metaline.dev.
 *
 * La ruta exige sesión, correo verificado, rol con acceso al panel y 2FA.
 * Qué secciones ve cada rol lo decide DashboardService según sus permisos.
 */
class DashboardController extends Controller
{
    public function __invoke(DashboardFilterRequest $request, DashboardService $dashboard): Response
    {
        return Inertia::render('dashboard', [
            'dashboard' => $dashboard->build($request->user(), $request->period()),
        ]);
    }
}
