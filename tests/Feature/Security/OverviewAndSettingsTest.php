<?php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Enums\SecurityLevel;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\SecurityIncident;
use App\Models\SecuritySettings;
use App\Models\User;
use App\Services\SecurityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Dashboard, políticas, configuración y revisión integral (Paso 11, entrega 8).
 */
class OverviewAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $boss;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:30:00');
        $this->boss = User::factory()->superAdmin()->create();
        $this->actingAs($this->boss);
    }

    private function event(SecurityEventType $type, array $attributes = []): void
    {
        SecurityEvent::query()->create(['event' => $type, ...$attributes]);
    }

    private function save(array $overrides = [])
    {
        return $this->put(route('security.settings.update'), [...array_map(fn (array $field) => $field[0], SecuritySettings::FIELDS), 'password' => 'password', ...$overrides]);
    }

    public function test_without_events_the_dashboard_shows_zeros()
    {
        $this->get(route('security.index'))->assertInertia(fn (Assert $page) => $page
            ->component('security/overview')->where('status.level', 'normal')->where('status.reasons', [])
            ->where('totals.failedAttempts', 0)->where('totals.activeUsers', 1)->where('totals.lastActivity', null)
            ->has('charts.events', 7)->where('charts.events.6.value', 0)->where('recent', []));
    }

    public function test_the_dashboard_counts_what_is_registered_in_the_period()
    {
        $this->event(SecurityEventType::Login);
        $this->event(SecurityEventType::LoginFailed);
        $this->event(SecurityEventType::LoginFailed, ['created_at' => '2026-03-08 23:59:00']);
        $this->event(SecurityEventType::LoginFailed, ['created_at' => '2026-02-15 08:00:00']);

        $this->get(route('security.index'))->assertInertia(fn (Assert $page) => $page
            ->where('totals.failedAttempts', 2)
            ->where('charts.events.6.value', 2)->where('charts.access.6', ['label' => '10 mar.', 'accepted' => 1, 'rejected' => 1])->where('charts.access.4.rejected', 1)
            ->where('charts.levels.3.label', 'Bajo')->where('charts.levels.3.value', 2));
        $this->get(route('security.index', ['periodo' => 'hoy']))->assertInertia(fn (Assert $page) => $page
            ->has('charts.events', 24)->where('charts.events.10.value', 2)->where('totals.failedAttempts', 1)->where('period.label', 'Hoy'));
        $this->get(route('security.index', ['periodo' => '30d']))->assertInertia(fn (Assert $page) => $page->where('totals.failedAttempts', 3));
        $this->get(route('security.index', ['periodo' => 'personalizado', 'desde' => '2026-02-15', 'hasta' => '2026-02-15']))->assertInertia(fn (Assert $page) => $page
            ->where('totals.failedAttempts', 1)->where('charts.events.8.value', 1));
        $this->get(route('security.index', ['periodo' => 'personalizado', 'desde' => '2026-03-09', 'hasta' => '2026-03-01']))->assertInertia(fn (Assert $page) => $page->where('period.preset', '7d'));
    }

    public function test_the_status_explains_itself()
    {
        $this->event(SecurityEventType::Lockout);
        $this->get(route('security.index'))->assertInertia(fn (Assert $page) => $page->where('status.level', 'atencion')->where('status.reasons.0.text', '1 evento alto por revisar'));

        $this->event(SecurityEventType::Login, ['level' => SecurityLevel::Critical]);
        $this->get(route('security.index'))->assertInertia(fn (Assert $page) => $page->where('status.level', 'critico')->where('totals.criticalAlerts', 1));

        SecurityEvent::query()->update(['review' => 'revisado']);
        $incident = new SecurityIncident(['title' => 'x', 'description' => 'x', 'type' => 'otro', 'level' => 'bajo', 'detected_at' => now()]);
        $incident->forceFill(['status' => 'abierto'])->save();
        $this->get(route('security.index'))->assertInertia(fn (Assert $page) => $page->where('status.level', 'atencion')->where('totals.pendingIncidents', 1));
    }

    public function test_settings_have_limits_need_password_and_are_recorded()
    {
        $this->save(['password' => 'mala'])->assertSessionHasErrors('password');
        $this->save(['session_minutes' => 5000, 'password_min' => 6, 'login_per_minute' => 1000, 'events_months' => 1, 'failures_high' => 10, 'failures_critical' => 10])
            ->assertSessionHasErrors(['session_minutes', 'password_min', 'login_per_minute', 'events_months', 'failures_critical']);
        $this->assertSame(0, SecuritySettings::query()->count());

        // Guardar lo mismo no registra nada.
        $this->save()->assertSessionHasNoErrors();
        $this->assertSame(0, AuditLog::query()->count());

        $this->save(['session_minutes' => 30, 'password_min' => 16])->assertSessionHasNoErrors();
        $log = AuditLog::query()->sole();
        $this->assertSame([['session_minutes' => 120, 'password_min' => 12], ['session_minutes' => 30, 'password_min' => 16], $this->boss->id], [$log->old_values, $log->new_values, $log->user_id]);
        $event = SecurityEvent::query()->where('event', SecurityEventType::SettingsChanged->value)->sole();
        $this->assertSame(['alto', 'pendiente'], [$event->level->value, $event->review]);

        $this->get(route('security.activity'))->assertInertia(fn (Assert $page) => $page->where('activity.data.0.module', 'Seguridad')->has('activity.data', 1));
    }

    public function test_settings_really_apply()
    {
        $this->save(['session_minutes' => 30, 'password_min' => 16, 'failures_high' => 3, 'login_per_minute' => 3, 'events_months' => 6])->assertSessionHasNoErrors();

        // Sesiones
        DB::table('sessions')->insert(['id' => 'a', 'user_id' => $this->boss->id, 'payload' => '', 'last_activity' => now()->subMinutes(31)->timestamp]);
        $this->get(route('security.sessions.index'))->assertInertia(fn (Assert $page) => $page->where('lifetimeMinutes', 30)->has('sessions.data', 0));

        // Contraseñas
        $valid = fn (string $password) => Validator::make(['p' => $password], ['p' => Password::defaults()])->passes();
        $this->assertSame([false, true], [$valid('Corta-2026-Abc!'), $valid('Muy-Larga-2026-Abc!')]);

        // Gravedad
        $user = User::factory()->create();
        foreach (range(1, 3) as $_) {
            app(SecurityLogger::class)->record(SecurityEventType::LoginFailed, $user);
        }
        $this->assertSame(SecurityLevel::High, app(SecurityLogger::class)->record(SecurityEventType::Login, $user)->level);

        // Conservación
        $this->event(SecurityEventType::Logout, ['created_at' => now()->subMonths(7)]);
        $this->artisan('model:prune', ['--model' => [SecurityEvent::class]])->assertSuccessful();
        $this->assertSame(0, SecurityEvent::query()->where('event', SecurityEventType::Logout->value)->count());

        // Intentos
        $this->post(route('logout'));
        foreach (range(1, 4) as $_) {
            $this->post(route('login.store'), ['email' => 'nadie@x.test', 'password' => 'x']);
        }
        $this->assertSame(1, SecurityEvent::query()->where('event', SecurityEventType::Lockout->value)->count());
    }

    public function test_the_panel_survives_without_the_settings_table()
    {
        Schema::drop('security_settings');
        $this->get(route('dashboard'))->assertOk();
        $this->assertSame(120, config('session.lifetime'));
    }

    public function test_policies_tell_what_is_missing()
    {
        config(['app.url' => 'https://panel.metaline.dev', 'app.debug' => false, 'session.secure' => true, 'mail.default' => 'smtp', 'services.turnstile.site_key' => '1x00000000000000000000AA']);

        $this->get(route('security.policies'))->assertInertia(fn (Assert $page) => $page
            ->component('security/policies')->has('policies', 8)->where('policies.4.rules.3.ok', false)
            ->where('production', fn ($rules) => collect($rules)->where('ok', true)->count() === 4));
        User::factory()->superAdmin()->create();
        $this->get(route('security.policies'))->assertInertia(fn (Assert $page) => $page->where('policies.4.rules.3.ok', true));
    }

    public function test_every_security_route_is_protected_by_role()
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn (RouteDefinition $route) => str_starts_with((string) $route->getName(), 'security.') && str_starts_with($route->uri(), 'seguridad'));
        $this->assertGreaterThan(25, $routes->count());

        foreach ($routes as $route) {
            foreach (['auth', 'verified', 'can:panel.ver', 'two-factor.required', 'can:seguridad.ver'] as $required) {
                $this->assertContains($required, $route->gatherMiddleware(), "{$route->getName()} sin {$required}");
            }
        }

        $lists = $routes->filter(fn (RouteDefinition $route) => in_array('GET', $route->methods(), true) && $route->parameterNames() === [])->map->getName();

        foreach (Role::cases() as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            foreach ($lists as $name) {
                $allowed = match ($role) {
                    Role::SuperAdmin => true,
                    Role::Admin => $name !== 'security.settings',
                    default => false,
                };
                $this->assertSame($allowed ? 200 : 403, $this->get(route($name))->getStatusCode(), "{$role->value} en {$name}");
            }

            if ($role !== Role::SuperAdmin) {
                $this->save()->assertForbidden();
            }
        }
    }
}
