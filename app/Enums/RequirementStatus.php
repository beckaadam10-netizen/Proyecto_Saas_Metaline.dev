<?php

namespace App\Enums;

/**
 * Avance de un requerimiento.
 */
enum RequirementStatus: string
{
    case Pending = 'pendiente';
    case InProgress = 'en_proceso';
    case Done = 'cumplido';
    case Discarded = 'descartado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::InProgress => 'En proceso',
            self::Done => 'Cumplido',
            self::Discarded => 'Descartado',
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
