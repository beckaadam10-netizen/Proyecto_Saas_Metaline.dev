<?php

namespace App\Enums;

/**
 * Motivo de un ticket de soporte.
 */
enum TicketCategory: string
{
    case Error = 'error';
    case Question = 'consulta';
    case Improvement = 'mejora';
    case Access = 'acceso';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Error => 'Error',
            self::Question => 'Consulta',
            self::Improvement => 'Mejora',
            self::Access => 'Acceso',
            self::Other => 'Otro',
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
