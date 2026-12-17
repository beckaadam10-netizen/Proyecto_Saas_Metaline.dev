<?php

namespace App\Enums;

/**
 * Qué se desarrolla para el cliente.
 */
enum SystemType: string
{
    case Website = 'sitio_web';
    case WebSystem = 'sistema_web';
    case MobileApp = 'app_movil';
    case Desktop = 'escritorio';
    case Integration = 'integracion';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Sitio web',
            self::WebSystem => 'Sistema web',
            self::MobileApp => 'Aplicación móvil',
            self::Desktop => 'Programa de escritorio',
            self::Integration => 'Integración entre sistemas',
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
