<?php

namespace App\Http\Controllers\Security;

use App\Enums\Permission;
use App\Enums\SecurityEventType;
use App\Enums\SecurityLevel;
use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\User;
use App\Rules\WithoutSecrets;
use App\Services\AuditLogger;
use App\Support\SecurityPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Eventos de seguridad. Lo ocurrido no se edita; solo se anota su revisión.
 */
class EventController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(Permission::SecurityView->value);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'gravedad' => ['nullable', Rule::enum(SecurityLevel::class)],
            'tipo' => ['nullable', Rule::enum(SecurityEventType::class)],
            'usuario' => ['nullable', 'integer'],
            'revision' => ['nullable', Rule::in([SecurityEvent::REVIEW_PENDING, SecurityEvent::REVIEW_DONE])],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
        ], ['hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.']);

        $query = SecurityEvent::query()
            ->when(trim((string) ($filters['q'] ?? '')), function (Builder $query, string $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn (Builder $query) => $query
                    ->where('email', 'like', $like)->orWhere('ip_address', 'like', $like)
                    ->orWhereIn('user_id', User::query()->where('name', 'like', $like)->select('id')));
            })
            ->when($filters['tipo'] ?? null, fn (Builder $query, string $type) => $query->where('event', $type))
            ->when($filters['usuario'] ?? null, fn (Builder $query, int|string $id) => $query->where('user_id', $id))
            ->when($filters['revision'] ?? null, fn (Builder $query, string $review) => $query->where('review', $review))
            ->when($filters['desde'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '>=', $date))
            ->when($filters['hasta'] ?? null, fn (Builder $query, string $date) => $query->where('created_at', '<=', "{$date} 23:59:59"));
        $counts = (clone $query)->selectRaw('level, COUNT(*) as total')->groupBy('level')->pluck('total', 'level');

        return Inertia::render('security/events', [
            'events' => (clone $query)
                ->with(['user:id,name', 'reviewer:id,name', 'incident:id,code'])
                ->when($filters['gravedad'] ?? null, fn (Builder $query, string $level) => $query->where('level', $level))
                ->latest('created_at')->latest('id')
                ->paginate(30)->withQueryString()
                ->through(fn (SecurityEvent $event) => SecurityPresenter::eventDetail($event)),
            'filters' => collect(['q', 'gravedad', 'tipo', 'usuario', 'revision', 'desde', 'hasta'])->mapWithKeys(fn (string $key) => [$key => $filters[$key] ?? null]),
            'levelCounts' => collect(SecurityLevel::cases())->mapWithKeys(fn (SecurityLevel $level) => [$level->value => (int) ($counts[$level->value] ?? 0)]),
            'pending' => SecurityEvent::query()->where('review', SecurityEvent::REVIEW_PENDING)->count(),
            'levels' => SecurityLevel::options(),
            'types' => array_map(fn (SecurityEventType $type) => ['value' => $type->value, 'label' => $type->label()], SecurityEventType::cases()),
            'users' => User::query()->orderBy('name')->get(['id', 'name'])->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name]),
            'canCreateIncident' => $request->user()->can('create', SecurityIncident::class),
            'canReview' => $request->user()->can(Permission::SecurityEventsReview->value),
        ]);
    }

    /** Marca un evento para revisarlo después, o anota que ya se revisó. */
    public function review(Request $request, SecurityEvent $securityEvent, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize(Permission::SecurityEventsReview->value);

        $data = $request->validate([
            'review' => ['required', Rule::in([SecurityEvent::REVIEW_PENDING, SecurityEvent::REVIEW_DONE])],
            'note' => ['nullable', Rule::requiredIf($request->input('review') === SecurityEvent::REVIEW_DONE), 'string', 'max:230', new WithoutSecrets],
        ], [], ['review' => 'revisión', 'note' => 'conclusión']);

        $done = $data['review'] === SecurityEvent::REVIEW_DONE;

        DB::transaction(function () use ($securityEvent, $data, $done, $request, $audit) {
            $securityEvent->forceFill([
                'review' => $data['review'],
                'review_note' => $data['note'] ?? null,
                'reviewed_at' => $done ? now() : null,
                'reviewed_by' => $done ? $request->user()->id : null,
            ])->save();

            $audit->record($securityEvent, $done ? 'reviewed' : 'marked_for_review', $data['note'] ?? $securityEvent->event->label());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $done ? 'Evento revisado.' : 'Evento marcado para revisar.']);

        return back();
    }
}
