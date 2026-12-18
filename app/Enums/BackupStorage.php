<?php

namespace App\Enums;

/**
 * Dónde queda la copia. Solo se anota: no hay conexión con S3 ni con otros.
 */
enum BackupStorage: string
{
    case SameServer = 'mismo_servidor';
    case OtherServer = 'otro_servidor';
    case ObjectStorage = 's3';
    case Provider = 'proveedor';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::SameServer => 'El mismo servidor',
            self::OtherServer => 'Otro servidor',
            self::ObjectStorage => 'Almacenamiento S3 o compatible',
            self::Provider => 'Copia del proveedor (snapshot)',
            self::Other => 'Otro lugar',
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
