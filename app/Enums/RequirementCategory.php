<?php

namespace App\Enums;

/**
 * Clase de requerimiento.
 */
enum RequirementCategory: string
{
    case Functional = 'funcional';
    case NonFunctional = 'no_funcional';
    case Technical = 'tecnico';
    case Security = 'seguridad';
    case Integration = 'integracion';

    public function label(): string
    {
        return match ($this) {
            self::Functional => 'Funcional',
            self::NonFunctional => 'No funcional',
            self::Technical => 'Técnico',
            self::Security => 'Seguridad',
            self::Integration => 'Integración',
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
