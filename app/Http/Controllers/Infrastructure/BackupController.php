<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\BackupStatus;
use App\Enums\BackupStorage;
use App\Enums\BackupType;
use App\Enums\RestoreKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\BackupRequest;
use App\Models\Backup;
use App\Models\BackupRestore;
use App\Models\BackupSchedule;
use App\Rules\WithoutSecrets;
use App\Services\Infrastructure\BackupService;
use App\Support\BackupPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Respaldos registrados, su verificación y sus restauraciones.
 */
class BackupController extends Controller
{
    public function __construct(private BackupService $backups) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Backup::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(BackupStatus::class)],
            'tipo' => ['nullable', Rule::enum(BackupType::class)],
            'atencion' => ['nullable', Rule::in(['1'])],
        ]);

        $query = Backup::query()
            ->search($filters['q'] ?? null)
            ->when($filters['tipo'] ?? null, fn ($query, string $type) => $query->where('type', $type));
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('infrastructure/backups/index', [
            'backups' => (clone $query)
                ->with(BackupPresenter::WITH)
                ->when($filters['estado'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->when($filters['atencion'] ?? null, fn ($query) => $query->needsAttention())
                ->latest('scheduled_for')->latest('id')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (Backup $backup) => BackupPresenter::backup($backup)),
            'filters' => [
                'q' => $filters['q'] ?? null,
                'estado' => $filters['estado'] ?? null,
                'tipo' => $filters['tipo'] ?? null,
                'atencion' => $filters['atencion'] ?? null,
            ],
            'statusCounts' => collect(BackupStatus::cases())->mapWithKeys(fn (BackupStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'attention' => Backup::query()->needsAttention()->count(),
            'overdueSchedules' => BackupSchedule::query()->overdue()->count(),
            'options' => ['statuses' => BackupStatus::options(), 'types' => BackupType::options()],
            'form' => $request->user()->can('create', Backup::class) ? BackupPresenter::form() : null,
        ]);
    }

    public function store(BackupRequest $request): RedirectResponse
    {
        $backup = $this->backups->create($request->payload(), $request->user());

        return $this->done("Respaldo {$backup->code} programado.", to_route('infrastructure.backups.show', $backup));
    }

    public function show(Request $request, Backup $backup): Response
    {
        Gate::authorize('view', $backup);

        $backup->load([
            ...BackupPresenter::WITH, 'schedule:id,name', 'creator:id,name', 'verifier:id,name',
            'restores' => fn ($query) => $query->with(['authorizer:id,name', 'recorder:id,name'])->latest('id'),
        ]);
        $user = $request->user();
        $canUpdate = $user->can('update', $backup);
        $restorable = $backup->status === BackupStatus::Completed && $backup->restores->whereNull('succeeded')->isEmpty();

        return Inertia::render('infrastructure/backups/show', [
            'backup' => BackupPresenter::detail($backup),
            'history' => BackupPresenter::history($backup->auditLogs()->with('user:id,name')->latest('id')->get()),
            'storages' => BackupStorage::options(),
            'can' => [
                'update' => $canUpdate && $backup->status->isOpen(),
                'test' => $restorable && $user->can('restore', [$backup, RestoreKind::Test]),
                'restore' => $restorable && $user->can('restore', [$backup, RestoreKind::Real]),
                'recordTest' => $user->can('restore', [$backup, RestoreKind::Test]),
                'recordReal' => $user->can('restore', [$backup, RestoreKind::Real]),
                'delete' => $user->can('delete', $backup),
            ],
        ]);
    }

    public function start(Backup $backup): RedirectResponse
    {
        Gate::authorize('update', $backup);

        $this->backups->start($backup);

        return $this->done('Respaldo en ejecución.');
    }

    public function complete(Request $request, Backup $backup): RedirectResponse
    {
        Gate::authorize('update', $backup);

        $data = $request->validate([
            'started_at' => ['required', 'date', 'before_or_equal:finished_at'],
            'finished_at' => ['required', 'date', 'before_or_equal:now'],
            'size' => ['required', 'numeric', 'min:0.01', 'max:99999999', 'decimal:0,2'],
            'unit' => ['required', Rule::in(['MB', 'GB'])],
            'storage' => ['required', Rule::enum(BackupStorage::class)],
            'location' => ['required', 'string', 'max:255', new WithoutSecrets],
            'verification' => ['required', 'string', 'min:10', 'max:230', new WithoutSecrets],
            'verified' => ['accepted'],
        ], ['verified.accepted' => 'Confirma que comprobaste la copia.'], [
            'started_at' => 'inicio', 'finished_at' => 'fin', 'size' => 'tamaño', 'unit' => 'unidad',
            'storage' => 'almacenamiento', 'location' => 'ubicación', 'verification' => 'cómo se comprobó',
        ]);

        $this->backups->complete($backup, [
            ...Arr::only($data, ['started_at', 'finished_at', 'storage', 'location', 'verification']),
            'size_mb' => round((float) $data['size'] * ($data['unit'] === 'GB' ? 1024 : 1), 2),
        ], $request->user());

        return $this->done('Respaldo completado y verificado.');
    }

    public function fail(Request $request, Backup $backup): RedirectResponse
    {
        Gate::authorize('update', $backup);

        $data = $request->validate([
            'finished_at' => ['required', 'date', 'before_or_equal:now'],
            'reason' => ['required', 'string', 'max:230', new WithoutSecrets],
        ], [], ['finished_at' => 'fecha y hora', 'reason' => 'motivo']);

        $this->backups->fail($backup, $data['finished_at'], $data['reason']);

        return $this->done('Respaldo marcado como fallido.');
    }

    public function cancel(Request $request, Backup $backup): RedirectResponse
    {
        Gate::authorize('update', $backup);

        $data = $request->validate(['reason' => ['required', 'string', 'max:230', new WithoutSecrets]], [], ['reason' => 'motivo']);
        $this->backups->cancel($backup, $data['reason']);

        return $this->done('Respaldo cancelado.');
    }

    public function destroy(Backup $backup): RedirectResponse
    {
        Gate::authorize('delete', $backup);

        $this->backups->delete($backup);

        return $this->done("Respaldo {$backup->code} eliminado.", to_route('infrastructure.backups.index'));
    }

    /** Autoriza una restauración; no la ejecuta. */
    public function restore(Request $request, Backup $backup): RedirectResponse
    {
        $kind = RestoreKind::tryFrom((string) $request->input('kind')) ?? RestoreKind::Real;
        Gate::authorize('restore', [$backup, $kind]);

        $data = $request->validate([
            'kind' => ['required', Rule::enum(RestoreKind::class)],
            'destination' => ['required', 'string', 'max:150', new WithoutSecrets],
            'destination_confirmation' => ['required', 'same:destination'],
            'reason' => ['required', 'string', 'max:200', new WithoutSecrets],
            'password' => ['required', 'current_password'],
        ], ['destination_confirmation.same' => 'No coincide con el destino.'], [
            'kind' => 'tipo', 'destination' => 'destino', 'destination_confirmation' => 'confirmación del destino', 'reason' => 'motivo', 'password' => 'contraseña',
        ]);

        $this->backups->authorizeRestore($backup, $kind, Arr::only($data, ['destination', 'reason']), $request->user());

        return $this->done("{$kind->label()} autorizada. Anota el resultado cuando la hagas.");
    }

    public function restoreResult(Request $request, Backup $backup, BackupRestore $restore): RedirectResponse
    {
        Gate::authorize('restore', [$backup, $restore->kind]);

        $data = $request->validate([
            'succeeded' => ['required', 'boolean'],
            'performed_on' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:'.$restore->authorized_at->toDateString()],
            'outcome' => ['required', 'string', 'max:200', new WithoutSecrets],
        ], [], ['succeeded' => 'resultado', 'performed_on' => 'fecha', 'outcome' => 'qué se comprobó']);

        $this->backups->recordRestore($backup, $restore, [...$data, 'succeeded' => $request->boolean('succeeded')], $request->user());

        return $this->done('Resultado registrado.');
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
