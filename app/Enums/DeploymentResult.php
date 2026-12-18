<?php

namespace App\Enums;

enum DeploymentResult: string
{
    case Succeeded = 'exitoso';
    case Failed = 'fallido';

    public function label(): string
    {
        return match ($this) {
            self::Succeeded => 'Exitoso',
            self::Failed => 'Fallido',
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
