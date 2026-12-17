<?php

namespace App\Enums;

/**
 * Estado de una tarea.
 */
enum TaskStatus: string
{
    case Pending = 'pendiente';
    case InProgress = 'en_curso';
    case Blocked = 'bloqueada';
    case Done = 'terminada';
    case Cancelled = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::InProgress => 'En curso',
            self::Blocked => 'Bloqueada',
            self::Done => 'Terminada',
            self::Cancelled => 'Cancelada',
        };
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Done, self::Cancelled], true);
    }

    /**
     * El porcentaje no puede contradecir al estado: una terminada está al
     * 100 y una pendiente, en 0. El 100 lo da terminarla, no el porcentaje.
     */
    public function progress(int $progress): int
    {
        return match ($this) {
            self::Done => 100,
            self::Pending => 0,
            default => min(99, max(0, $progress)),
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
