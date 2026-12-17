<?php

namespace App\Enums;

/**
 * Prioridad de un proyecto.
 */
enum Priority: string
{
    case Low = 'baja';
    case Medium = 'media';
    case High = 'alta';
    case Urgent = 'urgente';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Baja',
            self::Medium => 'Media',
            self::High => 'Alta',
            self::Urgent => 'Urgente',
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
