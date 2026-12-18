<?php

namespace App\Support;

use App\Models\Backup;
use App\Models\BackupSchedule;
use App\Models\Domain;
use App\Models\DomainCheck;
use App\Models\MonitorAlert;
use App\Models\MonitorSettings;
use App\Models\ServerIncident;

/**
 * Datos del monitoreo que recibe React.
 */
final class MonitoringPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function check(DomainCheck $check): array
    {
        return [
            'id' => $check->id,
            'checkedAt' => $check->checked_at->toIso8601String(),
            'reachable' => $check->reachable,
            'secure' => $check->secure,
            'httpStatus' => $check->http_status,
            'responseMs' => $check->response_ms,
            'problem' => $check->problem?->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function domain(Domain $domain): array
    {
        return [
            'id' => $domain->id,
            'name' => $domain->name,
            'client' => $domain->client?->trade_name,
            'sslExpiresOn' => $domain->ssl_expires_on?->toDateString(),
            'sslDaysLeft' => $domain->ssl_expires_on === null ? null : (int) today()->diffInDays($domain->ssl_expires_on),
            'sslState' => Domain::dateState($domain->ssl_expires_on),
            'check' => $domain->latestCheck ? self::check($domain->latestCheck) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function alert(MonitorAlert $alert): array
    {
        $subject = $alert->subject;

        return [
            'id' => $alert->id,
            'typeLabel' => $alert->type->label(),
            'severity' => $alert->severity->value,
            'severityLabel' => $alert->severity->label(),
            'title' => $alert->title,
            'detail' => $alert->detail,
            // Lo que la originó pudo eliminarse después.
            'href' => match (true) {
                $subject instanceof Domain => route('infrastructure.domains.show', $subject, false),
                $subject instanceof Backup => route('infrastructure.backups.show', $subject, false),
                $subject instanceof BackupSchedule => route('infrastructure.schedules.index', absolute: false),
                $subject instanceof ServerIncident => route('infrastructure.servers.show', $subject->server_id, false),
                default => null,
            },
            'openedAt' => $alert->opened_at->toIso8601String(),
            'resolvedAt' => $alert->resolved_at?->toIso8601String(),
            'acknowledgedAt' => $alert->acknowledged_at?->toIso8601String(),
            'acknowledgedBy' => $alert->acknowledger?->name,
            'acknowledgement' => $alert->acknowledgement,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function settings(MonitorSettings $settings): array
    {
        return [
            'checksEnabled' => $settings->checks_enabled,
            'failuresToAlert' => $settings->failures_to_alert,
            'expiryNoticeDays' => $settings->expiry_notice_days,
            'slowMs' => $settings->slow_ms,
        ];
    }
}
