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
import type { ModuleNavGroup } from '@/types';

/**
 * Mapa de módulos del panel de superadministración de Metaline.dev.
 *
 * Fuente única para la barra lateral y el panel principal.
 * Para habilitar un módulo: crear su ruta en Laravel y asignar `href`.
 */
export const moduleGroups: ModuleNavGroup[] = [
    {
        label: 'General',
        items: [
            {
                title: 'Panel principal',
                description: 'Resumen general de la plataforma.',
                icon: LayoutDashboard,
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
            },
            {
                title: 'Productos SaaS',
                description: 'Productos multi-tenant y sus instancias.',
                icon: Boxes,
            },
            {
                title: 'Sistemas a la medida',
                description: 'Sistemas independientes personalizados.',
                icon: Blocks,
            },
            {
                title: 'Planes y funcionalidades',
                description: 'Catálogo de planes y límites.',
                icon: Layers,
            },
            {
                title: 'Suscripciones',
                description: 'Vigencias, renovaciones y usuarios.',
                icon: Repeat,
            },
            {
                title: 'Pagos y facturación',
                description: 'Cobros, facturas y conciliación.',
                icon: Receipt,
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
            },
            {
                title: 'Servidores',
                description: 'Inventario y estado de servidores.',
                icon: Server,
            },
            {
                title: 'Dominios',
                description: 'Dominios, DNS y certificados.',
                icon: Globe,
            },
            {
                title: 'Bases de datos',
                description: 'Motores, instancias y accesos.',
                icon: Database,
            },
            {
                title: 'Respaldos',
                description: 'Políticas y registros de respaldo.',
                icon: HardDriveDownload,
            },
            {
                title: 'Monitoreo',
                description: 'Disponibilidad y alertas.',
                icon: Activity,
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
            },
            {
                title: 'Reportes',
                description: 'Indicadores comerciales y operativos.',
                icon: ChartColumn,
            },
            {
                title: 'Auditoría',
                description: 'Bitácora de acciones del sistema.',
                icon: ScrollText,
            },
        ],
    },
];
