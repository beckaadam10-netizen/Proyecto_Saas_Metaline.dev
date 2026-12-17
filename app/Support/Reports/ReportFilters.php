<?php

namespace App\Support\Reports;

use App\Enums\Currency;
use App\Enums\ServiceType;
use App\Models\Client;
use App\Models\SaasProduct;
use App\Support\BillingPresenter;
use App\Support\PlanPresenter;
use Carbon\CarbonImmutable;

/**
 * Filtros comunes del panel financiero y de los reportes. Los importes
 * nunca se suman entre monedas: siempre se elige una.
 */
final class ReportFilters
{
    public const GROUPINGS = ['dia', 'mes', 'anio'];

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly Currency $currency,
        public readonly ?int $clientId = null,
        public readonly ?ServiceType $serviceType = null,
        public readonly ?int $productId = null,
        public readonly string $grouping = 'mes',
    ) {}

    /** Del 1 de enero hasta hoy, en la moneda principal. */
    public static function defaults(): self
    {
        return new self(
            CarbonImmutable::today()->startOfYear(),
            CarbonImmutable::today(),
            Currency::from(config('dashboard.currency')),
        );
    }

    /**
     * Para el frontend: los mismos nombres que la query string.
     *
     * @return array{desde: string, hasta: string, moneda: string, cliente: int|null, tipo: string|null, producto: int|null, agrupar: string}
     */
    public function toArray(): array
    {
        return [
            'desde' => $this->from->toDateString(),
            'hasta' => $this->to->toDateString(),
            'moneda' => $this->currency->value,
            'cliente' => $this->clientId,
            'tipo' => $this->serviceType?->value,
            'producto' => $this->productId,
            'agrupar' => $this->grouping,
        ];
    }

    /**
     * Opciones de los filtros.
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    public static function options(): array
    {
        return [
            'clients' => BillingPresenter::clientOptions(),
            'products' => PlanPresenter::productOptions(includeRetired: true),
            'currencies' => Currency::options(),
            'serviceTypes' => ServiceType::options(),
            'groupings' => [
                ['value' => 'dia', 'label' => 'Por día'],
                ['value' => 'mes', 'label' => 'Por mes'],
                ['value' => 'anio', 'label' => 'Por año'],
            ],
        ];
    }

    /**
     * Los filtros aplicados, en texto, para los archivos exportados.
     *
     * @return list<string>
     */
    public function describe(bool $withPeriod = true): array
    {
        return array_values(array_filter([
            $withPeriod ? 'Período: '.$this->from->format('d/m/Y').' al '.$this->to->format('d/m/Y') : null,
            'Moneda: '.$this->currency->label(),
            $this->clientId ? 'Cliente: '.Client::query()->whereKey($this->clientId)->value('trade_name') : null,
            $this->serviceType ? 'Tipo de operación: '.$this->serviceType->label() : null,
            $this->productId ? 'Producto: '.SaasProduct::query()->whereKey($this->productId)->value('name') : null,
        ]));
    }
}
