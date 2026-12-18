<?php

namespace App\Enums;

/**
 * Solo los activos cuentan en lo estimado.
 */
enum CostStatus: string
{
    case Active = 'activo';
    case Paused = 'pausado';
    case Ended = 'finalizado';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Paused => 'Pausado',
            self::Ended => 'Finalizado',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
