<?php

namespace App\Services\Dashboard;

use App\Enums\DashboardSlot;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Arma el dashboard principal.
 *
 * - Solo incluye las piezas que el usuario tiene permiso de ver (la
 *   autorización ocurre aquí, en el servidor; React solo pinta lo que llega).
 * - Pide los datos a los proveedores de cada módulo (config/dashboard.php).
 * - Si ningún proveedor resuelve una pieza, devuelve cero / vacío con
 *   "available" en false: nunca se inventan cifras.
 */
class DashboardService
{
    /** @var array<string, DashboardMetricsProvider>|null */
    private ?array $providersBySlot = null;

    public function __construct(private Container $container) {}

    /**
     * @return array<string, mixed>
     */
    public function build(User $user, DashboardPeriod $period): array
    {
        return [
            'period' => $period->toArray(),
            'currency' => config('dashboard.currency', 'BOB'),
            'stats' => $this->section('stat', $user, $period),
            'charts' => [
                ...$this->section('series', $user, $period),
                ...$this->section('distribution', $user, $period),
            ],
            'tables' => $this->section('table', $user, $period),
            'alerts' => $this->alerts($user, $period),
        ];
    }

    /**
     * Alertas activas (con al menos un caso) que el usuario puede ver.
     *
     * @return list<array<string, mixed>>
     */
    public function alerts(User $user, DashboardPeriod $period): array
    {
        $alerts = [];

        foreach ($this->allowedSlots('alert', $user) as $slot) {
            $provider = $this->providerFor($slot);

            if (! $provider) {
                continue; // Módulo sin integración todavía: no hay alerta que mostrar.
            }

            $data = $provider->resolve($slot, $period, $user);

            if (($data['count'] ?? 0) > 0) {
                $alerts[] = [
                    'key' => $slot->key(),
                    'count' => (int) $data['count'],
                    'severity' => $data['severity'] ?? 'warning',
                    'title' => (string) ($data['title'] ?? ''),
                    'description' => (string) ($data['description'] ?? ''),
                    'href' => $data['href'] ?? null,
                ];
            }
        }

        return $alerts;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function section(string $kind, User $user, DashboardPeriod $period): array
    {
        $section = [];

        foreach ($this->allowedSlots($kind, $user) as $slot) {
            $provider = $this->providerFor($slot);
            $data = $provider?->resolve($slot, $period, $user) ?? [];

            $section[$slot->key()] = [
                'available' => $provider !== null,
                'module' => $slot->module(),
                ...$this->normalize($slot, $data, $period),
            ];
        }

        return $section;
    }

    /**
     * Completa la forma esperada de cada tipo de pieza.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(DashboardSlot $slot, array $data, DashboardPeriod $period): array
    {
        return match ($slot->kind()) {
            'stat' => ['value' => $data['value'] ?? 0],
            'series' => ['points' => array_map(
                fn (array $bucket) => [...$bucket, 'value' => $data['values'][$bucket['key']] ?? 0],
                $period->buckets(),
            )],
            'distribution' => ['segments' => array_values($data['segments'] ?? [])],
            'table' => ['rows' => array_values($data['rows'] ?? [])],
            default => $data,
        };
    }

    /**
     * @return list<DashboardSlot>
     */
    private function allowedSlots(string $kind, User $user): array
    {
        return array_values(array_filter(
            DashboardSlot::ofKind($kind),
            fn (DashboardSlot $slot) => $user->hasPermission($slot->permission()),
        ));
    }

    private function providerFor(DashboardSlot $slot): ?DashboardMetricsProvider
    {
        if ($this->providersBySlot === null) {
            $this->providersBySlot = [];

            foreach (config('dashboard.providers', []) as $class) {
                $provider = $this->container->make($class);

                if (! $provider instanceof DashboardMetricsProvider) {
                    throw new InvalidArgumentException("{$class} debe implementar DashboardMetricsProvider.");
                }

                foreach ($provider->slots() as $providedSlot) {
                    $this->providersBySlot[$providedSlot->value] = $provider;
                }
            }
        }

        return $this->providersBySlot[$slot->value] ?? null;
    }
}
