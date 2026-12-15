<?php

namespace App\Enums;

enum AddressType: string
{
    case Fiscal = 'fiscal';
    case Office = 'oficina';
    case Branch = 'sucursal';
    case Shipping = 'envio';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Fiscal => 'Fiscal',
            self::Office => 'Oficina',
            self::Branch => 'Sucursal',
            self::Shipping => 'Envío',
            self::Other => 'Otra',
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
