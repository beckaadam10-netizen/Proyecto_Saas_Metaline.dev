<?php

namespace App\Services\Dashboard\Contracts;

use App\Enums\DashboardSlot;
use App\Models\User;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Contrato que implementa cada módulo para aportar datos al dashboard.
 *
 * Para conectar un módulo nuevo (por ejemplo, Clientes):
 *  1. Crear una clase que implemente esta interfaz.
 *  2. Registrarla en config/dashboard.php → "providers".
 *
 * El DashboardService ya comprobó el permiso de la pieza antes de llamar a
 * resolve(). Las consultas deben ser agregadas (COUNT/SUM/GROUP BY) y cargar
 * relaciones con eager loading para evitar N+1.
 *
 * Formato que devuelve resolve() según el tipo de pieza:
 *  - stat:         ['value' => int|float]
 *  - series:       ['values' => ['<clave de intervalo>' => int|float, ...]]
 *  - distribution: ['segments' => [['key' => string, 'label' => string, 'value' => int], ...]]
 *  - table:        ['rows' => list<array<string, mixed>>]
 *  - alert:        ['count' => int, 'severity' => 'warning'|'danger', 'title' => string, 'description' => string, 'href' => ?string]
 */
interface DashboardMetricsProvider
{
    /**
     * Piezas que este proveedor sabe resolver.
     *
     * @return list<DashboardSlot>
     */
    public function slots(): array;

    /**
     * @return array<string, mixed>
     */
    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array;
}
