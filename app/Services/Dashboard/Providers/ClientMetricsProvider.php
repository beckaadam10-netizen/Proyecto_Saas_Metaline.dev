<?php

namespace App\Services\Dashboard\Providers;

use App\Enums\DashboardSlot;
use App\Models\Client;
use App\Models\User;
use App\Services\Dashboard\Contracts\DashboardMetricsProvider;
use App\Services\Dashboard\DashboardPeriod;

/**
 * Aporta al dashboard los datos del módulo de clientes:
 * total de clientes, nuevos clientes por intervalo y clientes recientes.
 *
 * "Nuevo cliente" = fecha de registro (registered_at) dentro del período.
 */
class ClientMetricsProvider implements DashboardMetricsProvider
{
    private const RECENT_LIMIT = 6;

    public function slots(): array
    {
        return [DashboardSlot::Clients, DashboardSlot::NewClientsChart, DashboardSlot::RecentClients];
    }

    public function resolve(DashboardSlot $slot, DashboardPeriod $period, User $user): array
    {
        return match ($slot) {
            DashboardSlot::Clients => ['value' => Client::query()->count()],
            DashboardSlot::NewClientsChart => ['values' => $this->newClients($period)],
            DashboardSlot::RecentClients => ['rows' => $this->recentClients($period)],
            default => [],
        };
    }

    /**
     * Una sola consulta agrupada por intervalo.
     *
     * @return array<string, int>
     */
    private function newClients(DashboardPeriod $period): array
    {
        $query = Client::query();
        $bucket = $period->sqlBucketExpression('registered_at', $query->getConnection()->getDriverName());

        return $query
            ->selectRaw("{$bucket} as bucket, COUNT(*) as total")
            ->whereBetween('registered_at', [$period->start, $period->end])
            ->groupByRaw($bucket)
            ->pluck('total', 'bucket')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentClients(DashboardPeriod $period): array
    {
        return Client::query()
            ->with('primaryContact:id,client_id,full_name,email')
            ->whereBetween('registered_at', [$period->start, $period->end])
            ->latest('registered_at')
            ->latest('id')
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(fn (Client $client) => [
                'id' => $client->id,
                'name' => $client->trade_name,
                'contact' => $client->primaryContact?->email ?? $client->primaryContact?->full_name,
                'createdAt' => $client->registered_at->toDateString(),
                'createdAgo' => $client->registered_at->isToday()
                    ? 'hoy'
                    : $client->registered_at->diffForHumans(),
                'href' => route('clients.show', $client, false),
            ])
            ->values()
            ->all();
    }
}
