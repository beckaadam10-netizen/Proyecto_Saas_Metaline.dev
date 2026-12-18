<?php

namespace App\Enums;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

enum BackupFrequency: string
{
    case Daily = 'diaria';
    case Weekly = 'semanal';
    case Monthly = 'mensual';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Diaria',
            self::Weekly => 'Semanal',
            self::Monthly => 'Mensual',
            self::Manual => 'Manual, sin fecha fija',
        };
    }

    /** Primera fecha del calendario posterior al respaldo hecho. */
    public function nextAfter(CarbonInterface $start, CarbonInterface $done): ?CarbonInterface
    {
        if ($this === self::Manual) {
            return null;
        }

        $start = CarbonImmutable::parse($start->toDateString());
        $next = $start;

        // Se cuenta desde la fecha inicial para no correr los días 29 a 31.
        for ($step = 1; $next->toDateString() <= $done->toDateString(); $step++) {
            $next = match ($this) {
                self::Daily => $start->addDays($step),
                self::Weekly => $start->addWeeks($step),
                self::Monthly => $start->addMonthsNoOverflow($step),
            };
        }

        return $next;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
