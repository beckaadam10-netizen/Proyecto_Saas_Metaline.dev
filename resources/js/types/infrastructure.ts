/**
 * Módulo de infraestructura (App\Support\InfrastructurePresenter).
 */
import type { Option } from './common';

export type ProviderStatus = 'activo' | 'inactivo';

export type InfrastructureProvider = {
    id: number;
    code: string;
    name: string;
    type: string;
    typeLabel: string;
    website: string | null;
    currency: string;
    status: ProviderStatus;
    statusLabel: string;
    integrationLabel: string;
};

export type InfrastructureProviderDetail = InfrastructureProvider & {
    contactName: string | null;
    contactEmail: string | null;
    contactPhone: string | null;
    accountReference: string | null;
    services: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
};

export type ProviderOptions = {
    types: Option[];
    statuses: Option<ProviderStatus>[];
    currencies: Option[];
};

/** Importe en una moneda. Las monedas no se suman entre sí. */
export type Money = { currency: string; amount: number };

export type ServerStatus =
    | 'activo'
    | 'mantenimiento'
    | 'suspendido'
    | 'inactivo'
    | 'retirado';

export type Server = {
    id: number;
    code: string;
    name: string;
    provider: { id: number; name: string } | null;
    type: string;
    typeLabel: string;
    mode: 'compartido' | 'exclusivo';
    modeLabel: string;
    client: { id: number; name: string } | null;
    publicIp: string | null;
    region: string | null;
    cpuCores: number | null;
    ramGb: number | null;
    storageGb: number | null;
    storageTypeLabel: string | null;
    renewsOn: string | null;
    renewsSoon: boolean;
    status: ServerStatus;
    statusLabel: string;
    openIncidents: number;
    /** Instalaciones no retiradas (solo en listados y fichas). */
    installationsCount: number;
    /** Estimado por moneda; null si el usuario no ve costos. */
    monthlyCosts: Money[] | null;
};

export type ServerIncident = {
    id: number;
    title: string;
    description: string | null;
    severity: 'baja' | 'media' | 'alta' | 'critica';
    severityLabel: string;
    occurredAt: string;
    isOpen: boolean;
    resolvedAt: string | null;
    resolution: string | null;
    createdBy: string | null;
    resolvedBy: string | null;
};

export type ServerDetail = Server & {
    providerId: number | null;
    clientId: number | null;
    operatingSystem: string | null;
    location: string | null;
    storageType: string | null;
    contractedOn: string | null;
    secretReference: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    incidents: ServerIncident[];
};

export type ServerOptions = {
    statuses: Option<ServerStatus>[];
    modes: Option[];
    types: Option[];
    storageTypes: Option[];
    severities: Option[];
};

export type ServerFormOptions = ServerOptions & {
    providers: Option[];
    clients: Option[];
};

export type InstallationStatus =
    | 'pendiente'
    | 'preparacion'
    | 'instalando'
    | 'activa'
    | 'mantenimiento'
    | 'suspendida'
    | 'error'
    | 'retirada';

export type InstallationKind = 'saas' | 'a_medida';

export type Installation = {
    id: number;
    code: string;
    kind: InstallationKind;
    kindLabel: string;
    client: { id: number; name: string };
    target: { name: string; code: string | null; href: string };
    server: { id: number; name: string; modeLabel: string } | null;
    environment: string;
    environmentLabel: string;
    domain: string | null;
    version: string | null;
    status: InstallationStatus;
    statusLabel: string;
    lastDeployedOn: string | null;
};

export type InstallationDeployment = {
    id: number;
    kind: string;
    kindLabel: string;
    version: string | null;
    deployedOn: string;
    result: 'exitoso' | 'fallido';
    resultLabel: string;
    notes: string | null;
    createdBy: string | null;
};

export type InstallationDetail = Installation & {
    clientId: number;
    productId: number | null;
    projectId: number | null;
    serverId: number | null;
    subscription: { id: number; code: string; statusLabel: string } | null;
    subscriptionId: number | null;
    databaseName: string | null;
    installedOn: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    deployments: InstallationDeployment[];
};

export type InstallationOptions = {
    kinds: Option<InstallationKind>[];
    environments: Option[];
    allStatuses: Option<InstallationStatus>[];
    deploymentKinds: Option[];
    deploymentResults: Option[];
};

