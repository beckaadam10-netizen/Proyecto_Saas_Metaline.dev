<?php

namespace App\Enums;

enum ServerType: string
{
    case Vps = 'vps';
    case Dedicated = 'dedicado';
    case CloudInstance = 'instancia';
    case Physical = 'fisico';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Vps => 'VPS',
            self::Dedicated => 'Servidor dedicado',
            self::CloudInstance => 'Instancia cloud',
            self::Physical => 'Servidor físico',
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
