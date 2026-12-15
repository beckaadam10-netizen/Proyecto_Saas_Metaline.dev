<?php

namespace App\Enums;

/**
 * Arquitectura multi-tenant de un producto SaaS. Los sistemas independientes
 * no son una opción: tendrán su propio módulo.
 */
enum ProductArchitecture: string
{
    case SharedDatabase = 'base_compartida';
    case DatabasePerTenant = 'base_por_cliente';
    case Hybrid = 'hibrida';

    public function label(): string
    {
        return match ($this) {
            self::SharedDatabase => 'Base de datos compartida',
            self::DatabasePerTenant => 'Base de datos por cliente',
            self::Hybrid => 'Híbrida',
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
