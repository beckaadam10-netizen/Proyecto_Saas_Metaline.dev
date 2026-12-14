<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Panel principal del superadministrador.
 *
 * Por ahora solo expone el estado técnico del entorno; los indicadores
 * de negocio se añadirán cuando existan los módulos correspondientes.
 */
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('dashboard', [
            'environment' => [
                'app' => config('app.name'),
                'env' => app()->environment(),
                'debug' => (bool) config('app.debug'),
                'laravel' => Application::VERSION,
                'php' => PHP_VERSION,
                'database' => $this->databaseStatus(),
            ],
        ]);
    }

    /**
     * Comprueba la conexión con la base de datos sin exponer credenciales.
     *
     * @return array{connected: bool, driver: string, version: string|null}
     */
    private function databaseStatus(): array
    {
        $connection = DB::connection();

        try {
            $connection->getPdo();

            return [
                'connected' => true,
                'driver' => $connection->getDriverName(),
                'version' => $connection->getServerVersion(),
            ];
        } catch (Throwable) {
            return [
                'connected' => false,
                'driver' => $connection->getDriverName(),
                'version' => null,
            ];
        }
    }
}
