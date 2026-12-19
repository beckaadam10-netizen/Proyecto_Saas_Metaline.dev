<?php

namespace App\Enums;

/**
 * Roles administrativos de Metaline.dev.
 *
 * Los permisos de cada rol se definen aquí, en código, para que todo
 * cambio de autorización quede revisado y registrado en Git.
 */
enum Role: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case Support = 'soporte';
    case Billing = 'facturacion';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Superadministrador',
            self::Admin => 'Administrador',
            self::Support => 'Soporte',
            self::Billing => 'Facturación',
        };
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            // Acceso total.
            self::SuperAdmin => Permission::cases(),

            // Todo, excepto controlar accesos. Un permiso nuevo que dé control
            // sobre cuentas, credenciales o configuración debe sumarse aquí.
            self::Admin => array_values(array_filter(
                Permission::cases(),
                fn (Permission $permission) => ! in_array($permission, [
                    Permission::UsersManage,
                    Permission::SecuritySessionsRevoke,
                    Permission::SecurityApiManage,
                    Permission::SecurityConfigure,
                ], true),
            )),

            // Consulta general y operación técnica.
            self::Support => [
                Permission::PanelView,
                Permission::ClientsView,
                Permission::ProductsView,
                Permission::ProjectsView,
                Permission::ProjectsRequirements,
                Permission::ProjectsTasks,
                Permission::ProjectsDeliverables,
                Permission::TicketsManage,
                Permission::SubscriptionsView,
                Permission::InfrastructureView,
                Permission::InfrastructureManage,
            ],

            // Ciclo comercial: clientes, suscripciones y cobros.
            self::Billing => [
                Permission::PanelView,
                Permission::ClientsView,
                Permission::ClientsManage,
                Permission::ProductsView,
                Permission::ProjectsView,
                Permission::ProjectsBudget,
                Permission::QuotationsManage,
                Permission::ProjectsCharge,
                Permission::MaintenanceManage,
                Permission::SubscriptionsView,
                Permission::SubscriptionsManage,
                Permission::BillingView,
                Permission::BillingManage,
                Permission::DocumentsManage,
                Permission::ReportsView,
                Permission::InfrastructureCosts,
            ],
        };
    }

    public function hasPermission(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}
