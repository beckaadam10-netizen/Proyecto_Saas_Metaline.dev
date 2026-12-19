<?php

namespace App\Enums;

/**
 * Gravedad de un evento o incidente. Ningún tipo de evento es crítico por
 * sí solo: lo es por lo que pasaba alrededor (SecurityEventAssessor).
 */
enum SecurityLevel: string
{
    case Info = 'informativo';
    case Low = 'bajo';
    case Medium = 'medio';
    case High = 'alto';
    case Critical = 'critico';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Informativo',
            self::Low => 'Bajo',
            self::Medium => 'Medio',
            self::High => 'Alto',
            self::Critical => 'Crítico',
        };
    }

    public function needsReview(): bool
    {
        return in_array($this, [self::High, self::Critical], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
