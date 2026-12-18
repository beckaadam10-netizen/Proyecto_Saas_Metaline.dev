<?php

namespace App\Enums;

enum DomainKind: string
{
    case Domain = 'dominio';
    case Subdomain = 'subdominio';

    public function label(): string
    {
        return match ($this) {
            self::Domain => 'Dominio',
            self::Subdomain => 'Subdominio',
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
