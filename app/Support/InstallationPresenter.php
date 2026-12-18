<?php

namespace App\Support;

use App\Enums\DeploymentEnvironment;
use App\Enums\DeploymentKind;
use App\Enums\DeploymentResult;
use App\Enums\InstallationKind;
use App\Enums\InstallationStatus;
use App\Enums\ServerStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\Installation;
use App\Models\InstallationDeployment;
use App\Models\SaasProduct;
use App\Models\Server;
use App\Models\Subscription;
use Illuminate\Support\Collection;

/**
 * Datos de las instalaciones que recibe React.
 */
final class InstallationPresenter
{
    /** Relaciones que usa installation(). */
    public const WITH = ['client:id,trade_name', 'product:id,name', 'project:id,code,name', 'server:id,name,mode'];

    /**
     * @return array<string, mixed>
     */
    public static function installation(Installation $installation): array
    {
        $saas = $installation->kind === InstallationKind::Saas;

        return [
            'id' => $installation->id,
            'code' => $installation->code,
            'kind' => $installation->kind->value,
            'kindLabel' => $installation->kind->label(),
            'client' => ['id' => $installation->client->id, 'name' => $installation->client->trade_name],
            'target' => [
                'name' => $installation->targetName(),
                'code' => $saas ? null : $installation->project?->code,
                'href' => $saas
                    ? route('products.show', $installation->product_id, false)
                    : route('projects.show', $installation->project_id, false),
            ],
            'server' => $installation->server ? [
                'id' => $installation->server->id,
                'name' => $installation->server->name,
                'modeLabel' => $installation->server->mode->label(),
            ] : null,
            'environment' => $installation->environment->value,
            'environmentLabel' => $installation->environment->label(),
            'domain' => $installation->domain,
            'version' => $installation->version,
            'status' => $installation->status->value,
            'statusLabel' => $installation->status->label(),
            'lastDeployedOn' => $installation->last_deployed_on?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Installation $installation): array
    {
        return [
            ...self::installation($installation),
            'clientId' => $installation->client_id,
            'productId' => $installation->product_id,
            'projectId' => $installation->project_id,
            'serverId' => $installation->server_id,
            'subscription' => $installation->subscription ? [
                'id' => $installation->subscription->id,
                'code' => $installation->subscription->code,
                'statusLabel' => $installation->subscription->status->label(),
            ] : null,
            'subscriptionId' => $installation->subscription_id,
            'databaseName' => $installation->database_name,
            'installedOn' => $installation->installed_on?->toDateString(),
            'notes' => $installation->notes,
            'createdBy' => $installation->creator?->name,
            'createdAt' => $installation->created_at?->toIso8601String(),
            'deployments' => $installation->deployments->map(fn (InstallationDeployment $deployment) => [
                'id' => $deployment->id,
                'kind' => $deployment->kind->value,
                'kindLabel' => $deployment->kind->label(),
                'version' => $deployment->version,
                'deployedOn' => $deployment->deployed_on->toDateString(),
                'result' => $deployment->result->value,
                'resultLabel' => $deployment->result->label(),
                'notes' => $deployment->notes,
                'createdBy' => $deployment->creator?->name,
            ])->values()->all(),
        ];
    }

    /**
     * Opciones del formulario. Las listas llevan a quién pertenecen para
     * filtrar en pantalla; el servidor vuelve a validarlo todo.
     *
     * @return array<string, mixed>
     */
    public static function form(?Installation $installation = null): array
    {
        return [
            ...self::options(),
            'statuses' => InstallationStatus::options(InstallationStatus::initial()),
            'clients' => BillingPresenter::clientOptions(),
            'products' => SaasProduct::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (SaasProduct $product) => ['value' => (string) $product->id, 'label' => $product->name]),
            'subscriptions' => Subscription::query()
                ->where(fn ($query) => $query->whereNot('status', SubscriptionStatus::Cancelled->value)->orWhere('id', $installation?->subscription_id))
                ->orderBy('code')
                ->get(['id', 'code', 'tenant_name', 'client_id', 'product_id'])
                ->map(fn (Subscription $subscription) => [
                    'value' => (string) $subscription->id,
                    'label' => "{$subscription->code} · {$subscription->tenant_name}",
                    'clientId' => $subscription->client_id,
                    'productId' => $subscription->product_id,
                ]),
            'projects' => CustomProject::query()->orderByDesc('id')->get(['id', 'code', 'name', 'client_id'])
                ->map(fn (CustomProject $project) => [
                    'value' => (string) $project->id,
                    'label' => "{$project->code} · {$project->name}",
                    'clientId' => $project->client_id,
                ]),
            'servers' => Server::query()
                ->where(fn ($query) => $query
                    ->whereIn('status', [ServerStatus::Active->value, ServerStatus::Maintenance->value])
                    ->orWhere('id', $installation?->server_id))
                ->orderBy('name')
                ->get(['id', 'name', 'mode', 'client_id'])
                ->map(fn (Server $server) => [
                    'value' => (string) $server->id,
                    'label' => "{$server->name} ({$server->mode->label()})",
                    'clientId' => $server->client_id,
                ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'kinds' => InstallationKind::options(),
            'environments' => DeploymentEnvironment::options(),
            'allStatuses' => InstallationStatus::options(),
            'deploymentKinds' => DeploymentKind::options(),
            'deploymentResults' => DeploymentResult::options(),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $ids = fn (string $field) => $logs->flatMap(fn (AuditLog $log) => [($log->old_values ?? [])[$field] ?? null, ($log->new_values ?? [])[$field] ?? null])->filter()->unique();
        $names = [
            'client_id' => Client::withTrashed()->whereIn('id', $ids('client_id'))->pluck('trade_name', 'id'),
            'product_id' => SaasProduct::query()->whereIn('id', $ids('product_id'))->pluck('name', 'id'),
            'subscription_id' => Subscription::query()->whereIn('id', $ids('subscription_id'))->pluck('code', 'id'),
            'project_id' => CustomProject::withTrashed()->whereIn('id', $ids('project_id'))->pluck('name', 'id'),
            'server_id' => Server::query()->whereIn('id', $ids('server_id'))->pluck('name', 'id'),
        ];

        $display = fn (string $field, mixed $value) => match ($field) {
            'client_id', 'product_id', 'subscription_id', 'project_id', 'server_id' => $names[$field][$value] ?? "#{$value}",
            'kind' => InstallationKind::tryFrom($value)?->label() ?? $value,
            'environment' => DeploymentEnvironment::tryFrom($value)?->label() ?? $value,
            'status' => InstallationStatus::tryFrom($value)?->label() ?? $value,
            default => $value,
        };

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::LABELS, $display))->values()->all();
    }

    private const LABELS = [
        'client_id' => 'Cliente',
        'kind' => 'Tipo',
        'product_id' => 'Producto',
        'subscription_id' => 'Suscripción',
        'project_id' => 'Proyecto',
        'server_id' => 'Servidor',
        'environment' => 'Ambiente',
        'domain' => 'Dominio',
        'database_name' => 'Base de datos',
        'version' => 'Versión',
        'status' => 'Estado',
        'notes' => 'Observaciones',
    ];
}