/** Las listas llevan a quién pertenecen, para filtrar en pantalla. */
export type InstallationFormOptions = InstallationOptions & {
    statuses: Option<InstallationStatus>[];
    clients: Option[];
    products: Option[];
    subscriptions: (Option & { clientId: number; productId: number })[];
    projects: (Option & { clientId: number })[];
    servers: (Option & { clientId: number | null })[];
};

export type DomainStatus =
    | 'activo'
    | 'configuracion'
    | 'suspendido'
    | 'transferido'
    | 'cancelado';

export type DomainKind = 'dominio' | 'subdominio';

/** null: sin fecha, o el dominio ya no está en uso. */
export type ExpiryState = 'vencido' | 'por_vencer' | 'vigente' | null;

export type Domain = {
    id: number;
    name: string;
    kind: DomainKind;
    kindLabel: string;
    parent: { id: number; name: string } | null;
    client: { id: number; name: string } | null;
    installation: { id: number; code: string } | null;
    registrar: { id: number; name: string } | null;
    status: DomainStatus;
    statusLabel: string;
    /** En un subdominio, el de su dominio. */
    expiresOn: string | null;
    daysLeft: number | null;
    expiryState: ExpiryState;
    autoRenew: boolean;
    sslExpiresOn: string | null;
    sslDaysLeft: number | null;
    sslState: ExpiryState;
};

export type DnsRecord = {
    id: number;
    type: string;
    host: string;
    value: string;
    ttl: number | null;
    priority: number | null;
    notes: string | null;
};

export type DomainDetail = Domain & {
    clientId: number | null;
    installationId: number | null;
    serverId: number | null;
    server: { id: number; name: string } | null;
    registrarId: number | null;
    registeredOn: string | null;
    sslIssuer: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    dnsRecords: DnsRecord[];
    renewals: {
        id: number;
        renewedOn: string;
        previousExpiresOn: string | null;
        expiresOn: string;
        notes: string | null;
        createdBy: string | null;
    }[];
};

export type DomainFormOptions = {
    kinds: Option<DomainKind>[];
    parents: Option[];
    clients: Option[];
    installations: (Option & { clientId: number })[];
    servers: Option[];
    registrars: Option[];
    dnsTypes: Option[];
};

export type DatabaseStatus =
    | 'activa'
    | 'mantenimiento'
    | 'suspendida'
    | 'retirada';

export type Database = {
    id: number;
    name: string;
    engine: string;
    engineLabel: string;
    version: string | null;
    client: { id: number; name: string } | null;
    installation: { id: number; code: string } | null;
    server: { id: number; name: string } | null;
    /** Última medición anotada; null si no hay ninguna. */
    sizeMb: number | null;
    sizeMeasuredOn: string | null;
    status: DatabaseStatus;
    statusLabel: string;
};

export type DatabaseSize = {
    id: number;
    measuredOn: string;
    sizeMb: number;
    createdBy: string | null;
};

export type DatabaseDetail = Database & {
    clientId: number | null;
    installationId: number | null;
    serverId: number | null;
    createdOn: string | null;
    /** Último respaldo completado y verificado. */
    lastBackupAt: string | null;
    secretReference: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    sizes: DatabaseSize[];
};

export type DatabaseFormOptions = {
    engines: Option[];
    clients: Option[];
    installations: (Option & { clientId: number })[];
    servers: Option[];
};

export type BackupStatus =
    | 'programado'
    | 'en_ejecucion'
    | 'completado'
    | 'fallido'
    | 'cancelado';

export type BackupTargetKind = 'base' | 'instalacion' | 'servidor';

type BackupSubject = {
    targetKind: BackupTargetKind;
    targetId: number;
    targetName: string;
    database: { id: number; name: string } | null;
    installation: { id: number; code: string } | null;
    server: { id: number; name: string } | null;
    client: { id: number; name: string } | null;
};

export type Backup = BackupSubject & {
    id: number;
    code: string;
    name: string;
    type: string;
    typeLabel: string;
    status: BackupStatus;
    statusLabel: string;
    scheduledFor: string;
    finishedAt: string | null;
    /** Programado cuya hora ya pasó. */
    late: boolean;
    sizeMb: number | null;
    storageLabel: string;
};

