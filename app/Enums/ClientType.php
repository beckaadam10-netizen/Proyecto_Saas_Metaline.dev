<?php

namespace App\Enums;

enum ClientType: string
{
    case Company = 'empresa';
    case Person = 'persona';

    public function label(): string
    {
        return match ($this) {
            self::Company => 'Empresa',
            self::Person => 'Persona',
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
