<?php

namespace App\Enums;

/**
 * Ciclo de vida de un producto del catálogo.
 */
enum ProductStatus: string
{
    case Draft = 'borrador';
    case Active = 'activo';
    case Maintenance = 'mantenimiento';
    case Retired = 'retirado';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Active => 'Activo',
            self::Maintenance => 'En mantenimiento',
            self::Retired => 'Retirado',
        };
    }

    /**
     * Estados a los que se puede pasar. Un producto publicado no vuelve a
     * Borrador: así nunca se puede eliminar algo que ya se comercializó.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Active],
            self::Active => [self::Maintenance, self::Retired],
            self::Maintenance => [self::Active, self::Retired],
            self::Retired => [self::Active],
        };
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::Maintenance, self::Retired], true);
    }

    /** En uso comercial: debe conservar los requisitos de activación. */
    public function isPublished(): bool
    {
        return in_array($this, [self::Active, self::Maintenance], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
