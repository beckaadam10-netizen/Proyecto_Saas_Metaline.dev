<?php

namespace App\Http\Controllers\Infrastructure;

use App\Http\Controllers\Controller;
use App\Http\Requests\Infrastructure\BackupScheduleRequest;
use App\Models\BackupSchedule;
use App\Services\Infrastructure\BackupService;
use App\Support\BackupPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Políticas de respaldo: frecuencia, retención y almacenamiento.
 */
class BackupScheduleController extends Controller
{
    public function __construct(private BackupService $backups) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', BackupSchedule::class);

        return Inertia::render('infrastructure/backups/schedules', [
            'schedules' => BackupSchedule::query()
                ->with(BackupPresenter::WITH)
                ->withCount('backups')
                ->orderByDesc('is_active')
                ->orderByRaw('CASE WHEN next_run_on IS NULL THEN 1 ELSE 0 END')
                ->orderBy('next_run_on')->orderBy('id')
                ->paginate(25)
                ->through(fn (BackupSchedule $schedule) => BackupPresenter::schedule($schedule)),
            'form' => $request->user()->can('create', BackupSchedule::class) ? BackupPresenter::form() : null,
        ]);
    }

    public function store(BackupScheduleRequest $request): RedirectResponse
    {
        $this->backups->createSchedule($request->payload(), $request->user());

        return $this->done('Política registrada.');
    }

    public function update(BackupScheduleRequest $request, BackupSchedule $schedule): RedirectResponse
    {
        $this->backups->updateSchedule($schedule, $request->payload());

        return $this->done('Política actualizada.');
    }

    public function toggle(BackupSchedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $schedule);

        $this->backups->toggleSchedule($schedule);

        return $this->done($schedule->is_active ? 'Política activada.' : 'Política pausada.');
    }

    public function destroy(BackupSchedule $schedule): RedirectResponse
    {
        Gate::authorize('delete', $schedule);

        $this->backups->deleteSchedule($schedule);

        return $this->done('Política eliminada.');
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
