<?php

namespace App\Enums;

/**
 * Ciclo de vida de un plan. Un plan activado no vuelve a Borrador, para que
 * nunca se pueda eliminar algo que ya se pudo contratar.
 */
enum PlanStatus: string
{
    case Draft = 'borrador';
    case Active = 'activo';
    case Inactive = 'inactivo';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Active => 'Activo',
            self::Inactive => 'Inactivo',
        };
    }

    /**
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft, self::Inactive => [self::Active],
            self::Active => [self::Inactive],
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
