<?php

namespace App\Enums;

enum StorageType: string
{
    case Nvme = 'nvme';
    case Ssd = 'ssd';
    case Hdd = 'hdd';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Nvme => 'NVMe',
            self::Ssd => 'SSD',
            self::Hdd => 'HDD',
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
