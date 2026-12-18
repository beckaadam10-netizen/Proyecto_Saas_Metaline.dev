<?php

namespace App\Enums;

/**
 * Permisos del panel de superadministración.
 *
 * Cada permiso se registra como Gate (ver AppServiceProvider), por lo que
 * puede usarse con `can:` en rutas, `$user->can()` y en Policies.
 * Los valores son estables: no renombrarlos sin migrar su uso.
 */
enum Permission: string
{
    case PanelView = 'panel.ver';

    case ClientsView = 'clientes.ver';
    case ClientsManage = 'clientes.gestionar';

    case ProductsView = 'productos.ver';
    case ProductsManage = 'productos.gestionar';

    case ProjectsView = 'proyectos.ver';
    case ProjectsCreate = 'proyectos.crear';
    case ProjectsEdit = 'proyectos.editar';
    case ProjectsArchive = 'proyectos.archivar';
    case ProjectsBudget = 'proyectos.importes';
    case ProjectsRequirements = 'proyectos.requerimientos';
    case ProjectsTasks = 'proyectos.tareas';
    case ProjectsDeliverables = 'proyectos.entregables';
    case TicketsManage = 'tickets.gestionar';
    case MaintenanceManage = 'mantenimiento.gestionar';
    case ProjectsCharge = 'proyectos.cobros';
    case QuotationsManage = 'cotizaciones.gestionar';
    case QuotationsApprove = 'cotizaciones.aprobar';

    case SubscriptionsView = 'suscripciones.ver';
    case SubscriptionsManage = 'suscripciones.gestionar';
    case SubscriptionsAuthorize = 'suscripciones.autorizar';

    case BillingView = 'facturacion.ver';
    case BillingManage = 'facturacion.gestionar';
    case PaymentsConfirm = 'pagos.confirmar';
    case PaymentsReverse = 'pagos.anular';
    case PaymentMethodsManage = 'pagos.metodos';
    case DocumentsManage = 'documentos.gestionar';
    case DocumentsVoid = 'documentos.anular';
    case DocumentsIssuer = 'documentos.emisor';

    case InfrastructureView = 'infraestructura.ver';
    case InfrastructureManage = 'infraestructura.gestionar';
    case InfrastructureCosts = 'infraestructura.costos';
    case InfrastructureRestore = 'infraestructura.restaurar';

    case ReportsView = 'reportes.ver';
    case AuditView = 'auditoria.ver';

    case SecurityView = 'seguridad.ver';
    case UsersManage = 'usuarios.gestionar';

    public function label(): string
    {
        return match ($this) {
            self::PanelView => 'Acceder al panel',
            self::ClientsView => 'Ver clientes y empresas',
            self::ClientsManage => 'Gestionar clientes y empresas',
            self::ProductsView => 'Ver productos y sistemas',
            self::ProductsManage => 'Gestionar productos y sistemas',
            self::ProjectsView => 'Ver sistemas a la medida',
            self::ProjectsCreate => 'Registrar sistemas a la medida',
            self::ProjectsEdit => 'Editar proyectos y cambiar su estado',
            self::ProjectsArchive => 'Archivar y eliminar proyectos',
            self::ProjectsBudget => 'Ver precios, presupuestos y cotizaciones',
            self::ProjectsRequirements => 'Gestionar requerimientos de un proyecto',
            self::ProjectsTasks => 'Gestionar etapas y tareas de un proyecto',
            self::ProjectsDeliverables => 'Registrar entregables, versiones y archivos',
            self::TicketsManage => 'Gestionar tickets de soporte',
            self::MaintenanceManage => 'Gestionar contratos de mantenimiento',
            self::ProjectsCharge => 'Planificar y generar los cobros de un proyecto',
            self::QuotationsManage => 'Preparar y enviar cotizaciones',
            self::QuotationsApprove => 'Aprobar o rechazar cotizaciones y convertirlas en proyecto',
            self::SubscriptionsView => 'Ver suscripciones',
            self::SubscriptionsManage => 'Gestionar suscripciones',
            self::SubscriptionsAuthorize => 'Activar o renovar suscripciones sin pago',
            self::BillingView => 'Ver pagos y facturación',
            self::BillingManage => 'Registrar pagos y cuentas por cobrar',
            self::PaymentsConfirm => 'Confirmar y rechazar pagos',
            self::PaymentsReverse => 'Anular y reembolsar pagos, y cancelar cuentas',
            self::PaymentMethodsManage => 'Administrar métodos de pago',
            self::DocumentsManage => 'Generar proformas y recibos, y registrar facturas',
            self::DocumentsVoid => 'Anular documentos',
            self::DocumentsIssuer => 'Cambiar los datos de la empresa en los documentos',
            self::InfrastructureView => 'Ver infraestructura',
            self::InfrastructureManage => 'Gestionar infraestructura',
            self::InfrastructureCosts => 'Ver y registrar costos de infraestructura',
            self::InfrastructureRestore => 'Autorizar restauraciones reales',
            self::ReportsView => 'Ver reportes',
            self::AuditView => 'Ver auditoría',
            self::SecurityView => 'Ver eventos de seguridad',
            self::UsersManage => 'Gestionar usuarios y roles',
        };
    }
}
