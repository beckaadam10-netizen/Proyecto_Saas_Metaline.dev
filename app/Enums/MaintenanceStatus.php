<?php

namespace App\Enums;

/**
 * Estado de un contrato de mantenimiento. Solo se guarda si se canceló: lo
 * demás sale de sus fechas.
 */
enum MaintenanceStatus: string
{
    case Active = 'vigente';
    case Upcoming = 'por_iniciar';
    case Expired = 'vencido';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Vigente',
            self::Upcoming => 'Por iniciar',
            self::Expired => 'Vencido',
            self::Cancelled => 'Cancelado',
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
