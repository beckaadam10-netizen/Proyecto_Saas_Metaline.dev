<?php

namespace App\Enums;

/**
 * Estado registrado de un dominio. "Vencido" no se guarda: se deduce de
 * la fecha de vencimiento.
 */
enum DomainStatus: string
{
    case Active = 'activo';
    case Setup = 'configuracion';
    case Suspended = 'suspendido';
    case Transferred = 'transferido';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Activo',
            self::Setup => 'En configuración',
            self::Suspended => 'Suspendido',
            self::Transferred => 'Transferido',
            self::Cancelled => 'Cancelado',
        };
    }

    /** Ya no es de Metaline ni del cliente: no genera avisos. */
    public function isClosed(): bool
    {
        return in_array($this, [self::Transferred, self::Cancelled], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
