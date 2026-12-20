<?php

namespace App\Http\Controllers\Security;

use App\Enums\Permission;
use App\Enums\SecurityEventType;
use App\Http\Controllers\Controller;
use App\Models\SecuritySettings;
use App\Services\AuditLogger;
use App\Services\Security\SecurityPolicies;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Once;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Políticas vigentes y los parámetros que se pueden ajustar.
 */
class PolicyController extends Controller
{
    public const LABELS = [
        'session_minutes' => 'minutos sin uso para cerrar la sesión',
        'password_min' => 'largo mínimo de la contraseña',
        'login_per_minute' => 'intentos por minuto',
        'login_per_account' => 'intentos por cuenta cada 15 minutos',
        'failures_high' => 'intentos fallidos para un evento alto',
        'failures_critical' => 'intentos fallidos para un evento crítico',
        'accounts_per_ip' => 'cuentas probadas desde una IP',
        'events_months' => 'meses que se conservan los accesos',
        'api_per_minute' => 'solicitudes de API por minuto',
        'api_days' => 'días de vigencia de una credencial',
    ];

    public function index(SecurityPolicies $policies): Response
    {
        Gate::authorize(Permission::SecurityPoliciesView->value);

        return Inertia::render('security/policies', ['policies' => $policies->all(), 'production' => $policies->production()]);
    }

    public function edit(): Response
    {
        Gate::authorize(Permission::SecurityConfigure->value);

        $settings = SecuritySettings::current();

        return Inertia::render('security/settings', [
            'settings' => Arr::only($settings->getAttributes(), array_keys(SecuritySettings::FIELDS)),
            'limits' => array_map(fn (array $field) => ['initial' => $field[0], 'min' => $field[1], 'max' => $field[2]], SecuritySettings::FIELDS),
            'updatedAt' => $settings->updated_at?->toIso8601String(),
        ]);
    }

    public function update(Request $request, AuditLogger $audit, SecurityLogger $security): RedirectResponse
    {
        Gate::authorize(Permission::SecurityConfigure->value);

        $rules = array_map(fn (array $field) => ['required', 'integer', "min:{$field[1]}", "max:{$field[2]}"], SecuritySettings::FIELDS);
        $rules['failures_critical'][] = 'gt:failures_high';
        $data = $request->validate([...$rules, 'password' => ['required', 'current_password']], [
            'failures_critical.gt' => 'Debe ser mayor que el de un evento alto.',
        ], [...self::LABELS, 'password' => 'contraseña']);
        unset($data['password']);
        $data = array_map(intval(...), $data);

        $changed = DB::transaction(function () use ($data, $audit, $security, $request) {
            $settings = SecuritySettings::query()->lockForUpdate()->first() ?? SecuritySettings::initial();
            $old = $settings->only(array_keys($data));
            $changes = array_keys(array_diff_assoc($data, $old));

            if ($changes === []) {
                return false;
            }

            $settings->fill($data)->save();
            $audit->record($settings, 'updated', 'Configuración de seguridad', Arr::only($old, $changes), Arr::only($data, $changes));
            $security->record(SecurityEventType::SettingsChanged, $request->user(), metadata: [
                'cambios' => implode(', ', array_map(fn (string $field) => self::LABELS[$field].": {$old[$field]} → {$data[$field]}", $changes)),
                'responsable' => $request->user()->email,
            ]);

            return true;
        });

        Once::flush();
        Inertia::flash('toast', ['type' => 'success', 'message' => $changed ? 'Configuración guardada.' : 'No había cambios que guardar.']);

        return back();
    }
}
