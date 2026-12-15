<?php

namespace App\Enums;

/**
 * Origen comercial del cliente (cómo llegó a Metaline.dev).
 */
enum ClientSource: string
{
    case Referral = 'referido';
    case Website = 'sitio_web';
    case SocialMedia = 'redes_sociales';
    case Event = 'evento';
    case Outreach = 'prospeccion';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Referral => 'Referido',
            self::Website => 'Sitio web',
            self::SocialMedia => 'Redes sociales',
            self::Event => 'Evento',
            self::Outreach => 'Prospección directa',
            self::Other => 'Otro',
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
