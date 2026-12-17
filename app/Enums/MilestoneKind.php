<?php

namespace App\Enums;

/**
 * Por qué se cobra cada parte de un proyecto.
 */
enum MilestoneKind: string
{
    case Advance = 'anticipo';
    case Stage = 'etapa';
    case Milestone = 'hito';
    case Delivery = 'entrega';
    case Extra = 'adicional';

    public function label(): string
    {
        return match ($this) {
            self::Advance => 'Anticipo',
            self::Stage => 'Por etapa',
            self::Milestone => 'Por hito',
            self::Delivery => 'Contra entrega',
            self::Extra => 'Adicional',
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
