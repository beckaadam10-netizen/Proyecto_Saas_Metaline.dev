<?php

namespace App\Enums;

/**
 * Compartido: varias instalaciones aisladas en el mismo servidor.
 * Exclusivo: todo el servidor para un cliente.
 */
enum ServerMode: string
{
    case Shared = 'compartido';
    case Exclusive = 'exclusivo';

    public function label(): string
    {
        return match ($this) {
            self::Shared => 'Compartido',
            self::Exclusive => 'Exclusivo',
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
