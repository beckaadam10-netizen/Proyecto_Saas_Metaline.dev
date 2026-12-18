<?php

namespace App\Jobs;

use App\Models\Domain;
use App\Services\Infrastructure\Monitoring\AlertService;
use App\Services\Infrastructure\Monitoring\DomainChecker;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Revisa un dominio y pone al día las alertas. No se reintenta: la próxima
 * revisión llega sola.
 */
class CheckDomain implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 55;

    /** Si la cola se detuvo, no bloquea la revisión para siempre. */
    public int $uniqueFor = 600;

    public function __construct(public int $domainId) {}

    public function uniqueId(): string
    {
        return (string) $this->domainId;
    }

    public function handle(DomainChecker $checker, AlertService $alerts): void
    {
        $domain = Domain::query()->monitored()->find($this->domainId);

        if ($domain !== null && $checker->check($domain) !== null) {
            $alerts->sync();
        }
    }
}
