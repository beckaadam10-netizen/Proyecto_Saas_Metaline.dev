<?php

namespace App\Enums;

/**
 * Qué se hizo en un despliegue registrado.
 */
enum DeploymentKind: string
{
    case Install = 'instalacion';
    case Update = 'actualizacion';
    case Rollback = 'reversion';

    public function label(): string
    {
        return match ($this) {
            self::Install => 'Instalación',
            self::Update => 'Actualización',
            self::Rollback => 'Reversión',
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
