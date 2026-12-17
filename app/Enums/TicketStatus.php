<?php

namespace App\Enums;

/**
 * Estado de un ticket de soporte.
 */
enum TicketStatus: string
{
    case Open = 'abierto';
    case Reviewing = 'en_revision';
    case InProgress = 'en_proceso';
    case WaitingClient = 'pendiente_cliente';
    case Resolved = 'resuelto';
    case Closed = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierto',
            self::Reviewing => 'En revisión',
            self::InProgress => 'En proceso',
            self::WaitingClient => 'Pendiente del cliente',
            self::Resolved => 'Resuelto',
            self::Closed => 'Cerrado',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }

    /**
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Open, self::Reviewing, self::InProgress, self::WaitingClient];
    }

    /**
     * Darlo por terminado exige la solución; reabrirlo, el motivo.
     */
    public function needsText(self $target): bool
    {
        return $this->isOpen() !== $target->isOpen();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
