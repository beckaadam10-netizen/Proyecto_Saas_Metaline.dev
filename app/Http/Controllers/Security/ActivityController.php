<?php

namespace App\Http\Controllers\Security;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Security\ActivityLog;
use App\Support\AuditVocabulary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Registro de actividades: solo consulta, no hay forma de cambiarlo.
 */
class ActivityController extends Controller
{
    public function __invoke(Request $request, ActivityLog $log): Response
    {
        Gate::authorize(Permission::AuditView->value);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'modulo' => ['nullable', Rule::in(array_keys(AuditVocabulary::MODULES))],
            'usuario' => ['nullable', 'integer'],
            'resultado' => ['nullable', Rule::in(['correcto', 'rechazado'])],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', ...($request->filled('desde') ? ['after_or_equal:desde'] : [])],
        ], ['hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.']);

        return Inertia::render('security/activity', [
            'activity' => $log->paginate($filters),
            'filters' => collect(['q', 'modulo', 'usuario', 'resultado', 'desde', 'hasta'])->mapWithKeys(fn (string $key) => [$key => $filters[$key] ?? null]),
            'modules' => collect(AuditVocabulary::MODULES)->map(fn (string $label, string $value) => compact('value', 'label'))->values(),
            'users' => User::query()->orderBy('name')->get(['id', 'name'])->map(fn (User $user) => ['value' => (string) $user->id, 'label' => $user->name]),
        ]);
    }
}
