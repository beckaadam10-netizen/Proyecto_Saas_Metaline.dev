<?php

namespace App\Enums;

/**
 * Ciclo de una instalación. Lo registra el equipo: el panel no instala
 * nada por sí mismo.
 */
enum InstallationStatus: string
{
    case Pending = 'pendiente';
    case Preparing = 'preparacion';
    case Installing = 'instalando';
    case Active = 'activa';
    case Maintenance = 'mantenimiento';
    case Suspended = 'suspendida';
    case Failed = 'error';
    case Retired = 'retirada';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de instalación',
            self::Preparing => 'En preparación',
            self::Installing => 'Instalando',
            self::Active => 'Activa',
            self::Maintenance => 'En mantenimiento',
            self::Suspended => 'Suspendida',
            self::Failed => 'Error de instalación',
            self::Retired => 'Retirada',
        };
    }

    /** Todavía no quedó instalada. */
    public function isBeforeInstall(): bool
    {
        return in_array($this, [self::Pending, self::Preparing, self::Installing, self::Failed], true);
    }

    /** Ocupa su dominio, su base de datos y su lugar en el servidor. */
    public function holdsResources(): bool
    {
        return $this !== self::Retired;
    }

    /**
     * Con qué estado se puede registrar una instalación: las que ya
     * existían entran directamente como activas.
     *
     * @return list<self>
     */
    public static function initial(): array
    {
        return [self::Pending, self::Preparing, self::Installing, self::Active, self::Maintenance];
    }

    /**
     * @param  list<self>|null  $cases
     * @return list<array{value: string, label: string}>
     */
    public static function options(?array $cases = null): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], $cases ?? self::cases());
    }
}
