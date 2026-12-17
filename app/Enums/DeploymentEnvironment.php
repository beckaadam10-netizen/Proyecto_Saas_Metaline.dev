<?php

namespace App\Enums;

/**
 * Ambiente donde está instalado un sistema.
 */
enum DeploymentEnvironment: string
{
    case Production = 'produccion';
    case Testing = 'pruebas';
    case Development = 'desarrollo';

    public function label(): string
    {
        return match ($this) {
            self::Production => 'Producción',
            self::Testing => 'Pruebas',
            self::Development => 'Desarrollo',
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
