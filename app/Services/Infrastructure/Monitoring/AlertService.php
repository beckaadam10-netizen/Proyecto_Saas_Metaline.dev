<?php

namespace App\Services\Infrastructure\Monitoring;

use App\Enums\AlertType;
use App\Enums\BackupStatus;
use App\Enums\DomainKind;
use App\Enums\IncidentSeverity;
use App\Models\Backup;
use App\Models\BackupSchedule;
use App\Models\Domain;
use App\Models\DomainCheck;
use App\Models\MonitorAlert;
use App\Models\MonitorSettings;
use App\Models\ServerIncident;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Abre y resuelve alertas a partir de lo registrado: revisiones de
 * dominios, vencimientos, respaldos e incidencias.
 */
class AlertService
{
    public function __construct(private AuditLogger $audit) {}

    /** Deja abiertas exactamente las alertas que hoy tienen motivo. */
    public function sync(): void
    {
        Cache::lock('monitoreo-alertas', 60)->block(20, fn () => DB::transaction(function () {
            $current = $this->conditions();
            $open = MonitorAlert::query()->open()->get()->keyBy('open_key');

            foreach ($current as $key => $condition) {
                $alert = $open->get($key);

                if ($alert === null) {
                    MonitorAlert::query()->create([...$condition, 'open_key' => $key, 'opened_at' => now()]);

                    continue;
                }

                // Si se agrava, hay que volver a mirarla.
                if ($alert->severity !== $condition['severity']) {
                    $alert->forceFill(['acknowledged_at' => null, 'acknowledged_by' => null, 'acknowledgement' => null]);
                }

                $alert->fill($condition)->save();
            }

            foreach ($open->diffKeys($current) as $alert) {
                $alert->forceFill(['open_key' => null, 'resolved_at' => now()])->save();
            }
        }));
    }

    public function acknowledge(MonitorAlert $alert, string $note, User $actor): void
    {
        DB::transaction(function () use ($alert, $note, $actor) {
            if ($alert->resolved_at !== null) {
                throw ValidationException::withMessages(['record' => 'La alerta ya está resuelta.']);
            }

            $alert->forceFill(['acknowledged_at' => now(), 'acknowledged_by' => $actor->id, 'acknowledgement' => $note])->save();
            $this->audit->record($alert, 'acknowledged', $note);
        });
    }

    /**
     * @return array<string, array{type: AlertType, severity: IncidentSeverity, subject_type: string, subject_id: int, title: string, detail: string|null}>
     */
    private function conditions(): array
    {
        $found = [];
        $add = function (AlertType $type, IncidentSeverity $severity, Model $subject, string $title, ?string $detail = null) use (&$found) {
            $found["{$type->value}:{$subject->getKey()}"] = [
                'type' => $type,
                'severity' => $severity,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => $subject->getKey(),
                'title' => mb_strimwidth($title, 0, 250, '…'),
                'detail' => $detail === null ? null : mb_strimwidth($detail, 0, 490, '…'),
            ];
        };

        $this->domainConditions($add);

        foreach (Backup::query()->needsAttention()->get() as $backup) {
            $backup->status === BackupStatus::Failed
                ? $add(AlertType::BackupFailed, IncidentSeverity::High, $backup, "Falló el respaldo {$backup->name}", $backup->failure_reason)
                : $add(AlertType::BackupUnresolved, IncidentSeverity::Low, $backup, "Falta el resultado del respaldo {$backup->name}", "Estaba programado para el {$backup->scheduled_for->format('d/m/Y H:i')}.");
        }

        foreach (BackupSchedule::query()->overdue()->get() as $schedule) {
            $add(AlertType::BackupMissing, IncidentSeverity::Medium, $schedule, "Falta un respaldo de {$schedule->name}", "Debía hacerse el {$schedule->next_run_on->format('d/m/Y')}.");
        }

        foreach (ServerIncident::query()->whereNull('resolved_at')->with('server:id,name')->get() as $incident) {
            $add(AlertType::ServerIncident, $incident->severity, $incident, "{$incident->server->name}: {$incident->title}", $incident->description);
        }

        return $found;
    }

    private function domainConditions(callable $add): void
    {
        $settings = MonitorSettings::current();

        foreach (Domain::query()->needsAttention()->get() as $domain) {
            foreach ([
                [AlertType::Certificate, 'El certificado SSL de', $domain->ssl_expires_on],
                [AlertType::DomainExpiry, 'El dominio', $domain->kind === DomainKind::Domain ? $domain->expires_on : null],
            ] as [$type, $subject, $date]) {
                $state = Domain::dateState($date);

                if ($state === 'vencido' || $state === 'por_vencer') {
                    $add($type, $state === 'vencido' ? IncidentSeverity::Critical : IncidentSeverity::Medium, $domain, "{$subject} {$domain->name} ".$this->expiryText($date));
                }
            }
        }

        if (! $settings->checks_enabled) {
            return;
        }

        foreach (Domain::query()->monitored()->get() as $domain) {
            // Las que no se pudieron hacer no cuentan ni a favor ni en contra.
            $checks = $domain->checks()->whereNotNull('reachable')->latest('id')->limit($settings->failures_to_alert)->get();

            if ($checks->count() < $settings->failures_to_alert) {
                continue;
            }

            if ($checks->every(fn (DomainCheck $check) => $check->reachable === false)) {
                $add(AlertType::DomainDown, IncidentSeverity::Critical, $domain, "{$domain->name} no está disponible", $checks->first()->problem?->label());
            } elseif ($settings->slow_ms !== null && $checks->every(fn (DomainCheck $check) => $check->response_ms > $settings->slow_ms)) {
                $add(AlertType::DomainSlow, IncidentSeverity::Low, $domain, "{$domain->name} responde lento", "La última respuesta tardó {$checks->first()->response_ms} ms; el límite es {$settings->slow_ms} ms.");
            }
        }
    }

    private function expiryText(CarbonInterface $date): string
    {
        return ($date->lessThan(today()) ? 'venció el ' : 'vence el ').$date->format('d/m/Y');
    }
}
