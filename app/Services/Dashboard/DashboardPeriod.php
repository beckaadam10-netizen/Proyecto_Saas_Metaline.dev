<?php

namespace App\Services\Dashboard;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * Período de consulta del dashboard.
 *
 * Los gráficos se agrupan por día (hasta 31 días) o por mes.
 */
final class DashboardPeriod
{
    public const PRESETS = ['7d', '30d', '90d', '12m'];

    public const CUSTOM = 'personalizado';

    public const DEFAULT_PRESET = '30d';

    private function __construct(
        public readonly string $preset,
        public readonly CarbonImmutable $start,
        public readonly CarbonImmutable $end,
    ) {}

    public static function preset(string $preset, ?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();
        $end = $now->endOfDay();

        $start = match ($preset) {
            '7d' => $now->subDays(6),
            '90d' => $now->subDays(89),
            '12m' => $now->subMonths(11)->startOfMonth(),
            default => $now->subDays(29),
        };

        return new self(in_array($preset, self::PRESETS, true) ? $preset : self::DEFAULT_PRESET, $start->startOfDay(), $end);
    }

    public static function custom(CarbonImmutable $from, CarbonImmutable $to): self
    {
        return new self(self::CUSTOM, $from->startOfDay(), $to->endOfDay());
    }

    /**
     * "day" si el rango es de hasta 31 días; si no, "month".
     */
    public function granularity(): string
    {
        return $this->start->diffInDays($this->end) < 31 ? 'day' : 'month';
    }

    /**
     * Intervalos del eje X, en orden y sin huecos.
     *
     * @return list<array{key: string, label: string}>
     */
    public function buckets(): array
    {
        $byDay = $this->granularity() === 'day';

        $period = $byDay
            ? CarbonPeriod::create($this->start, '1 day', $this->end)
            : CarbonPeriod::create($this->start->startOfMonth(), '1 month', $this->end);

        $buckets = [];

        foreach ($period as $date) {
            $date = CarbonImmutable::instance($date);

            $buckets[] = [
                'key' => $date->format($byDay ? 'Y-m-d' : 'Y-m'),
                'label' => $byDay ? $date->translatedFormat('j M') : $date->translatedFormat('M Y'),
            ];
        }

        return $buckets;
    }

    /**
     * Expresión SQL que agrupa una columna de fecha por intervalo, con las
     * mismas claves que buckets() ("Y-m-d" o "Y-m").
     * Compatible con MySQL/MariaDB (producción) y SQLite (pruebas).
     */
    public function sqlBucketExpression(string $column, string $driver): string
    {
        $format = $this->granularity() === 'day' ? '%Y-%m-%d' : '%Y-%m';

        return $driver === 'sqlite'
            ? "strftime('{$format}', {$column})"
            : "DATE_FORMAT({$column}, '{$format}')";
    }

    public function label(): string
    {
        return match ($this->preset) {
            '7d' => 'Últimos 7 días',
            '30d' => 'Últimos 30 días',
            '90d' => 'Últimos 90 días',
            '12m' => 'Últimos 12 meses',
            default => $this->start->translatedFormat('j M Y').' – '.$this->end->translatedFormat('j M Y'),
        };
    }

    /**
     * @return array{preset: string, from: string, to: string, label: string, granularity: string}
     */
    public function toArray(): array
    {
        return [
            'preset' => $this->preset,
            'from' => $this->start->toDateString(),
            'to' => $this->end->toDateString(),
            'label' => $this->label(),
            'granularity' => $this->granularity(),
        ];
    }
}
