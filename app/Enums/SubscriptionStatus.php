<?php

namespace App\Enums;

/**
 * Estado de una suscripción.
 */
enum SubscriptionStatus: string
{
    case Pending = 'pendiente';
    case Active = 'activa';
    case Grace = 'gracia';
    case Expired = 'vencida';
    case Suspended = 'suspendida';
    case Cancelled = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Active => 'Activa',
            self::Grace => 'En período de gracia',
            self::Expired => 'Vencida',
            self::Suspended => 'Suspendida',
            self::Cancelled => 'Cancelada',
        };
    }

    /**
     * Estados a los que se puede pasar. Cancelada es definitiva.
     *
     * @return list<self>
     */
    public function transitions(): array
    {
        return match ($this) {
            self::Pending => [self::Active, self::Cancelled],
            // De Activa a Vencida solo si no tiene días de gracia.
            self::Active => [self::Grace, self::Expired, self::Suspended, self::Cancelled],
            self::Grace => [self::Active, self::Expired, self::Suspended, self::Cancelled],
            self::Expired => [self::Active, self::Cancelled],
            self::Suspended => [self::Active, self::Cancelled],
            self::Cancelled => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->transitions(), true);
    }

    /** El cliente puede usar el producto. */
    public function grantsAccess(): bool
    {
        return in_array($this, [self::Active, self::Grace], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
