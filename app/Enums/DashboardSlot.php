<?php

namespace App\Enums;

/**
 * Piezas del dashboard principal.
 *
 * Cada pieza declara qué permiso hace falta para verla y qué módulo la
 * alimenta. Los módulos aportan los datos mediante un
 * App\Services\Dashboard\Contracts\DashboardMetricsProvider; si el módulo
 * todavía no existe, la pieza se muestra en cero o vacía ("available" false).
 *
 * Formato del valor: "<tipo>.<clave>".
 */
enum DashboardSlot: string
{
    // Indicadores
    case Clients = 'stat.clients';
    case Products = 'stat.products';
    case ActiveSubscriptions = 'stat.active_subscriptions';
    case ExpiredSubscriptions = 'stat.expired_subscriptions';
    case StandaloneSystems = 'stat.standalone_systems';
    case MonthlyRevenue = 'stat.monthly_revenue';

    // Gráficos
    case RevenueChart = 'series.revenue';
    case NewClientsChart = 'series.new_clients';
    case SubscriptionsByStatus = 'distribution.subscriptions_by_status';

    // Tablas
    case RecentClients = 'table.recent_clients';
    case UpcomingRenewals = 'table.upcoming_renewals';
    case RecentPayments = 'table.recent_payments';
    case RecentActivity = 'table.recent_activity';

    // Alertas
    case ExpiredSubscriptionsAlert = 'alert.expired_subscriptions';
    case PendingPaymentsAlert = 'alert.pending_payments';
    case ProjectsAlert = 'alert.projects';
    case InfrastructureAlert = 'alert.infrastructure';
    case SecurityAlert = 'alert.security';

    /**
     * stat | series | distribution | table | alert
     */
    public function kind(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    /**
     * Clave corta usada en la respuesta (sin el tipo).
     */
    public function key(): string
    {
        return explode('.', $this->value, 2)[1];
    }

    public function permission(): Permission
    {
        return match ($this) {
            self::Clients,
            self::NewClientsChart,
            self::RecentClients => Permission::ClientsView,

            self::Products => Permission::ProductsView,

            self::StandaloneSystems,
            self::ProjectsAlert => Permission::ProjectsView,

            self::ActiveSubscriptions,
            self::ExpiredSubscriptions,
            self::SubscriptionsByStatus,
            self::UpcomingRenewals,
            self::ExpiredSubscriptionsAlert => Permission::SubscriptionsView,

            self::MonthlyRevenue,
            self::RevenueChart,
            self::RecentPayments,
            self::PendingPaymentsAlert => Permission::BillingView,

            self::InfrastructureAlert => Permission::InfrastructureView,

            self::SecurityAlert => Permission::SecurityView,

            // Cada usuario ve al menos su propia actividad.
            self::RecentActivity => Permission::PanelView,
        };
    }

    /**
     * Módulo que alimenta la pieza (para los estados vacíos).
     */
    public function module(): string
    {
        return match ($this->permission()) {
            Permission::ClientsView => 'Clientes y empresas',
            Permission::ProductsView => 'Productos SaaS',
            Permission::ProjectsView => 'Sistemas a la medida',
            Permission::SubscriptionsView => 'Suscripciones',
            Permission::BillingView => 'Pagos y facturación',
            Permission::InfrastructureView => 'Infraestructura',
            default => 'Seguridad',
        };
    }

    /**
     * @return list<self>
     */
    public static function ofKind(string $kind): array
    {
        return array_values(array_filter(self::cases(), fn (self $slot) => $slot->kind() === $kind));
    }
}
