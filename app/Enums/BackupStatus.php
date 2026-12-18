<?php

namespace App\Enums;

/**
 * Estado de un respaldo. "Completado" solo se alcanza verificándolo.
 */
enum BackupStatus: string
{
    case Scheduled = 'programado';
    case Running = 'en_ejecucion';
    case Completed = 'completado';
    case Failed = 'fallido';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programado',
            self::Running => 'En ejecución',
            self::Completed => 'Completado',
            self::Failed => 'Fallido',
            self::Cancelled => 'Cancelado',
        };
    }

    /** Todavía puede cambiar; los demás resultados son definitivos. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Scheduled, self::Running], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
