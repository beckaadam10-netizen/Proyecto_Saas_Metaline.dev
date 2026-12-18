<?php

namespace App\Services\Infrastructure;

use App\Enums\BackupStatus;
use App\Enums\DatabaseStatus;
use App\Enums\DomainStatus;
use App\Enums\InstallationStatus;
use App\Enums\ServerStatus;
use App\Models\Backup;
use App\Models\BackupSchedule;
use App\Models\DatabaseInstance;
use App\Models\Domain;
use App\Models\Installation;
use App\Models\MonitorAlert;
use App\Models\Server;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Resumen de la infraestructura registrada. Todo se cuenta de los módulos;
 * lo que no se mide (CPU, memoria, disco usado) no aparece como cifra.
 */
class InfrastructureOverview
{
    /** Filas por gráfico; el resto se agrupa en "Otros". */
    private const ROWS = 8;

    /**
     * @return array<string, mixed>
     */
    public function totals(): array
    {
        $servers = Server::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $installations = Installation::query()->holdingResources();
        $domains = Domain::query()->whereNotIn('status', [DomainStatus::Transferred->value, DomainStatus::Cancelled->value]);
        $databases = DatabaseInstance::query()->whereNot('status', DatabaseStatus::Retired->value);
        $inUse = (int) $servers->except(ServerStatus::Retired->value)->sum();
        $active = (int) ($servers[ServerStatus::Active->value] ?? 0);

        return [
            'servers' => ['total' => $inUse, 'active' => $active, 'inactive' => $inUse - $active],
            'installations' => [
                'total' => (clone $installations)->count(),
                'active' => (clone $installations)->where('status', InstallationStatus::Active->value)->count(),
            ],
            'products' => (clone $installations)->whereNotNull('product_id')->distinct()->count('product_id'),
            'systems' => (clone $installations)->whereNotNull('project_id')->distinct()->count('project_id'),
            'domains' => ['total' => $domains->count(), 'attention' => Domain::query()->needsAttention()->count()],
            'databases' => ['total' => (clone $databases)->count(), 'sizeMb' => (float) (clone $databases)->sum('size_mb'), 'measured' => (clone $databases)->whereNotNull('size_mb')->count()],
            'backups' => [
                'completed' => Backup::query()->where('status', BackupStatus::Completed->value)->where('finished_at', '>=', now()->subDays(30))->count(),
                'attention' => Backup::query()->needsAttention()->count() + BackupSchedule::query()->overdue()->count(),
            ],
            'alerts' => MonitorAlert::query()->open()->count(),
        ];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    public function charts(): array
    {
        /** @var Collection<int, Installation> $installations */
        $installations = Installation::query()->holdingResources()->with('server:id,name,provider_id', 'server.provider:id,name')->get(['id', 'server_id', 'status']);

        return [
            'byServer' => $this->rows(
                $installations->countBy(fn (Installation $installation) => $installation->server_id ?? 0),
                $installations->pluck('server')->filter()->pluck('name', 'id'),
                'Sin servidor',
                fn (int $id) => route('infrastructure.servers.show', $id, false),
            ),
            'byProvider' => $this->rows(
                // Con servidor propio no hay proveedor; sin servidor no se sabe.
                $installations->countBy(fn (Installation $installation) => $installation->server ? ($installation->server->provider_id ?? -1) : 0),
                $installations->map(fn (Installation $installation) => $installation->server?->provider)->filter()->pluck('name', 'id')->put(-1, 'Servidor propio'),
                'Sin servidor',
                fn (int $id) => $id > 0 ? route('infrastructure.providers.show', $id, false) : null,
            ),
            'byStatus' => collect(InstallationStatus::cases())
                ->map(fn (InstallationStatus $status) => [
                    'key' => $status->value,
                    'label' => $status->label(),
                    'value' => $installations->filter(fn (Installation $installation) => $installation->status === $status)->count(),
                    'href' => route('infrastructure.installations.index', ['estado' => $status->value], false),
                ])
                ->filter(fn (array $row) => $row['value'] > 0)->values()->all(),
            'storage' => $this->storage(),
            'databases' => DatabaseInstance::query()->whereNot('status', DatabaseStatus::Retired->value)->whereNotNull('size_mb')
                ->orderByDesc('size_mb')->limit(self::ROWS)->get(['id', 'name', 'size_mb'])
                ->map(fn (DatabaseInstance $database) => [
                    'key' => (string) $database->id, 'label' => $database->name, 'value' => (float) $database->size_mb,
                    'href' => route('infrastructure.databases.show', $database, false),
                ])->all(),
            'evolution' => $this->evolution(),
        ];
    }

    /**
     * Disco contratado por servidor: no es el disco usado.
     *
     * @return list<array<string, mixed>>
     */
    private function storage(): array
    {
        $servers = Server::query()->whereNot('status', ServerStatus::Retired->value)->whereNotNull('storage_gb')->get(['id', 'name', 'storage_gb']);

        return $this->rows($servers->pluck('storage_gb', 'id'), $servers->pluck('name', 'id'), '', fn (int $id) => route('infrastructure.servers.show', $id, false));
    }

    /**
     * Instalaciones nuevas de los últimos 12 meses, por su fecha de
     * instalación o, si no la tiene, por la de su registro.
     *
     * @return list<array{label: string, value: int}>
     */
    private function evolution(): array
    {
        $start = CarbonImmutable::today()->startOfMonth()->subMonths(11);
        $counts = Installation::query()
            ->where(fn ($query) => $query
                ->where('installed_on', '>=', $start->toDateString())
                ->orWhere(fn ($query) => $query->whereNull('installed_on')->where('created_at', '>=', $start)))
            ->get(['installed_on', 'created_at'])
            ->countBy(fn (Installation $installation) => ($installation->installed_on ?? $installation->created_at)->format('Y-m'));

        return array_map(function (int $offset) use ($start, $counts) {
            $month = $start->addMonths($offset);

            return ['label' => $month->locale('es')->isoFormat('MMM YY'), 'value' => (int) ($counts[$month->format('Y-m')] ?? 0)];
        }, range(0, 11));
    }

    /**
     * De mayor a menor; lo que no entra se suma en "Otros".
     *
     * @param  Collection<int, int>  $values
     * @param  Collection<int, string>  $names
     * @param  callable(int): ?string  $href
     * @return list<array<string, mixed>>
     */
    private function rows(Collection $values, Collection $names, string $empty, callable $href): array
    {
        $rows = $values->sortDesc()->map(fn (int $value, int $id) => [
            'key' => (string) $id,
            'label' => $id === 0 ? $empty : (string) $names[$id],
            'value' => $value,
            'href' => $id === 0 ? null : $href($id),
        ])->values();

        if ($rows->count() <= self::ROWS) {
            return $rows->all();
        }

        $rest = $rows->slice(self::ROWS - 1);

        return [...$rows->take(self::ROWS - 1)->all(), ['key' => 'otros', 'label' => "Otros ({$rest->count()})", 'value' => $rest->sum('value'), 'href' => null]];
    }
}
