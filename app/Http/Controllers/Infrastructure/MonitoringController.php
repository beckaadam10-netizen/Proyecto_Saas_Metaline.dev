<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\AlertType;
use App\Enums\ServerStatus;
use App\Http\Controllers\Controller;
use App\Jobs\CheckDomain;
use App\Models\Domain;
use App\Models\DomainCheck;
use App\Models\MonitorAlert;
use App\Models\MonitorSettings;
use App\Models\Server;
use App\Rules\WithoutSecrets;
use App\Services\AuditLogger;
use App\Services\Infrastructure\Monitoring\AlertService;
use App\Support\MonitoringPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Estado de los dominios, alertas y umbrales.
 */
class MonitoringController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', MonitorAlert::class);

        return Inertia::render('infrastructure/monitoring/index', [
            'domains' => Domain::query()->monitored()->with(['client:id,trade_name', 'latestCheck'])->orderBy('name')->paginate(25)
                ->through(fn (Domain $domain) => MonitoringPresenter::domain($domain)),
            'alerts' => MonitorAlert::query()->open()->mostSevere()->with(['subject', 'acknowledger:id,name'])->limit(10)->get()
                ->map(fn (MonitorAlert $alert) => MonitoringPresenter::alert($alert)),
            'openAlerts' => MonitorAlert::query()->open()->count(),
            'activeServers' => Server::query()->where('status', ServerStatus::Active->value)->count(),
            'lastCheckAt' => DomainCheck::query()->latest('id')->first()?->checked_at?->toIso8601String(),
            'settings' => MonitoringPresenter::settings(MonitorSettings::current()),
            'canManage' => $request->user()->can('manage', MonitorAlert::class),
        ]);
    }

    public function alerts(Request $request): Response
    {
        Gate::authorize('viewAny', MonitorAlert::class);

        $filters = $request->validate([
            'estado' => ['nullable', Rule::in(['abiertas', 'resueltas'])],
            'tipo' => ['nullable', Rule::enum(AlertType::class)],
        ]);
        $status = $filters['estado'] ?? 'abiertas';

        return Inertia::render('infrastructure/monitoring/alerts', [
            'alerts' => MonitorAlert::query()
                ->when($filters['tipo'] ?? null, fn ($query, string $type) => $query->where('type', $type))
                ->when($status === 'abiertas', fn ($query) => $query->open()->mostSevere(), fn ($query) => $query->whereNotNull('resolved_at')->latest('resolved_at')->latest('id'))
                ->with(['subject', 'acknowledger:id,name'])
                ->paginate(25)->withQueryString()
                ->through(fn (MonitorAlert $alert) => MonitoringPresenter::alert($alert)),
            'filters' => ['estado' => $status, 'tipo' => $filters['tipo'] ?? null],
            'types' => AlertType::options(),
            'canManage' => $request->user()->can('manage', MonitorAlert::class),
        ]);
    }

    public function acknowledge(Request $request, MonitorAlert $alert, AlertService $alerts): RedirectResponse
    {
        Gate::authorize('manage', MonitorAlert::class);

        $data = $request->validate(['note' => ['required', 'string', 'max:230', new WithoutSecrets]], [], ['note' => 'nota']);
        $alerts->acknowledge($alert, $data['note'], $request->user());

        return $this->done('Alerta en atención.');
    }

    /** Envía a la cola la revisión de todos los dominios vigilados. */
    public function run(AlertService $alerts): RedirectResponse
    {
        Gate::authorize('manage', MonitorAlert::class);

        $alerts->sync();
        $ids = MonitorSettings::current()->checks_enabled ? Domain::query()->monitored()->pluck('id') : collect();
        $ids->each(fn (int $id) => CheckDomain::dispatch($id));

        return $this->done($ids->isEmpty() ? 'Alertas actualizadas. No hay dominios que revisar.' : 'Revisión en marcha: en un momento verás los resultados.');
    }

    public function checkDomain(Domain $domain): RedirectResponse
    {
        Gate::authorize('update', $domain);

        if (! MonitorSettings::current()->checks_enabled || ! Domain::query()->monitored()->whereKey($domain->id)->exists()) {
            return $this->done('Este dominio no se está vigilando.', 'error');
        }

        CheckDomain::dispatch($domain->id);

        return $this->done('Revisión en marcha: en un momento verás el resultado.');
    }

    public function toggleDomain(Domain $domain, AuditLogger $audit, AlertService $alerts): RedirectResponse
    {
        Gate::authorize('update', $domain);

        DB::transaction(function () use ($domain, $audit) {
            $domain->forceFill(['is_monitored' => ! $domain->is_monitored])->save();
            $audit->record($domain, 'updated', $domain->is_monitored ? 'Revisión automática activada' : 'Revisión automática desactivada');
        });
        $alerts->sync();

        return $this->done($domain->is_monitored ? 'El dominio se revisará cada 15 minutos.' : 'El dominio ya no se revisará.');
    }

    public function settings(Request $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage', MonitorAlert::class);

        $data = $request->validate([
            'checks_enabled' => ['required', 'boolean'],
            'failures_to_alert' => ['required', 'integer', 'min:1', 'max:10'],
            'expiry_notice_days' => ['required', 'integer', 'min:1', 'max:180'],
            'slow_ms' => ['nullable', 'integer', 'min:100', 'max:20000'],
        ], [], [
            'checks_enabled' => 'revisión automática', 'failures_to_alert' => 'fallos seguidos',
            'expiry_notice_days' => 'días de aviso', 'slow_ms' => 'límite de respuesta',
        ]);

        DB::transaction(function () use ($data, $audit) {
            $settings = MonitorSettings::query()->lockForUpdate()->first() ?? new MonitorSettings;
            $old = $settings->only(array_keys($data));
            $settings->fill($data);

            if ($settings->isDirty() || ! $settings->exists) {
                $settings->save();
                $audit->record($settings, 'updated', 'Umbrales del monitoreo', $old, Arr::only($settings->getAttributes(), array_keys($data)));
            }
        });

        return $this->done('Umbrales guardados. Se aplican en la próxima revisión.');
    }

    private function done(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
