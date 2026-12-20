<?php

namespace App\Services\Security;

use App\Enums\SecurityEventType;
use App\Enums\SecurityLevel;
use App\Models\ApiCredential;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\User;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Resumen de seguridad. Todo sale de lo registrado; si no hay datos, cero.
 */
class SecurityOverview
{
    public function __construct(private UserSessions $sessions) {}

    /**
     * El estado es de ahora, no del período elegido, y dice por qué.
     *
     * @return array{level: string, label: string, reasons: list<array{text: string, href: string}>}
     */
    public function status(): array
    {
        $events = fn (SecurityLevel $level) => SecurityEvent::query()->where('review', SecurityEvent::REVIEW_PENDING)->where('level', $level->value)->count();
        $incidents = fn (bool $critical) => SecurityIncident::query()->pending()->when($critical, fn ($query) => $query->where('level', SecurityLevel::Critical->value))->count();
        [$criticalEvents, $highEvents, $criticalIncidents, $openIncidents] = [$events(SecurityLevel::Critical), $events(SecurityLevel::High), $incidents(true), $incidents(false)];

        $reasons = [];
        $add = function (int $count, string $one, string $many, string $route, array $query = []) use (&$reasons) {
            if ($count > 0) {
                $reasons[] = ['text' => $count === 1 ? "1 {$one}" : "{$count} {$many}", 'href' => route($route, $query, false)];
            }
        };
        $add($criticalEvents, 'evento crítico por revisar', 'eventos críticos por revisar', 'security.events.index', ['revision' => 'pendiente', 'gravedad' => 'critico']);
        $add($highEvents, 'evento alto por revisar', 'eventos altos por revisar', 'security.events.index', ['revision' => 'pendiente', 'gravedad' => 'alto']);
        $add($openIncidents, 'incidente sin resolver', 'incidentes sin resolver', 'security.incidents.index');
        $add(ApiCredential::query()->withStatus('por_vencer')->whereNull('replaced_by_id')->count(), 'credencial de API por vencer', 'credenciales de API por vencer', 'security.api.index', ['estado' => 'por_vencer']);

        [$level, $label] = match (true) {
            $criticalEvents + $criticalIncidents > 0 => ['critico', 'Requiere acción inmediata'],
            $reasons !== [] => ['atencion', 'Requiere atención'],
            default => ['normal', 'Sin pendientes'],
        };

        return compact('level', 'label', 'reasons');
    }

    /**
     * @return array<string, mixed>
     */
    public function totals(DashboardPeriod $period): array
    {
        $last = AuditLog::query()->whereNotNull('user_id')->with('user:id,name')->latest('created_at')->latest('id')->first();

        return [
            'activeUsers' => User::query()->whereNull('deactivated_at')->whereNotNull('role')->count(),
            'openSessions' => $this->sessions->open()->count(),
            'failedAttempts' => SecurityEvent::query()->whereIn('event', $this->values(self::attempts(false)))->whereBetween('created_at', [$period->start, $period->end])->count(),
            'pendingIncidents' => SecurityIncident::query()->pending()->count(),
            'criticalAlerts' => SecurityEvent::query()->where('review', SecurityEvent::REVIEW_PENDING)->where('level', SecurityLevel::Critical->value)->count(),
            'lastActivity' => $last ? ['user' => $last->user?->name, 'at' => $last->created_at->toIso8601String()] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function charts(DashboardPeriod $period): array
    {
        $today = $period->preset === DashboardPeriod::CUSTOM && $period->start->isSameDay($period->end);
        $column = $today ? $this->hour() : $period->sqlBucketExpression('created_at', SecurityEvent::query()->getConnection()->getDriverName());
        $buckets = $today
            ? array_map(fn (int $hour) => ['key' => str_pad((string) $hour, 2, '0', STR_PAD_LEFT), 'label' => "{$hour}:00"], range(0, 23))
            : $period->buckets();

        $query = SecurityEvent::query()->whereBetween('created_at', [$period->start, $period->end]);
        $count = fn (?array $types) => (clone $query)->when($types, fn ($query, array $types) => $query->whereIn('event', $this->values($types)))
            ->selectRaw("{$column} as bucket, COUNT(*) as total")->groupBy('bucket')->pluck('total', 'bucket');
        [$all, $accepted, $rejected] = [$count(null), $count(self::attempts(true)), $count(self::attempts(false))];
        $levels = (clone $query)->selectRaw('level, COUNT(*) as total')->groupBy('level')->pluck('total', 'level');

        return [
            'events' => array_map(fn (array $bucket) => ['label' => $bucket['label'], 'value' => (int) ($all[$bucket['key']] ?? 0)], $buckets),
            'access' => array_map(fn (array $bucket) => ['label' => $bucket['label'], 'accepted' => (int) ($accepted[$bucket['key']] ?? 0), 'rejected' => (int) ($rejected[$bucket['key']] ?? 0)], $buckets),
            'levels' => array_map(fn (SecurityLevel $level) => [
                'key' => $level->value,
                'label' => $level->label(),
                'value' => (int) ($levels[$level->value] ?? 0),
                'href' => route('security.events.index', ['gravedad' => $level->value, 'desde' => $period->start->toDateString(), 'hasta' => $period->end->toDateString()], false),
            ], array_reverse(SecurityLevel::cases())),
        ];
    }

    /**
     * @return list<SecurityEventType>
     */
    private static function attempts(bool $accepted): array
    {
        return $accepted
            ? [SecurityEventType::Login]
            : [SecurityEventType::LoginFailed, SecurityEventType::TwoFactorFailed, SecurityEventType::Lockout, SecurityEventType::TurnstileFailed];
    }

    private function hour(): string
    {
        return SecurityEvent::query()->getConnection()->getDriverName() === 'sqlite' ? "strftime('%H', created_at)" : "DATE_FORMAT(created_at, '%H')";
    }

    /**
     * @param  list<SecurityEventType>  $types
     * @return list<string>
     */
    private function values(array $types): array
    {
        return array_map(fn (SecurityEventType $type) => $type->value, $types);
    }
}
