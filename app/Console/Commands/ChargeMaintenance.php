<?php

namespace App\Console\Commands;

use App\Models\MaintenanceContract;
use App\Services\Projects\MaintenanceService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Genera las cuentas por cobrar de las cuotas de mantenimiento próximas. Se
 * puede repetir sin efecto.
 */
class ChargeMaintenance extends Command
{
    protected $signature = 'metaline:cobrar-mantenimientos';

    protected $description = 'Genera los cobros de las cuotas de mantenimiento próximas';

    public function handle(MaintenanceService $maintenance): int
    {
        $generated = 0;
        $failed = 0;

        MaintenanceContract::query()
            ->whereNull('cancelled_at')
            ->where('price', '>', 0)
            ->whereDate('ends_on', '>=', today())
            ->whereHas('project', fn ($project) => $project->workable())
            ->with('project')
            ->lazyById()
            ->each(function (MaintenanceContract $contract) use ($maintenance, &$generated, &$failed) {
                // Cada uno en su transacción: un error no detiene a los demás.
                try {
                    $generated += $maintenance->chargeDue($contract);
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;
                }
            });

        $this->info("Cuotas generadas: {$generated}. Contratos con error: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
