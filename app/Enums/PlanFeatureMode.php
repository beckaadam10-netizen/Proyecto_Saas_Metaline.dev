<?php

namespace App\Enums;

/**
 * Cómo ofrece un plan una funcionalidad. Si no está en el plan, no se ofrece.
 */
enum PlanFeatureMode: string
{
    case Included = 'incluida';
    case Optional = 'opcional';

    public function label(): string
    {
        return match ($this) {
            self::Included => 'Incluida',
            self::Optional => 'Opcional',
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
