<?php

namespace App\Support;

use App\Http\Controllers\Security\PolicyController;
use App\Models\ApiCredential;
use App\Models\Backup;
use App\Models\BackupSchedule;
use App\Models\BillingDocument;
use App\Models\BillingIssuer;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\DatabaseInstance;
use App\Models\Domain;
use App\Models\FinancialObligation;
use App\Models\InfrastructureCost;
use App\Models\InfrastructureProvider;
use App\Models\Installation;
use App\Models\MaintenanceContract;
use App\Models\MonitorAlert;
use App\Models\MonitorSettings;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\ProductCategory;
use App\Models\ProjectQuotation;
use App\Models\SaasProduct;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\SecuritySettings;
use App\Models\Server;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;

/**
 * Cómo se nombra en español lo que guarda la bitácora de todos los módulos.
 * Lo que no esté aquí se muestra tal cual, nunca se oculta.
 */
final class AuditVocabulary
{
    /** Módulo de los accesos, que vienen de la bitácora de seguridad. */
    public const ACCESS = 'accesos';

    public const MODULES = [
        self::ACCESS => 'Accesos',
        'usuarios' => 'Usuarios',
        'seguridad' => 'Seguridad',
        'clientes' => 'Clientes y empresas',
        'productos' => 'Productos SaaS',
        'sistemas' => 'Sistemas a la medida',
        'planes' => 'Planes y funcionalidades',
        'suscripciones' => 'Suscripciones',
        'facturacion' => 'Pagos y facturación',
        'infraestructura' => 'Infraestructura',
    ];

    /** Modelo => [módulo, nombre, ruta de su ficha]. */
    private const SUBJECTS = [
        SecurityEvent::class => ['seguridad', 'Evento', null],
        SecurityIncident::class => ['seguridad', 'Incidente', 'security.incidents.show'],
        ApiCredential::class => ['seguridad', 'Credencial de API', 'security.api.show'],
        SecuritySettings::class => ['seguridad', 'Configuración', null],
        User::class => ['usuarios', 'Cuenta', 'security.users.show'],
        Client::class => ['clientes', 'Cliente', 'clients.show'],
        SaasProduct::class => ['productos', 'Producto', 'products.show'],
        ProductCategory::class => ['productos', 'Categoría', null],
        CustomProject::class => ['sistemas', 'Proyecto', 'projects.show'],
        ProjectQuotation::class => ['sistemas', 'Cotización', 'projects.quotations.show'],
        MaintenanceContract::class => ['sistemas', 'Contrato de mantenimiento', 'projects.maintenance.show'],
        SupportTicket::class => ['sistemas', 'Ticket', 'projects.tickets.show'],
        Plan::class => ['planes', 'Plan', 'plans.show'],
        Subscription::class => ['suscripciones', 'Suscripción', 'subscriptions.show'],
        FinancialObligation::class => ['facturacion', 'Cuenta por cobrar', 'billing.obligations.show'],
        Payment::class => ['facturacion', 'Pago', 'billing.payments.show'],
        PaymentMethod::class => ['facturacion', 'Método de pago', null],
        BillingDocument::class => ['facturacion', 'Documento', 'billing.documents.show'],
        BillingIssuer::class => ['facturacion', 'Datos del emisor', null],
        InfrastructureProvider::class => ['infraestructura', 'Proveedor', 'infrastructure.providers.show'],
        Server::class => ['infraestructura', 'Servidor', 'infrastructure.servers.show'],
        Installation::class => ['infraestructura', 'Instalación', 'infrastructure.installations.show'],
        Domain::class => ['infraestructura', 'Dominio', 'infrastructure.domains.show'],
        DatabaseInstance::class => ['infraestructura', 'Base de datos', 'infrastructure.databases.show'],
        Backup::class => ['infraestructura', 'Respaldo', 'infrastructure.backups.show'],
        BackupSchedule::class => ['infraestructura', 'Política de respaldo', null],
        InfrastructureCost::class => ['infraestructura', 'Costo', 'infrastructure.costs.show'],
        MonitorAlert::class => ['infraestructura', 'Alerta', null],
        MonitorSettings::class => ['infraestructura', 'Umbrales de monitoreo', null],
    ];

