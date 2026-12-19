<?php

namespace App\Http\Controllers\Settings;

use App\Enums\SecurityEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\TwoFactorAuthenticationRequest;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Security\UserSessions;
use App\Services\SecurityLogger;
use App\Support\UserAgentSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Features;

class SecurityController extends Controller
{
    /**
     * Show the user's security settings page.
     */
    public function edit(TwoFactorAuthenticationRequest $request): Response
    {
        $props = [
            'canManageTwoFactor' => Features::canManageTwoFactorAuthentication(),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'recentActivity' => $this->recentActivity($request->user()),
        ];

        if (Features::canManageTwoFactorAuthentication()) {
            $request->ensureStateIsValid();

            $props['twoFactorEnabled'] = $request->user()->hasEnabledTwoFactorAuthentication();
            $props['requiresConfirmation'] = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        return Inertia::render('settings/security', $props);
    }

    /**
     * Últimos eventos de seguridad de la cuenta del propio usuario.
     *
     * @return list<array<string, mixed>>
     */
    private function recentActivity(User $user): array
    {
        return SecurityEvent::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(12)
            ->get()
            ->map(fn (SecurityEvent $event) => [
                'id' => $event->id,
                'label' => $event->event->label(),
                'severity' => $event->event->severity(),
                'ip' => $event->ip_address,
                'device' => $event->user_agent ? UserAgentSummary::from($event->user_agent)['label'] : null,
                'at' => $event->created_at->toIso8601String(),
                'ago' => $event->created_at->diffForHumans(),
            ])
            ->values()
            ->all();
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request, UserSessions $sessions, SecurityLogger $logger): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->password,
        ]);

        event(new PasswordUpdatedViaController($request->user()));

        // Las demás sesiones pudieron abrirse con la clave anterior.
        $closed = $sessions->close($request->user(), $request->session()->getId());

        if ($closed > 0) {
            $logger->record(SecurityEventType::OtherSessionsTerminated, $request->user(), metadata: ['sesiones_cerradas' => $closed, 'motivo' => 'cambio de contraseña']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password updated.')]);

        return back();
    }
}
