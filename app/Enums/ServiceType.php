<?php

namespace App\Enums;

/**
 * Línea de negocio a la que corresponde un cobro.
 */
enum ServiceType: string
{
    case Subscription = 'suscripcion';
    case Project = 'proyecto';
    case Maintenance = 'mantenimiento';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Subscription => 'Suscripción SaaS',
            self::Project => 'Sistema a la medida',
            self::Maintenance => 'Mantenimiento',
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