    private const EVENTS = [
        'created' => 'Creación',
        'updated' => 'Modificación',
        'deleted' => 'Eliminación',
        'status_changed' => 'Cambio de estado',
        'deactivated' => 'Cuenta desactivada',
        'reactivated' => 'Reactivación',
        'access_link' => 'Enlace de acceso',
        'two_factor_reset' => 'Verificación en dos pasos restablecida',
        'session_closed' => 'Sesión cerrada',
        'sessions_closed' => 'Sesiones cerradas',
        'acknowledged' => 'Alerta atendida',
        'assigned' => 'Responsable asignado',
        'corrective_action' => 'Acción correctiva',
        'rotated' => 'Credencial rotada',
        'revoked' => 'Credencial revocada',
        'reviewed' => 'Evento de seguridad revisado',
        'marked_for_review' => 'Evento de seguridad por revisar',
        'activated' => 'Primer período registrado',
        'address_added' => 'Dirección agregada',
        'address_primary' => 'Dirección principal cambiada',
        'address_removed' => 'Dirección eliminada',
        'address_updated' => 'Dirección modificada',
        'approved' => 'Aprobación del cliente',
        'archived' => 'Archivado',
        'unarchived' => 'Desarchivado',
        'attachment_added' => 'Archivo adjuntado',
        'attachment_removed' => 'Archivo quitado',
        'cancelled' => 'Cancelación',
        'certificate' => 'Certificado actualizado',
        'change_scheduled' => 'Cambio programado',
        'change_discarded' => 'Cambio programado anulado',
        'configured' => 'Cambio de configuración',
        'confirmed' => 'Pago confirmado',
        'contact_added' => 'Contacto agregado',
        'contact_primary' => 'Contacto principal cambiado',
        'contact_removed' => 'Contacto eliminado',
        'contact_updated' => 'Contacto modificado',
        'converted' => 'Convertida en proyecto',
        'credit_applied' => 'Saldo a favor aplicado',
        'deliverable' => 'Entregables',
        'deployed' => 'Despliegue',
        'deployment' => 'Instalaciones',
        'dns' => 'DNS anotado',
        'domain_added' => 'Dominio agregado',
        'domain_primary' => 'Dominio principal cambiado',
        'domain_removed' => 'Dominio eliminado',
        'domain_updated' => 'Dominio modificado',
        'feature_added' => 'Funcionalidad agregada',
        'feature_disabled' => 'Funcionalidad desactivada',
        'feature_enabled' => 'Funcionalidad activada',
        'feature_moved' => 'Funcionalidades reordenadas',
        'feature_removed' => 'Funcionalidad eliminada',
        'feature_updated' => 'Funcionalidad modificada',
        'features_updated' => 'Funcionalidades modificadas',
        'hidden' => 'Plan oculto',
        'published' => 'Plan publicado',
        'incident_opened' => 'Incidencia registrada',
        'incident_resolved' => 'Incidencia resuelta',
        'limit_added' => 'Límite agregado',
        'limit_moved' => 'Límites reordenados',
        'limit_reduced' => 'Reducción de límite aplicada',
        'limit_removed' => 'Límite eliminado',
        'limit_updated' => 'Límite modificado',
        'limits_updated' => 'Límites modificados',
        'linked' => 'Vinculación',
        'unlinked' => 'Desvinculación',
        'logo_changed' => 'Cambio de logo',
        'milestone_added' => 'Cobro agregado al plan',
        'milestone_charged' => 'Cuenta por cobrar generada',
        'milestone_linked' => 'Cuenta vinculada',
        'milestone_removed' => 'Cobro quitado del plan',
        'milestone_updated' => 'Cobro modificado',
        'module_added' => 'Módulo agregado',
        'module_disabled' => 'Módulo desactivado',
        'module_enabled' => 'Módulo activado',
        'module_moved' => 'Módulos reordenados',
        'module_removed' => 'Módulo eliminado',
        'module_updated' => 'Módulo modificado',
        'moved' => 'Orden modificado',
        'note_added' => 'Observación agregada',
        'note_removed' => 'Observación eliminada',
        'paid' => 'Pago a proveedor',
        'payment_voided' => 'Pago a proveedor anulado',
        'price_changed' => 'Precio registrado',
        'price_retired' => 'Precio retirado',
        'refunded' => 'Reembolso',
        'rejected' => 'Rechazo',
        'renewed' => 'Renovación',
        'replaced' => 'Reemplazo',
        'requirement' => 'Requerimientos',
        'restore_authorized' => 'Restauración autorizada',
        'restore_succeeded' => 'Restauración correcta',
        'restore_failed' => 'Restauración fallida',
        'sent' => 'Enviada al cliente',
        'size' => 'Tamaño',
        'stage' => 'Etapas',
        'task' => 'Tareas',
        'terms_changed' => 'Condiciones modificadas',
        'version_added' => 'Versión registrada',
        'version_current' => 'Versión actual cambiada',
        'version_removed' => 'Versión eliminada',
        'version_updated' => 'Versión modificada',
        'voided' => 'Anulación',
    ];

    public static function event(string $event): string
    {
        return self::EVENTS[$event] ?? ucfirst(str_replace('_', ' ', $event));
    }

    /**
     * @return array{module: string|null, label: string, route: string|null}
     */
    public static function subject(string $type): array
    {
        [$module, $label, $route] = self::SUBJECTS[$type] ?? [null, class_basename($type), null];

        return compact('module', 'label', 'route');
    }

    /**
     * @return list<string>
     */
    public static function typesOf(string $module): array
    {
        return array_keys(array_filter(self::SUBJECTS, fn (array $subject) => $subject[0] === $module));
    }

    public static function field(string $field): string
    {
        static $labels = null;

        $labels ??= [
            ...BackupPresenter::LABELS, ...CostPresenter::LABELS, ...DatabasePresenter::LABELS, ...DomainPresenter::LABELS,
            ...InstallationPresenter::LABELS, ...InfrastructurePresenter::FIELD_LABELS, ...InfrastructurePresenter::SERVER_LABELS,
            ...OperationPresenter::FIELD_LABELS, ...ProjectPresenter::FIELD_LABELS, ...PlanPresenter::FIELD_LABELS,
            ...ProductPresenter::FIELD_LABELS, ...SubscriptionPresenter::FIELD_LABELS, ...BillingPresenter::FIELD_LABELS,
            ...ClientPresenter::FIELD_LABELS,
            // Los que significan cosas distintas según el módulo.
            'name' => 'Nombre', 'email' => 'Correo', 'role' => 'Rol', 'type' => 'Tipo', 'status' => 'Estado', 'notes' => 'Observaciones',
            'key_id' => 'Clave', 'expires_at' => 'Vence', 'installation_id' => 'Instalación',
            ...array_map(ucfirst(...), PolicyController::LABELS),
            'level' => 'Gravedad', 'detected_at' => 'Detectado el', 'assigned_to' => 'Responsable', 'title' => 'Título', 'description' => 'Descripción',
            'checks_enabled' => 'Revisión automática', 'failures_to_alert' => 'Fallos para avisar', 'expiry_notice_days' => 'Días de aviso', 'slow_ms' => 'Respuesta lenta (ms)',
        ];

        return $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }
}
