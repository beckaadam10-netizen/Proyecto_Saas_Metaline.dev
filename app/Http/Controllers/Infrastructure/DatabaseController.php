<?php

namespace App\Http\Controllers\Infrastructure;

use App\Enums\DatabaseEngine;
use App\Enums\DatabaseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\DatabaseRequest;
use App\Models\Backup;
use App\Models\DatabaseInstance;
use App\Models\DatabaseSize;
use App\Models\Server;
use App\Rules\WithoutSecrets;
use App\Services\Infrastructure\DatabaseService;
use App\Support\BackupPresenter;
use App\Support\DatabasePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Inventario de bases de datos: el panel nunca se conecta a ellas.
 */
class DatabaseController extends Controller
{
    public function __construct(private DatabaseService $databases) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', DatabaseInstance::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(DatabaseStatus::class)],
            'motor' => ['nullable', Rule::enum(DatabaseEngine::class)],
            'servidor' => ['nullable', 'integer'],
        ]);

        $query = DatabaseInstance::query()
            ->search($filters['q'] ?? null)
            ->when($filters['motor'] ?? null, fn ($query, string $engine) => $query->where('engine', $engine))
            ->when($filters['servidor'] ?? null, fn ($query, int $id) => $query->where('server_id', $id));
        $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('infrastructure/databases/index', [
            'databases' => (clone $query)
                ->with(DatabasePresenter::WITH)
                ->when($filters['estado'] ?? null, fn ($query, string $status) => $query->where('status', $status))
                ->orderByRaw('CASE WHEN status = ? THEN 1 ELSE 0 END', [DatabaseStatus::Retired->value])
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (DatabaseInstance $database) => DatabasePresenter::database($database)),
            'filters' => [
                'q' => $filters['q'] ?? null,
                'estado' => $filters['estado'] ?? null,
                'motor' => $filters['motor'] ?? null,
                'servidor' => $filters['servidor'] ?? null,
            ],
            'statusCounts' => collect(DatabaseStatus::cases())->mapWithKeys(fn (DatabaseStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)]),
            'options' => [
                'statuses' => DatabaseStatus::options(),
                'engines' => DatabaseEngine::options(),
                'servers' => Server::query()->whereHas('databases')->orderBy('name')->get(['id', 'name'])
                    ->map(fn (Server $server) => ['value' => (string) $server->id, 'label' => $server->name]),
            ],
            'form' => $request->user()->can('create', DatabaseInstance::class) ? DatabasePresenter::form() : null,
        ]);
    }

    public function store(DatabaseRequest $request): RedirectResponse
    {
        $database = $this->databases->create($request->validated(), $request->user());

        return $this->done("{$database->name} registrada.", to_route('infrastructure.databases.show', $database));
    }

    public function show(Request $request, DatabaseInstance $database): Response
    {
        Gate::authorize('view', $database);

        $database->load([
            ...DatabasePresenter::WITH, 'creator:id,name',
            'sizes' => fn ($query) => $query->with('creator:id,name')->latest('measured_on')->latest('id'),
        ]);
        $canUpdate = $request->user()->can('update', $database);

        return Inertia::render('infrastructure/databases/show', [
            'database' => DatabasePresenter::detail($database),
            'history' => DatabasePresenter::history($database->auditLogs()->with('user:id,name')->latest('id')->get()),
            'backups' => $database->backups()->with(BackupPresenter::WITH)->latest('scheduled_for')->latest('id')->limit(50)->get()
                ->map(fn (Backup $backup) => BackupPresenter::backup($backup)),
            'backupForm' => $request->user()->can('create', Backup::class) ? BackupPresenter::form() : null,
            'statuses' => DatabaseStatus::options(),
            'form' => $canUpdate ? DatabasePresenter::form($database) : null,
            'can' => [
                'update' => $canUpdate,
                'measure' => $canUpdate && $database->status !== DatabaseStatus::Retired,
                'delete' => $request->user()->can('delete', $database),
            ],
        ]);
    }

    public function update(DatabaseRequest $request, DatabaseInstance $database): RedirectResponse
    {
        $this->databases->update($database, $request->validated());

        return $this->done('Base de datos actualizada.');
    }

    public function status(Request $request, DatabaseInstance $database): RedirectResponse
    {
        Gate::authorize('update', $database);

        $data = $request->validate([
            'status' => ['required', Rule::enum(DatabaseStatus::class)],
            'note' => ['nullable', 'string', 'max:230', new WithoutSecrets],
        ], [], ['status' => 'estado', 'note' => 'motivo']);

        $status = DatabaseStatus::from($data['status']);
        $this->databases->changeStatus($database, $status, $data['note'] ?? null);

        return $this->done("La base de datos pasó a {$status->label()}.");
    }

    public function storeSize(Request $request, DatabaseInstance $database): RedirectResponse
    {
        Gate::authorize('update', $database);

        $data = $request->validate([
            'size' => ['required', 'numeric', 'min:0.01', 'max:99999999', 'decimal:0,2'],
            'unit' => ['required', Rule::in(['MB', 'GB'])],
            'measured_on' => ['required', 'date', 'before_or_equal:today'],
        ], [], ['size' => 'tamaño', 'unit' => 'unidad', 'measured_on' => 'fecha de medición']);

        $this->databases->recordSize($database, [
            'measured_on' => $data['measured_on'],
            'size_mb' => round((float) $data['size'] * ($data['unit'] === 'GB' ? 1024 : 1), 2),
        ], $request->user());

        return $this->done('Tamaño registrado.');
    }

    public function destroySize(DatabaseInstance $database, DatabaseSize $size): RedirectResponse
    {
        Gate::authorize('update', $database);

        $this->databases->deleteSize($database, $size);

        return $this->done('Medición quitada.');
    }

    public function configuration(Request $request, DatabaseInstance $database): RedirectResponse
    {
        Gate::authorize('update', $database);

        $data = $request->validate([
            'changed_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:230', new WithoutSecrets],
        ], [], ['changed_on' => 'fecha del cambio', 'description' => 'descripción']);

        $this->databases->recordConfiguration($database, $data['changed_on'], $data['description']);

        return $this->done('Cambio de configuración anotado.');
    }

    public function destroy(DatabaseInstance $database): RedirectResponse
    {
        Gate::authorize('delete', $database);

        $this->databases->delete($database);

        return $this->done("{$database->name} eliminada del inventario.", to_route('infrastructure.databases.index'));
    }

    private function done(string $message, ?RedirectResponse $response = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $response ?? back();
    }
}
