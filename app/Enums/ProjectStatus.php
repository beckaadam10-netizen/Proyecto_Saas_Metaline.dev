<?php

namespace App\Enums;

/**
 * Estado de un sistema a la medida, en el orden en que avanza.
 */
enum ProjectStatus: string
{
    case Requested = 'solicitado';
    case Analysis = 'analisis';
    case Quoting = 'cotizacion';
    case AwaitingApproval = 'por_aprobar';
    case Approved = 'aprobado';
    case Development = 'desarrollo';
    case Testing = 'pruebas';
    case Delivery = 'entrega';
    case Finished = 'finalizado';
    case Cancelled = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Solicitado',
            self::Analysis => 'En análisis',
            self::Quoting => 'En cotización',
            self::AwaitingApproval => 'Pendiente de aprobación',
            self::Approved => 'Aprobado',
            self::Development => 'En desarrollo',
            self::Testing => 'En pruebas',
            self::Delivery => 'En entrega',
            self::Finished => 'Finalizado',
            self::Cancelled => 'Cancelado',
        };
    }

    /** Ya no hay trabajo pendiente. */
    public function isClosed(): bool
    {
        return in_array($this, self::closed(), true);
    }

    /**
     * @return list<self>
     */
    public static function closed(): array
    {
        return [self::Finished, self::Cancelled];
    }

    /** El cliente ya aprobó el trabajo: tiene que haber un presupuesto. */
    public function needsBudget(): bool
    {
        return $this !== self::Cancelled && $this->position() >= self::Approved->position();
    }

    /**
     * Avanzar es libre. Cancelar, retroceder o reabrir exige explicar por qué.
     */
    public function needsReason(self $target): bool
    {
        return $target === self::Cancelled || $target->position() < $this->position();
    }

    private function position(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
