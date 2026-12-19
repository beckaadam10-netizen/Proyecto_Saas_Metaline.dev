import {
    Activity,
    Blocks,
    Boxes,
    Building2,
    ChartColumn,
    Cloud,
    Database,
    Globe,
    HardDriveDownload,
    LayoutDashboard,
    Layers,
    Receipt,
    Repeat,
    ScrollText,
    Server,
    ShieldCheck,
} from 'lucide-react';
import { dashboard } from '@/routes';
import { index as billingIndex } from '@/routes/billing';
import { index as clientsIndex } from '@/routes/clients';
import { index as infrastructureIndex } from '@/routes/infrastructure';
import { index as backupsIndex } from '@/routes/infrastructure/backups';
import { index as databasesIndex } from '@/routes/infrastructure/databases';
import { index as domainsIndex } from '@/routes/infrastructure/domains';
import { index as monitoringIndex } from '@/routes/infrastructure/monitoring';
import { index as serversIndex } from '@/routes/infrastructure/servers';
import { index as plansIndex } from '@/routes/plans';
import { index as productsIndex } from '@/routes/products';
import { index as projectsIndex } from '@/routes/projects';
import { index as reportsIndex } from '@/routes/reports';
import {
    activity as activityLog,
    index as securityIndex,
} from '@/routes/security';
import { index as subscriptionsIndex } from '@/routes/subscriptions';
import type { ModuleNavGroup } from '@/types';

/**
 * Mapa de módulos del panel de superadministración de Metaline.dev.
 *
 * Fuente única para la barra lateral y el panel principal.
 * Para habilitar un módulo: crear su ruta en Laravel (protegida con el mismo
 * permiso mediante `can:`) y asignar `href`. Aquí el permiso solo decide
 * si el módulo se muestra en el menú; la protección real está en Laravel.
 */
export const moduleGroups: ModuleNavGroup[] = [
    {
        label: 'General',
        items: [
            {
                title: 'Panel principal',
                description: 'Resumen general de la plataforma.',
                icon: LayoutDashboard,
                permission: 'panel.ver',
                href: dashboard(),
            },
        ],
    },
    {
        label: 'Comercial',
        items: [
            {
                title: 'Clientes y empresas',
                description: 'Cuentas, contactos y datos fiscales.',
                icon: Building2,
                permission: 'clientes.ver',
                href: clientsIndex(),
            },
            {
                title: 'Productos SaaS',
                description: 'Catálogo de productos multi-tenant.',
                icon: Boxes,
                permission: 'productos.ver',
                href: productsIndex(),
            },
            {
                title: 'Sistemas a la medida',
                description: 'Sistemas independientes personalizados.',
                icon: Blocks,
                permission: 'proyectos.ver',
                href: projectsIndex(),
            },
            {
                title: 'Planes y funcionalidades',
                description: 'Catálogo de planes y límites.',
                icon: Layers,
                permission: 'productos.ver',
                href: plansIndex(),
            },
            {
                title: 'Suscripciones',
                description: 'Vigencias, renovaciones y usuarios.',
                icon: Repeat,
                permission: 'suscripciones.ver',
                href: subscriptionsIndex(),
            },
            {
                title: 'Pagos y facturación',
                description: 'Cobros, facturas y conciliación.',
                icon: Receipt,
                permission: 'facturacion.ver',
                href: billingIndex(),
            },
        ],
    },
    {
        label: 'Infraestructura',
        items: [
            {
                title: 'Infraestructura cloud',
                description: 'Proveedores, regiones y recursos.',
                icon: Cloud,
                // Facturación entra solo por los costos.
                permission: ['infraestructura.ver', 'infraestructura.costos'],
                href: infrastructureIndex(),
            },
            {
                title: 'Servidores',
                description: 'Inventario y estado de servidores.',
                icon: Server,
                permission: 'infraestructura.ver',
                href: serversIndex(),
            },
            {
                title: 'Dominios',
                description: 'Dominios, DNS y certificados.',
                icon: Globe,
                permission: 'infraestructura.ver',
                href: domainsIndex(),
            },
            {
                title: 'Bases de datos',
                description: 'Motores, versiones y tamaños.',
                icon: Database,
                permission: 'infraestructura.ver',
                href: databasesIndex(),
            },
            {
                title: 'Respaldos',
                description: 'Políticas y registros de respaldo.',
                icon: HardDriveDownload,
                permission: 'infraestructura.ver',
                href: backupsIndex(),
            },
            {
                title: 'Monitoreo',
                description: 'Disponibilidad y alertas.',
                icon: Activity,
                permission: 'infraestructura.ver',
                href: monitoringIndex(),
            },
        ],
    },
    {
        label: 'Control',
        items: [
            {
                title: 'Seguridad',
                description: 'Accesos, roles y políticas.',
                icon: ShieldCheck,
                permission: 'seguridad.ver',
                href: securityIndex(),
            },
            {
                title: 'Reportes',
                description: 'Indicadores comerciales y operativos.',
                icon: ChartColumn,
                permission: 'reportes.ver',
                href: reportsIndex(),
            },
            {
                title: 'Auditoría',
                description: 'Bitácora de acciones del sistema.',
                icon: ScrollText,
                permission: 'auditoria.ver',
                href: activityLog(),
            },
        ],
    },
];