export type BackupRestore = {
    id: number;
    kind: 'prueba' | 'real';
    kindLabel: string;
    destination: string;
    reason: string;
    authorizedBy: string | null;
    authorizedAt: string;
    /** null hasta que se anota el resultado. */
    succeeded: boolean | null;
    performedOn: string | null;
    outcome: string | null;
    recordedBy: string | null;
};

export type BackupDetail = Backup & {
    schedule: { id: number; name: string } | null;
    startedAt: string | null;
    durationMinutes: number | null;
    storage: string;
    location: string | null;
    failureReason: string | null;
    verification: string | null;
    verifiedAt: string | null;
    verifiedBy: string | null;
    keepUntil: string | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    restores: BackupRestore[];
};

export type BackupSchedule = BackupSubject & {
    id: number;
    name: string;
    type: string;
    typeLabel: string;
    frequency: string;
    frequencyLabel: string;
    nextRunOn: string | null;
    overdue: boolean;
    retentionDays: number | null;
    storage: string;
    storageLabel: string;
    location: string | null;
    isActive: boolean;
    notes: string | null;
    backupsCount: number;
};

export type BackupFormOptions = {
    types: Option[];
    storages: Option[];
    frequencies: Option[];
    targets: Record<BackupTargetKind, Option[]>;
};

export type DomainCheck = {
    id: number;
    checkedAt: string;
    /** null: no se pudo revisar. */
    reachable: boolean | null;
    secure: boolean | null;
    httpStatus: number | null;
    responseMs: number | null;
    problem: string | null;
};

export type DomainMonitoring = {
    enabled: boolean;
    /** Vigilado, activo y con las revisiones encendidas. */
    active: boolean;
    /** Revisiones de los últimos 30 días y cuántas respondieron. */
    total: number;
    reachable: number;
    checks: DomainCheck[];
};

export type MonitoredDomain = {
    id: number;
    name: string;
    client: string | null;
    sslExpiresOn: string | null;
    sslDaysLeft: number | null;
    sslState: ExpiryState;
    check: DomainCheck | null;
};

export type MonitorAlert = {
    id: number;
    typeLabel: string;
    severity: ServerIncident['severity'];
    severityLabel: string;
    title: string;
    detail: string | null;
    href: string | null;
    openedAt: string;
    resolvedAt: string | null;
    acknowledgedAt: string | null;
    acknowledgedBy: string | null;
    acknowledgement: string | null;
};

export type MonitorSettings = {
    checksEnabled: boolean;
    failuresToAlert: number;
    expiryNoticeDays: number;
    slowMs: number | null;
};

export type CostStatus = 'activo' | 'pausado' | 'finalizado';

export type InfrastructureCost = {
    id: number;
    name: string;
    category: string;
    categoryLabel: string;
    provider: string | null;
    server: string | null;
    product: string | null;
    installation: string | null;
    cycle: string;
    cycleLabel: string;
    /** Lo que se espera pagar cada periodo. */
    amount: number;
    /** Equivalente por mes; null en un pago único. */
    monthlyAmount: number | null;
    currency: string;
    nextDueOn: string | null;
    dueState: 'vencido' | 'por_vencer' | 'al_dia' | null;
    status: CostStatus;
    statusLabel: string;
};

export type InfrastructureCostDetail = InfrastructureCost & {
    providerId: number | null;
    serverId: number | null;
    installationId: number | null;
    productId: number | null;
    notes: string | null;
    createdBy: string | null;
    createdAt: string | null;
    payments: {
        id: number;
        amount: number;
        currency: string;
        paidOn: string;
        dueOn: string | null;
        reference: string | null;
        notes: string | null;
        createdBy: string | null;
        voidedAt: string | null;
        voidedBy: string | null;
        voidReason: string | null;
    }[];
};

export type CostFormOptions = {
    categories: Option[];
    cycles: Option[];
    currencies: Option[];
    providers: Option[];
    servers: Option[];
    products: Option[];
    installations: Option[];
};

export type CostReport = {
    year: number;
    estimatedMonthly: Money[];
    estimatedAnnual: Money[];
    paidYear: Money[];
    paidThisMonth: Money[];
    months: { month: number; paid: Money[] }[];
    breakdowns: {
        title: string;
        /** name null: sin asignar. */
        rows: {
            name: string | null;
            estimatedMonthly: Money[];
            paidYear: Money[];
        }[];
    }[];
};
