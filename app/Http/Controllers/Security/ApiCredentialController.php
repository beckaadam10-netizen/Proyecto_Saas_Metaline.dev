<?php

namespace App\Http\Controllers\Security;

use App\Enums\ApiAbility;
use App\Http\Controllers\Controller;
use App\Models\ApiCredential;
use App\Models\Installation;
use App\Models\SecurityEvent;
use App\Models\SecuritySettings;
use App\Rules\WithoutSecrets;
use App\Services\Security\ApiCredentialService;
use App\Support\AuditLogPresenter;
use App\Support\SecurityPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Credenciales de API de las instalaciones.
 */
class ApiCredentialController extends Controller
{
    private const STATUSES = ['activa' => 'Activa', 'por_vencer' => 'Por vencer', 'vencida' => 'Vencida', 'revocada' => 'Revocada'];

    public function __construct(private ApiCredentialService $credentials) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ApiCredential::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ]);

        $query = ApiCredential::query()->when(trim((string) ($filters['q'] ?? '')), function (Builder $query, string $term) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(fn (Builder $query) => $query->where('name', 'like', $like)->orWhere('key_id', 'like', $like)
                ->orWhereHas('installation', fn (Builder $installation) => $installation->where('code', 'like', $like)
                    ->orWhereHas('client', fn (Builder $client) => $client->where('trade_name', 'like', $like))));
        });

        return Inertia::render('security/api/index', [
            'credentials' => (clone $query)
                ->with(['installation:id,code,client_id', 'installation.client:id,trade_name'])
                ->when($filters['estado'] ?? null, fn (Builder $query, string $status) => $query->withStatus($status))
                ->orderByRaw('CASE WHEN revoked_at IS NULL THEN 0 ELSE 1 END')->latest('id')
                ->paginate(25)->withQueryString()
                ->through(fn (ApiCredential $credential) => $this->present($credential)),
            'filters' => ['q' => $filters['q'] ?? null, 'estado' => $filters['estado'] ?? null],
            'statusCounts' => collect(self::STATUSES)->map(fn (string $label, string $status) => (clone $query)->withStatus($status)->count()),
            'statuses' => collect(self::STATUSES)->map(fn (string $label, string $value) => compact('value', 'label'))->values(),
            'form' => $request->user()->can('create', ApiCredential::class) ? $this->form() : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ApiCredential::class);

        $request->merge(['allowed_ips' => array_values(array_filter(preg_split('/[\s,;]+/', (string) $request->input('allowed_ips')) ?: []))]);
        $data = $request->validate([
            'installation_id' => ['required', 'integer', Rule::exists('installations', 'id')],
            'name' => ['required', 'string', 'max:100', new WithoutSecrets],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => [Rule::enum(ApiAbility::class)],
            'allowed_ips' => ['array', 'max:20'],
            'allowed_ips.*' => ['ip'],
            'expires_on' => $this->expiryRules(),
            'password' => ['required', 'current_password'],
        ], ['allowed_ips.*.ip' => 'Escribe direcciones IP válidas, una por línea.', 'abilities.required' => 'Elige al menos un permiso.'], [
            'installation_id' => 'instalación', 'name' => 'nombre', 'abilities' => 'permisos', 'allowed_ips' => 'IP autorizadas',
            'expires_on' => 'vencimiento', 'password' => 'contraseña',
        ]);

        [$credential, $secret] = $this->credentials->create([
            'installation_id' => (int) $data['installation_id'],
            'name' => $data['name'],
            'abilities' => array_values(array_unique($data['abilities'])),
            'allowed_ips' => $data['allowed_ips'] ?: null,
            'expires_at' => Carbon::parse($data['expires_on'])->endOfDay(),
        ], $request->user());

        return $this->withSecret('Credencial creada.', $credential, $secret);
    }

    public function show(Request $request, ApiCredential $credential): Response
    {
        Gate::authorize('view', $credential);

        $credential->load(['installation:id,code,client_id', 'installation.client:id,trade_name', 'creator:id,name', 'revoker:id,name', 'replacement:id,key_id']);

        return Inertia::render('security/api/show', [
            'credential' => [
                ...$this->present($credential),
                'installationId' => $credential->installation_id,
                'abilities' => array_map(fn (string $ability) => ApiAbility::tryFrom($ability)?->label() ?? $ability, $credential->abilities),
                'allowedIps' => $credential->allowed_ips ?? [],
                'lastUsedIp' => $credential->last_used_ip,
                'requestsCount' => $credential->requests_count,
                'replacement' => $credential->replacement ? ['id' => $credential->replacement->id, 'keyId' => $credential->replacement->key_id] : null,
                'revokedAt' => $credential->revoked_at?->toIso8601String(),
                'revokedBy' => $credential->revoker?->name,
                'revokeReason' => $credential->revoke_reason,
                'createdBy' => $credential->creator?->name,
            ],
            'history' => $credential->auditLogs()->with('user:id,name')->latest('id')->get()
                ->map(fn ($log) => AuditLogPresenter::entry($log, ['key_id' => 'Clave', 'installation_id' => 'Instalación', 'expires_at' => 'Vence'], fn (string $field, mixed $value) => $field === 'installation_id' ? $credential->installation->code : $value)),
            // Solo los rechazos: los avisos correctos se cuentan, no se listan.
            'rejections' => SecurityEvent::query()->whereNull('user_id')->where('metadata', 'like', '%"credencial":"'.$credential->key_id.'"%')
                ->latest('created_at')->latest('id')->limit(30)->with(['user:id,name', 'reviewer:id,name', 'incident:id,code'])->get()
                ->map(fn (SecurityEvent $event) => SecurityPresenter::eventDetail($event)),
            'endpoint' => route('api.installation.status'),
            'canControl' => $request->user()->can('control', $credential),
            'defaultExpiry' => today()->addDays(SecuritySettings::current()->api_days)->toDateString(),
        ]);
    }

    public function rotate(Request $request, ApiCredential $credential): RedirectResponse
    {
        Gate::authorize('control', $credential);

        $data = $request->validate([
            'grace' => ['required', Rule::in(['0', '24', '72'])],
            'expires_on' => $this->expiryRules(),
            'password' => ['required', 'current_password'],
        ], [], ['grace' => 'plazo', 'expires_on' => 'vencimiento', 'password' => 'contraseña']);

        [$next, $secret] = $this->credentials->rotate($credential, (int) $data['grace'], Carbon::parse($data['expires_on'])->endOfDay(), $request->user());

        return $this->withSecret('Credencial nueva creada.', $next, $secret);
    }

    public function revoke(Request $request, ApiCredential $credential): RedirectResponse
    {
        Gate::authorize('control', $credential);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:230', new WithoutSecrets],
            'password' => ['required', 'current_password'],
        ], [], ['reason' => 'motivo', 'password' => 'contraseña']);

        $this->credentials->revoke($credential, $data['reason'], $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Credencial revocada. Ya no sirve.']);

        return back();
    }

    /**
     * Nunca incluye el secreto.
     *
     * @return array<string, mixed>
     */
    private function present(ApiCredential $credential): array
    {
        return [
            'id' => $credential->id,
            'name' => $credential->name,
            'keyId' => $credential->key_id,
            'installation' => $credential->installation->code,
            'client' => $credential->installation->client?->trade_name,
            'status' => $credential->status(),
            'statusLabel' => self::STATUSES[$credential->status()],
            'lastUsedAt' => $credential->last_used_at?->toIso8601String(),
            'reportedVersion' => $credential->reported_version,
            'expiresAt' => $credential->expires_at->toIso8601String(),
            'createdAt' => $credential->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function form(): array
    {
        return [
            'installations' => Installation::query()->holdingResources()->with(['client:id,trade_name', 'product:id,name', 'project:id,name'])->orderBy('code')->get()
                ->map(fn (Installation $installation) => ['value' => (string) $installation->id, 'label' => "{$installation->code} · {$installation->targetName()} · {$installation->client->trade_name}"]),
            'abilities' => ApiAbility::options(),
            'defaultExpiry' => today()->addDays(SecuritySettings::current()->api_days)->toDateString(),
            'maxExpiry' => today()->addDays(ApiCredential::MAX_DAYS)->toDateString(),
        ];
    }

    /**
     * @return list<string>
     */
    private function expiryRules(): array
    {
        return ['required', 'date_format:Y-m-d', 'after:today', 'before_or_equal:'.today()->addDays(ApiCredential::MAX_DAYS)->toDateString()];
    }

    /** El secreto viaja una sola vez y no se guarda en la sesión después. */
    private function withSecret(string $message, ApiCredential $credential, string $secret): RedirectResponse
    {
        Inertia::flash('apiSecret', $secret);
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('security.api.show', $credential);
    }
}
