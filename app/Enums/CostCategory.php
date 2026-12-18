<?php

namespace App\Enums;

enum CostCategory: string
{
    case Server = 'servidor';
    case Domain = 'dominio';
    case Certificate = 'certificado';
    case Storage = 'almacenamiento';
    case Email = 'correo';
    case License = 'licencia';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Server => 'Servidor',
            self::Domain => 'Dominio',
            self::Certificate => 'Certificado SSL',
            self::Storage => 'Almacenamiento y respaldos',
            self::Email => 'Correo',
            self::License => 'Licencia o software',
            self::Other => 'Otro servicio',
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
