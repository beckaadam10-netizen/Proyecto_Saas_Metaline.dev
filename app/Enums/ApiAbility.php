<?php

namespace App\Enums;

/**
 * Lo que una instalación puede hacer en la API. Cada punto de entrada nuevo
 * suma aquí su permiso; ninguna credencial existente lo recibe sola.
 */
enum ApiAbility: string
{
    case ReportStatus = 'estado.informar';

    public function label(): string
    {
        return match ($this) {
            self::ReportStatus => 'Informar que está activa y su versión',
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
