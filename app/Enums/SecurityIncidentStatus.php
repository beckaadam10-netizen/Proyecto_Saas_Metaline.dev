<?php

namespace App\Enums;

/**
 * Avance de un incidente. Cerrado es definitivo.
 */
enum SecurityIncidentStatus: string
{
    case Open = 'abierto';
    case Investigating = 'investigacion';
    case Treating = 'tratamiento';
    case Resolved = 'resuelto';
    case Closed = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierto',
            self::Investigating => 'En investigación',
            self::Treating => 'En tratamiento',
            self::Resolved => 'Resuelto',
            self::Closed => 'Cerrado',
        };
    }

    /** Todavía hay algo por hacer. */
    public function isPending(): bool
    {
        return in_array($this, [self::Open, self::Investigating, self::Treating], true);
    }

    /**
     * A qué estados puede pasar. De resuelto se puede volver atrás si el
     * problema reaparece; de cerrado, no.
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Open => [self::Investigating, self::Treating, self::Resolved],
            self::Investigating => [self::Treating, self::Resolved],
            self::Treating => [self::Investigating, self::Resolved],
            self::Resolved => [self::Closed, self::Investigating],
            self::Closed => [],
        };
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
