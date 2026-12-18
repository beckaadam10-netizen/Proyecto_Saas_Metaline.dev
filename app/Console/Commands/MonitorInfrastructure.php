<?php

namespace App\Console\Commands;

use App\Jobs\CheckDomain;
use App\Models\Domain;
use App\Models\MonitorSettings;
use App\Services\Infrastructure\Monitoring\AlertService;
use Illuminate\Console\Command;

/**
 * Pone al día las alertas y envía a la cola la revisión de cada dominio.
 */
class MonitorInfrastructure extends Command
{
    protected $signature = 'metaline:monitorear';

    protected $description = 'Revisa los dominios vigilados y actualiza las alertas';

    public function handle(AlertService $alerts): int
    {
        $alerts->sync();

        if (! MonitorSettings::current()->checks_enabled) {
            $this->info('Las revisiones automáticas están desactivadas.');

            return self::SUCCESS;
        }

        $ids = Domain::query()->monitored()->pluck('id');
        $ids->each(fn (int $id) => CheckDomain::dispatch($id));
        $this->info("Dominios enviados a revisar: {$ids->count()}.");

        return self::SUCCESS;
    }
}
