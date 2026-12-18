<?php

namespace App\Enums;

/**
 * Qué ofrece un proveedor de infraestructura.
 */
enum ProviderType: string
{
    case Cloud = 'nube';
    case Vps = 'vps';
    case Hosting = 'hosting';
    case Domains = 'dominios';
    case Storage = 'almacenamiento';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Cloud => 'Nube pública',
            self::Vps => 'VPS y servidores',
            self::Hosting => 'Hosting',
            self::Domains => 'Dominios y DNS',
            self::Storage => 'Almacenamiento y respaldos',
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
