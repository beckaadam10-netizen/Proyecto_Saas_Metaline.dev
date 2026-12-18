<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\DnsRecordType;
use App\Enums\DomainKind;
use App\Enums\DomainStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\DomainRequest;
use App\Models\DnsRecord;
use App\Models\Domain;
use App\Models\DomainCheck;
use App\Models\MonitorSettings;
use App\Rules\WithoutSecrets;
use App\Services\Infrastructure\DomainService;
use App\Support\DomainPresenter;
use App\Support\MonitoringPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dominios, subdominios, renovaciones y DNS anotado.
 */
class DomainController extends Controller
{
    public function __construct(private DomainService $domains) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Domain::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(DomainStatus::class)],
            'tipo' => ['nullable', Rule::enum(DomainKind::class)],
            'atencion' => ['nullable', Rule::in(['1'])],
        ]);

        $query = Domain::query()
            ->search($filters['q'] ?? null)
            ->when($filters['tipo'] ?? null, fn ($query, string $kind) => $query->where('kind', $kind));
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('infrastructure/domains/index', [
            'domains' => (clone $query)
                ->with(DomainPresenter::WITH)
                ->when($filters['estado'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->when($filters['atencion'] ?? null, fn ($query) => $query->needsAttention())
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Domain $domain) => DomainPresenter::domain($domain)),
            'filters' => [
                'q' => $filters['q'] ?? null,
                'estado' => $filters['estado'] ?? null,
                'tipo' => $filters['tipo'] ?? null,
                'atencion' => $filters['atencion'] ?? null,
            ],
            'statusCounts' => collect(DomainStatus::cases())->mapWithKeys(fn (DomainStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'attention' => Domain::query()->needsAttention()->count(),
            'noticeDays' => MonitorSettings::current()->expiry_notice_days,
            'options' => ['statuses' => DomainStatus::options(), 'kinds' => DomainKind::options()],
            'form' => $request->user()->can('create', Domain::class) ? DomainPresenter::form() : null,
        ]);
    }

    public function store(DomainRequest $request): RedirectResponse
    {
        $domain = $this->domains->create($request->validated(), $request->user());

        return $this->done("{$domain->name} registrado.", to_route('infrastructure.domains.show', $domain));
    }

    public function show(Request $request, Domain $domain): Response
    {
        Gate::authorize('view', $domain);

        $domain->load([
            ...DomainPresenter::WITH, 'server:id,name', 'creator:id,name',
            'dnsRecords' => fn ($query) => $query->orderBy('type')->orderBy('host'),
            'renewals' => fn ($query) => $query->with('creator:id,name')->latest('id'),
        ]);
        $canUpdate = $request->user()->can('update', $domain);

        return Inertia::render('infrastructure/domains/show', [
            'domain' => DomainPresenter::detail($domain),
            'subdomains' => $domain->subdomains()->with(DomainPresenter::WITH)->orderBy('name')->get()
                ->map(fn (Domain $subdomain) => DomainPresenter::domain($subdomain)),
            'history' => DomainPresenter::history($domain->auditLogs()->with('user:id,name')->latest('id')->get()),
            'monitoring' => $this->monitoring($domain),
            'statuses' => DomainStatus::options(),
            'form' => $canUpdate ? DomainPresenter::form($domain) : null,
            'can' => [
                'update' => $canUpdate,
                'renew' => $canUpdate && $domain->kind === DomainKind::Domain && ! $domain->status->isClosed(),
                'delete' => $request->user()->can('delete', $domain),
            ],
        ]);
    }

    public function update(DomainRequest $request, Domain $domain): RedirectResponse
    {
        $this->domains->update($domain, $request->validated());

        return $this->done('Dominio actualizado.');
    }

    public function status(Request $request, Domain $domain): RedirectResponse
    {
        Gate::authorize('update', $domain);

        $data = $request->validate([
            'status' => ['required', Rule::enum(DomainStatus::class)],
            'note' => ['nullable', 'string', 'max:230', new WithoutSecrets],
        ], [], ['status' => 'estado', 'note' => 'motivo']);

        $status = DomainStatus::from($data['status']);
        $this->domains->changeStatus($domain, $status, $data['note'] ?? null);

        return $this->done("El dominio pasó a {$status->label()}.");
    }

    public function renew(Request $request, Domain $domain): RedirectResponse
    {
        Gate::authorize('update', $domain);

        $data = $request->validate([
            'renewed_on' => ['required', 'date', 'before_or_equal:today'],
            'expires_on' => ['required', 'date', 'after:renewed_on'],
            'notes' => ['nullable', 'string', 'max:230', new WithoutSecrets],
        ], ['expires_on.after' => 'El nuevo vencimiento debe ser posterior a la renovación.'], [
            'renewed_on' => 'fecha de renovación', 'expires_on' => 'nuevo vencimiento', 'notes' => 'observaciones',
        ]);

        $this->domains->renew($domain, $data, $request->user());

        return $this->done('Renovación registrada.');
    }

    public function destroy(Domain $domain): RedirectResponse
    {
        Gate::authorize('delete', $domain);

        $this->domains->delete($domain);

        return $this->done("{$domain->name} eliminado.", to_route('infrastructure.domains.index'));
    }

    public function storeDns(Request $request, Domain $domain): RedirectResponse
    {
        Gate::authorize('update', $domain);

        $this->domains->saveDnsRecord($domain, null, $this->dnsData($request));

        return $this->done('Registro DNS anotado.');
    }

    public function updateDns(Request $request, Domain $domain, DnsRecord $dnsRecord): RedirectResponse
    {
        Gate::authorize('update', $domain);

        $this->domains->saveDnsRecord($domain, $dnsRecord, $this->dnsData($request));

        return $this->done('Registro DNS actualizado.');
    }

    public function destroyDns(Domain $domain, DnsRecord $dnsRecord): RedirectResponse
    {
        Gate::authorize('update', $domain);

        $this->domains->deleteDnsRecord($domain, $dnsRecord);

        return $this->done('Registro DNS quitado de la lista.');
    }

    /**
     * @return array<string, mixed>
     */
    private function monitoring(Domain $domain): array
    {
        // Solo las revisiones que se pudieron hacer.
        $recent = $domain->checks()->whereNotNull('reachable')->where('checked_at', '>=', now()->subDays(30));

        return [
            'enabled' => $domain->is_monitored,
            'active' => $domain->is_monitored && $domain->status === DomainStatus::Active && MonitorSettings::current()->checks_enabled,
            'total' => (clone $recent)->count(),
            'reachable' => (clone $recent)->where('reachable', true)->count(),
            'checks' => $domain->checks()->latest('id')->limit(30)->get()->map(fn (DomainCheck $check) => MonitoringPresenter::check($check)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dnsData(Request $request): array
    {
        $type = DnsRecordType::tryFrom((string) $request->input('type'));

        $data = $request->validate([
            'type' => ['required', Rule::enum(DnsRecordType::class)],
            'host' => ['required', 'string', 'max:253', 'regex:/^(@|\*|[A-Za-z0-9_*.-]+)$/'],
            'value' => ['required', 'string', 'max:1000', new WithoutSecrets, ...match ($type) {
                DnsRecordType::A => ['ipv4'],
                DnsRecordType::Aaaa => ['ipv6'],
                default => [],
            }],
            'ttl' => ['nullable', 'integer', 'min:1', 'max:604800'],
            'priority' => ['nullable', Rule::requiredIf((bool) $type?->hasPriority()), 'integer', 'min:0', 'max:65535'],
            'notes' => ['nullable', 'string', 'max:255', new WithoutSecrets],
        ], ['host.regex' => 'Usa @ para el dominio, o el nombre del registro: www, mail, _dmarc…'], [
            'type' => 'tipo', 'host' => 'nombre', 'value' => 'valor', 'ttl' => 'TTL', 'priority' => 'prioridad', 'notes' => 'nota',
        ]);

        // Solo MX y SRV llevan prioridad.
        return $type->hasPriority() ? $data : [...$data, 'priority' => null];
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
